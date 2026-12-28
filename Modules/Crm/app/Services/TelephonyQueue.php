<?php

namespace Modules\Crm\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Crm\Models\CallLog;

/**
 * Replaces the direct AMI Originate: the CRM only queues the call.
 * The worker on the Asterisk VM picks it up within a second and places it.
 */
class TelephonyQueue
{
    private const EXPIRE_SECONDS        = 60;    // queued longer than this = expired (worker/VM down)
    private const CLAIM_TIMEOUT_SECONDS = 180;   // claimed longer than this = failed; keep well above RING_AGENT_SECONDS + ack retries

    /** Queue a click-to-call. Returns the custom_ref (CRM_REF) used in webhooks. */
    public static function enqueue(string $agentExt, string $phone, ?int $leadId = null, ?int $userId = null): string
    {
        $phone = substr(preg_replace('/\D/', '', $phone), -10);
        if (strlen($phone) !== 10) {
            throw new \InvalidArgumentException('Phone number must have 10 digits');
        }
        if (!preg_match('/^\d{3,6}$/', $agentExt)) {
            throw new \InvalidArgumentException('Invalid extension');
        }

        $ref = (string) Str::uuid();
        DB::transaction(function () use ($ref, $agentExt, $phone, $leadId, $userId) {
            DB::table('crm.call_requests')->insert([
                'custom_ref' => $ref,
                'agent_ext'  => $agentExt,
                'phone'      => $phone,
                'lead_id'    => $leadId,
                'user_id'    => $userId,
                'status'     => 'queued',
                // database clock, because closeStale() compares it with the database's now()
                'created_at' => DB::raw('now()'),
                'updated_at' => DB::raw('now()'),
            ]);

            CallLog::create([
                'client_ref'   => $ref,
                'user_id'      => $userId ?? 0,
                'lead_id'      => $leadId,
                'agent_number' => $agentExt,
                'destination'  => $phone,
                'status'       => 'initiated',
            ]);
        });
        return $ref;
    }

    /**
     * Hang up a call placed with enqueue(). Users can only hang up their own calls.
     * Returns: cancelled  = still queued, will never be dialled
     *          requested  = the worker will hang it up within a second
     *          not_active = no such call for this user, or it already failed/expired
     */
    public static function requestHangup(string $ref, int $userId): string
    {
        $cancelled = DB::update(
            "UPDATE crm.call_requests SET status = 'cancelled', error = 'cancelled by user', updated_at = now()
              WHERE custom_ref = ? AND user_id = ? AND status = 'queued'",
            [$ref, $userId]
        );
        if ($cancelled) {
            DB::table('crm.call_logs')
                ->where('client_ref', $ref)
                ->where('status', 'initiated')
                ->update(['status' => 'failed', 'error' => 'cancelled by user', 'updated_at' => now()]);
            return 'cancelled';
        }
        $requested = DB::update(
            "UPDATE crm.call_requests
                SET hangup_requested_at = now(), hangup_claimed_at = NULL, updated_at = now()
              WHERE custom_ref = ? AND user_id = ? AND status IN ('claimed', 'originated')",
            [$ref, $userId]
        );
        return $requested ? 'requested' : 'not_active';
    }

    /** Call from the call-status webhook when the call is over, so the page shows "Call ended". */
    public static function markEnded(string $ref): void
    {
        DB::update(
            "UPDATE crm.call_requests SET status = 'ended', updated_at = now()
              WHERE custom_ref = ? AND status = 'originated'",
            [$ref]
        );
    }

    /** Close requests the worker never picked up, or picked up but never reported on. */
    public static function closeStale(): void
    {
        DB::update(
            "UPDATE crm.call_requests SET status = 'expired', error = 'not picked up by PBX', updated_at = now()
              WHERE status = 'queued' AND created_at < now() - make_interval(secs => ?)",
            [self::EXPIRE_SECONDS]
        );
        DB::update(
            "UPDATE crm.call_requests SET status = 'failed', error = 'no result from PBX worker', updated_at = now()
              WHERE status = 'claimed' AND claimed_at < now() - make_interval(secs => ?)",
            [self::CLAIM_TIMEOUT_SECONDS]
        );
    }
}
