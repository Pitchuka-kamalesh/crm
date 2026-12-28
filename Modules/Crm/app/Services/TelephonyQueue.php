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
    public const ACTIVE = ['queued', 'claimed', 'originated'];

    private const EXPIRE_SECONDS         = 60;     // queued longer than this = expired (worker/VM down)
    private const CLAIM_TIMEOUT_SECONDS  = 180;    // claimed longer than this = failed; keep well above RING_AGENT_SECONDS + ack retries
    private const HANGUP_TIMEOUT_SECONDS = 90;     // hangup asked but never confirmed = closed (hangups are handed out for 60 s)
    private const MAX_CALL_SECONDS       = 7200;   // no call lasts longer; its end was never reported

    /** Extension of the phone on this telecaller's desk, or null when none is assigned. */
    public static function extensionFor(?string $empCode): ?string
    {
        if ($empCode === null || trim($empCode) === '') {
            return null;
        }

        return DB::table('crm.telecaller_extensions')->where('emp_code', trim($empCode))->value('extension');
    }

    /** 10-digit Indian mobile number from input such as "+91 98765 43210", or null when it is not one. */
    public static function normalizePhone(string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return preg_match('/^(?:91|0)?([6-9]\d{9})$/', $digits, $m) ? $m[1] : null;
    }

    /**
     * Queue a click-to-call. Returns the custom_ref (CRM_REF) used in call events.
     *
     * @throws \Illuminate\Database\UniqueConstraintViolationException when the user already has an active call
     */
    public static function enqueue(string $agentExt, string $phone, ?string $leadRef = null, ?int $userId = null): string
    {
        $phone = self::normalizePhone($phone);
        if ($phone === null) {
            throw new \InvalidArgumentException('Not a valid 10-digit mobile number');
        }
        if (!preg_match('/^\d{3,6}$/', $agentExt)) {
            throw new \InvalidArgumentException('Invalid extension');
        }

        $ref = (string) Str::uuid();
        DB::transaction(function () use ($ref, $agentExt, $phone, $leadRef, $userId) {
            DB::table('crm.call_requests')->insert([
                'custom_ref' => $ref,
                'agent_ext'  => $agentExt,
                'phone'      => $phone,
                'lead_ref'   => $leadRef,
                'user_id'    => $userId,
                'status'     => 'queued',
                // database clock, because closeStale() compares it with the database's now()
                'created_at' => DB::raw('now()'),
                'updated_at' => DB::raw('now()'),
            ]);

            CallLog::create([
                'client_ref'   => $ref,
                'user_id'      => $userId ?? 0,
                'lead_ref'     => $leadRef,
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
            self::closeLogs([$ref], 'cancelled by user');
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

    /**
     * The call is over, so the page shows "Call ended".
     * "claimed" counts too: the end can arrive before the worker's "originated" report.
     */
    public static function markEnded(string $ref): void
    {
        DB::update(
            "UPDATE crm.call_requests SET status = 'ended', updated_at = now()
              WHERE custom_ref = ? AND status IN ('claimed', 'originated')",
            [$ref]
        );
    }

    /**
     * Close call logs whose request is finished without a final status from Asterisk.
     *
     * @param array<int, string> $refs
     */
    public static function closeLogs(array $refs, string $error): void
    {
        if ($refs === []) {
            return;
        }

        CallLog::whereIn('client_ref', $refs)->where('status', 'answered')
            ->update(['status' => 'completed', 'error' => $error, 'updated_at' => now()]);
        CallLog::whereIn('client_ref', $refs)->whereIn('status', ['initiated', 'ringing'])
            ->update(['status' => 'failed', 'error' => $error, 'updated_at' => now()]);
    }

    /**
     * Close requests that nobody will finish any more. Runs from the scheduler, when a call is
     * placed and when a page polls an old call, so it also works while the worker is offline.
     */
    public static function closeStale(): void
    {
        self::closeWhere('expired', 'not picked up by PBX',
            "status = 'queued' AND created_at < now() - make_interval(secs => ?)", self::EXPIRE_SECONDS);
        self::closeWhere('failed', 'no result from PBX worker',
            "status = 'claimed' AND claimed_at < now() - make_interval(secs => ?)", self::CLAIM_TIMEOUT_SECONDS);
        self::closeWhere('ended', 'hangup not confirmed by PBX',
            "status = 'originated' AND hangup_requested_at < now() - make_interval(secs => ?)", self::HANGUP_TIMEOUT_SECONDS);
        self::closeWhere('ended', 'end of call not reported by PBX',
            "status = 'originated' AND COALESCE(originated_at, updated_at) < now() - make_interval(secs => ?)", self::MAX_CALL_SECONDS);
    }

    private static function closeWhere(string $status, string $error, string $condition, int $seconds): void
    {
        $rows = DB::select(
            "UPDATE crm.call_requests SET status = ?, error = ?, updated_at = now() WHERE {$condition} RETURNING custom_ref",
            [$status, $error, $seconds]
        );
        self::closeLogs(array_column($rows, 'custom_ref'), $error);
    }

    /** The id a user has in crm.call_requests and crm.call_logs: the digits of their login phone number. */
    public static function userIdOf(object $user): int
    {
        return (int) ($user->id ?? preg_replace('/\\D/', '', (string) ($user->phnno ?? $user->usercode ?? 0)));
    }
}
