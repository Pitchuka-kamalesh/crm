<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Services\TelephonyQueue;

/**
 * Endpoints used ONLY by the worker on the Asterisk VM (outgoing HTTPS from campus).
 *   GET  /api/telephony/next  -> long poll, hands out one hangup or queued call (or 204 after ~20 s)
 *   POST /api/telephony/ack   -> worker reports originated / failed / ended
 * Auth: header  Authorization: Bearer <TELEPHONY_WORKER_TOKEN>
 */
class TelephonyWorkerController extends Controller
{
    private const WAIT_SECONDS = 20;   // long-poll length (keep below PHP max_execution_time)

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
            // must run before claiming, so an old request is never dialled late
            TelephonyQueue::closeStale();

            // only workers that ask for hangups get them (an older worker would dial them as calls)
            if ($r->boolean('hangup')) {
                $hangup = DB::selectOne(
                    "UPDATE master.call_requests
                        SET hangup_claimed_at = now(), updated_at = now()
                      WHERE id = (SELECT id FROM master.call_requests
                                   WHERE hangup_requested_at > now() - interval '60 seconds'
                                     AND status IN ('claimed', 'originated')
                                     -- handed out again every 5 s until the call is really over
                                     AND (hangup_claimed_at IS NULL
                                          OR hangup_claimed_at < now() - interval '5 seconds')
                                   ORDER BY hangup_requested_at
                                   FOR UPDATE SKIP LOCKED
                                   LIMIT 1)
                  RETURNING 'hangup' AS type, id, custom_ref, agent_ext"
                );
                if ($hangup) {
                    return response()->json($hangup);
                }
            }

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
            'status' => 'required|in:originated,failed,ended',
            'error'  => 'nullable|string|max:255',
        ]);

        if ($data['status'] === 'ended') {
            $ref = DB::table('master.call_requests')->where('id', $data['id'])->value('custom_ref');
            if ($ref) {
                TelephonyQueue::markEnded($ref);
            }
            return response()->json(['ok' => true]);
        }

        // hung up from the CRM while the telecaller's phone was still ringing
        $row = DB::table('master.call_requests')->where('id', $data['id'])->first();
        if ($data['status'] === 'failed' && ($row->hangup_requested_at ?? null)) {
            $data['status'] = 'cancelled';
            $data['error']  = 'cancelled by user';
        }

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
