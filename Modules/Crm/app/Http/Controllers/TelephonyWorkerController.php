<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Services\CallEventRecorder;
use Modules\Crm\Services\TelephonyQueue;

/**
 * Endpoints used ONLY by the worker on the Asterisk VM (outgoing HTTPS from campus).
 *   GET  /api/telephony/next      -> hands out one hangup or queued call, or 204 (?wait=N holds the request up to N seconds)
 *   POST /api/telephony/ack       -> worker reports originated / failed / ended
 *   POST /api/telephony/event     -> call status from the dialplan (RINGING, ANSWERED, final DIALSTATUS)
 *   POST /api/telephony/recording -> finished recording
 * Auth: header  Authorization: Bearer <TELEPHONY_WORKER_TOKEN>
 */
class TelephonyWorkerController extends Controller
{
    // A waiting request occupies a PHP worker, and blocks the whole CRM when there is only one. Keep it short.
    private const DEFAULT_WAIT_SECONDS = 1;
    private const MAX_WAIT_SECONDS = 20;

    private function authorizeWorker(Request $r): void
    {
        $token = (string) config('services.telephony.worker_token');
        abort_unless($token !== '' && hash_equals($token, (string) $r->bearerToken()), 401);
    }

    public function next(Request $r)
    {
        $this->authorizeWorker($r);
        $wait = max(0, min(self::MAX_WAIT_SECONDS, $r->integer('wait', self::DEFAULT_WAIT_SECONDS)));
        @set_time_limit($wait + 10);

        $deadline = microtime(true) + $wait;
        while (true) {
            // must run before claiming, so an old request is never dialled late
            TelephonyQueue::closeStale();

            // only workers that ask for hangups get them (an older worker would dial them as calls)
            if ($r->boolean('hangup')) {
                $hangup = DB::selectOne(
                    "UPDATE crm.call_requests
                        SET hangup_claimed_at = now(), updated_at = now()
                      WHERE id = (SELECT id FROM crm.call_requests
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
                "UPDATE crm.call_requests
                    SET status = 'claimed', claimed_at = now(), updated_at = now()
                  WHERE id = (SELECT id FROM crm.call_requests
                               WHERE status = 'queued'
                               ORDER BY id
                               FOR UPDATE SKIP LOCKED
                               LIMIT 1)
              RETURNING id, custom_ref, agent_ext, phone"
            );
            if ($call) {
                return response()->json($call);
            }
            if (microtime(true) >= $deadline) {
                break;
            }
            usleep(500_000);   // 0.5 s
        }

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

        $row = DB::table('crm.call_requests')->where('id', $data['id'])->first();
        if (!$row) {
            return response()->json(['ok' => true]);
        }

        // Asterisk has no such call any more. While "claimed" it may just not have started ringing yet.
        if ($data['status'] === 'ended') {
            if ($row->status === 'originated') {
                TelephonyQueue::closeLogs([$row->custom_ref], 'end of call not reported by PBX');
                TelephonyQueue::markEnded($row->custom_ref);
            }
            return response()->json(['ok' => true]);
        }

        // hung up from the CRM while the telecaller's phone was still ringing
        if ($data['status'] === 'failed' && $row->hangup_requested_at) {
            $data['status'] = 'cancelled';
            $data['error']  = 'cancelled by user';
        }

        $updated = DB::table('crm.call_requests')
            ->where('id', $data['id'])
            ->where('status', 'claimed')
            ->update([
                'status'        => $data['status'],
                'error'         => $data['error'] ?? null,
                // database clock, because closeStale() compares it with the database's now()
                'originated_at' => $data['status'] === 'originated' ? DB::raw('now()') : null,
                'updated_at'    => DB::raw('now()'),
            ]);
        if ($updated && $data['status'] !== 'originated') {
            TelephonyQueue::closeLogs([$row->custom_ref], $data['error'] ?? 'call failed');
        }

        return response()->json(['ok' => true]);
    }

    public function event(Request $r): JsonResponse
    {
        $this->authorizeWorker($r);
        CallEventRecorder::record($r->validate([
            'custom_ref'   => 'required|uuid',
            'status'       => 'required|string|max:50',
            'duration'     => 'nullable|integer',
            'hangup_cause' => 'nullable|string|max:100',
        ]));

        return response()->json(['ok' => true]);
    }

    public function recording(Request $r): JsonResponse
    {
        $this->authorizeWorker($r);
        $r->validate([
            'custom_ref' => ['required', 'uuid'],
            'file'       => ['required', 'file', 'max:51200'],   // 50 MB
        ]);
        CallEventRecorder::storeRecording($r->input('custom_ref'), $r->file('file'));

        return response()->json(['ok' => true]);
    }
}
