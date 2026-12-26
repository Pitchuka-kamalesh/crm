<?php

namespace Modules\Crm\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints used ONLY by the worker on the Asterisk VM (outgoing HTTPS from campus).
 *   GET  /api/telephony/next  -> long poll, hands out one queued call (or 204 after ~20 s)
 *   POST /api/telephony/ack   -> worker reports originated / failed
 * Auth: header  Authorization: Bearer <TELEPHONY_WORKER_TOKEN>
 */
class TelephonyWorkerController extends Controller
{
    private const WAIT_SECONDS   = 20;   // long-poll length (keep below PHP max_execution_time)
    private const EXPIRE_SECONDS = 60;   // queued longer than this = expired (worker/VM down)

    private function authorizeWorker(Request $r): void
    {
        $token = (string) config('services.telephony.worker_token');
        abort_unless($token !== '' && hash_equals($token, (string) $r->bearerToken()), 401);
    }

    public function next(Request $r)
    {
        $this->authorizeWorker($r);
        @set_time_limit(self::WAIT_SECONDS + 10);

        $deadline = microtime(true) + self::WAIT_SECONDS;
        do {
            // old requests nobody picked up -> expired (CRM can show "PBX offline")
            DB::update(
                "UPDATE master.call_requests SET status = 'expired', error = 'not picked up by PBX', updated_at = now()
                  WHERE status = 'queued' AND created_at < now() - make_interval(secs => ?)",
                [self::EXPIRE_SECONDS]
            );

            // claim exactly one call; SKIP LOCKED makes double-dialing impossible
            $call = DB::selectOne(
                "UPDATE master.call_requests
                    SET status = 'claimed', claimed_at = now(), updated_at = now()
                  WHERE id = (SELECT id FROM master.call_requests
                               WHERE status = 'queued'
                               ORDER BY id
                               FOR UPDATE SKIP LOCKED
                               LIMIT 1)
              RETURNING id, custom_ref, agent_ext, phone"
            );
            if ($call) {
                return response()->json($call);
            }
            usleep(500_000);   // 0.5 s
        } while (microtime(true) < $deadline);

        return response()->noContent();   // 204: nothing to do, worker asks again
    }

    public function ack(Request $r)
    {
        $this->authorizeWorker($r);
        $data = $r->validate([
            'id'     => 'required|integer',
            'status' => 'required|in:originated,failed',
            'error'  => 'nullable|string|max:255',
        ]);

        DB::table('master.call_requests')
            ->where('id', $data['id'])
            ->where('status', 'claimed')
            ->update([
                'status'        => $data['status'],
                'error'         => $data['error'] ?? null,
                'originated_at' => $data['status'] === 'originated' ? now() : null,
                'updated_at'    => now(),
            ]);

        return response()->json(['ok' => true]);
    }
}