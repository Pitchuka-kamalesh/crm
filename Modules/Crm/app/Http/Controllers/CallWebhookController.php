<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Jobs\DownloadRecording;
use Modules\Crm\Models\CallEvent;
use Modules\Crm\Models\CallLog;
use Modules\Crm\Services\TelephonyQueue;
use Modules\Crm\Services\TelephonyService;

class CallWebhookController extends Controller
{
    /**
     * Handle asynchronous call status & recording webhooks from the telephony provider.
     */
    public function __invoke(Request $r): JsonResponse
    {
        $this->verify($r);

        $p = $r->all();
        $m = $this->map($p);

        DB::transaction(function () use ($p, $m) {
            // client_ref is a UUID column: only query it with a valid UUID (an empty or bad ref would crash PostgreSQL)
            $ref = (string) ($m['client_ref'] ?? '');
            $log = null;
            if (\Illuminate\Support\Str::isUuid($ref)) {
                $log = CallLog::where('client_ref', $ref)->lockForUpdate()->first();
            } elseif (!empty($m['call_id'])) {
                $log = CallLog::where('vendor_call_id', $m['call_id'])->lockForUpdate()->first();
            }

            CallEvent::create([
                'call_log_id' => $log?->id,
                'event'       => $m['status'] ?: (substr((string) ($p['status'] ?? ''), 0, 50) ?: 'unknown'),
                'payload'     => $p,
            ]);

            if (!$log) {
                return;
            }

            $upd = array_filter([
                'vendor_call_id' => $log->vendor_call_id ?: $m['call_id'],
                'answered_at'    => $m['answered_at'],
                'ended_at'       => $m['ended_at'],
                'duration'       => $m['duration'],
                'hangup_cause'   => $m['hangup_cause'],
                'recording_url'  => $m['recording_url'],
            ], fn ($v) => $v !== null);

            if ($m['status'] && $log->canMoveTo($m['status'])) {
                $upd['status'] = $m['status'];
            }
            $log->update($upd);

            if (in_array($m['status'], ['completed', 'no_answer', 'busy', 'failed'], true) && \Illuminate\Support\Str::isUuid((string) ($m['client_ref'] ?? ''))) {
                TelephonyQueue::markEnded((string) $m['client_ref']);
            }

            if ($m['recording_url'] && !$log->recording_path) {
                DownloadRecording::dispatch($log->id)->afterCommit();
            }
        });

        return response()->json(['ok' => true]);
    }

    /**
     * Campus Asterisk bridge polls this every ~2s and receives calls to place.
     * GET /webhooks/pbx-pending?token=...
     * Each call is handed out once (claimed by setting vendor_call_id).
     */
    public function pending(Request $r, TelephonyService $tel): JsonResponse
    {
        $this->verify($r);
        $cfg = config('services.asterisk', []);

        $calls = DB::transaction(function () {
            $rows = CallLog::where('status', 'initiated')
                ->whereNull('vendor_call_id')
                ->where('created_at', '>', now()->subMinute())
                ->orderBy('id')
                ->limit(10)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $row->update(['vendor_call_id' => 'bridge-' . $row->client_ref]);
            }

            return $rows;
        });

        $out = [];
        foreach ($calls as $c) {
            try {
                $out[] = [
                    'client_ref'  => $c->client_ref,
                    'endpoint'    => $tel->agentEndpoint($c, $cfg),
                    'destination' => $c->destination,
                    'context'     => (string) ($cfg['context'] ?? 'crm-outbound'),
                ];
            } catch (\Throwable $e) {
                $c->update(['status' => 'failed', 'error' => $e->getMessage()]);
            }
        }

        return response()->json($out);
    }

    /**
     * Receive a finished (already MP3-compressed) recording uploaded by Asterisk.
     * POST /webhooks/call-recording?token=...  fields: custom_ref, file
     */
    public function recording(Request $r): JsonResponse
    {
        $this->verify($r);

        $r->validate([
            'custom_ref' => ['required', 'uuid'],
            'file'       => ['required', 'file', 'max:51200'],   // 50 MB
        ]);

        $log = CallLog::where('client_ref', $r->input('custom_ref'))->firstOrFail();
        $file = $r->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        abort_unless(in_array($ext, ['mp3', 'wav', 'ogg', 'webm', 'm4a'], true), 422, 'Unsupported audio type');

        $path = $file->storeAs('recordings/' . now()->format('Y/m'), $log->client_ref . '.' . $ext, 'local');

        $log->update([
            'recording_path'  => $path,
            'recording_mime'  => $file->getMimeType() ?: 'audio/mpeg',
            'recording_bytes' => $file->getSize(),
        ]);

        CallEvent::create(['call_log_id' => $log->id, 'event' => 'recording', 'payload' => ['path' => $path]]);

        return response()->json(['ok' => true]);
    }

    /**
     * Shared-secret check: HMAC header (vendors) or ?token= (Asterisk).
     */
    private function verify(Request $r): void
    {
        $secret = (string) config('services.telephony.webhook_secret', '');
        abort_if($secret === '', 500, 'Telephony webhook secret not configured');

        $sig = (string) $r->header('X-Signature', '');
        if ($sig !== '') {
            abort_unless(hash_equals(hash_hmac('sha256', $r->getContent(), $secret), $sig), 401);
        } else {
            abort_unless(hash_equals($secret, (string) $r->query('token', '')), 401);
        }
    }

    /**
     * Normalize vendor webhook payload fields into internal call attributes.
     */
    private function map(array $p): array
    {
        $statusMap = [
            'RINGING'   => 'ringing',
            'ANSWERED'  => 'answered',
            'CONNECTED' => 'answered',
            'COMPLETED' => 'completed',
            'HANGUP'    => 'completed',
            'NOANSWER'  => 'no_answer',
            'NO ANSWER' => 'no_answer',
            'BUSY'      => 'busy',
            'FAILED'    => 'failed',
            // Asterisk DIALSTATUS values (sent by the dialplan hangup handler)
            'ANSWER'      => 'completed',
            'CANCEL'      => 'no_answer',
            'CONGESTION'  => 'failed',
            'CHANUNAVAIL' => 'failed',
        ];

        return [
            'client_ref'    => $p['custom_ref'] ?? null,
            'call_id'       => $p['call_id'] ?? null,
            'status'        => $statusMap[strtoupper((string) ($p['status'] ?? ''))] ?? null,
            'answered_at'   => isset($p['answer_time']) ? Carbon::parse($p['answer_time'])
                : (strtoupper((string) ($p['status'] ?? '')) === 'ANSWERED' ? now() : null),
            'ended_at'      => isset($p['end_time']) ? Carbon::parse($p['end_time'])
                : (in_array(strtoupper((string) ($p['status'] ?? '')), ['ANSWER', 'NOANSWER', 'BUSY', 'CANCEL', 'CONGESTION', 'CHANUNAVAIL', 'FAILED', 'COMPLETED', 'HANGUP'], true) ? now() : null),
            'duration'      => isset($p['duration']) && $p['duration'] !== '' ? (int) $p['duration'] : null,
            'hangup_cause'  => $p['hangup_cause'] ?? null,
            'recording_url' => $p['recording_url'] ?? null,
        ];
    }
}