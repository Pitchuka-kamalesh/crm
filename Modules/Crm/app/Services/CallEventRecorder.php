<?php

namespace Modules\Crm\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Crm\Jobs\DownloadRecording;
use Modules\Crm\Models\CallEvent;
use Modules\Crm\Models\CallLog;

/** Stores call status events and recordings, whether sent by the Asterisk worker or by a webhook. */
class CallEventRecorder
{
    private const FINAL = ['completed', 'no_answer', 'busy', 'failed'];

    /**
     * @param array<string, mixed> $payload custom_ref, status, duration, hangup_cause, ...
     */
    public static function record(array $payload): void
    {
        $event = self::map($payload);

        DB::transaction(function () use ($payload, $event) {
            // client_ref is a UUID column: only query it with a valid UUID (an empty or bad ref would crash PostgreSQL)
            $ref = (string) ($event['client_ref'] ?? '');
            $log = null;
            if (Str::isUuid($ref)) {
                $log = CallLog::where('client_ref', $ref)->lockForUpdate()->first();
            } elseif (!empty($event['call_id'])) {
                $log = CallLog::where('vendor_call_id', $event['call_id'])->lockForUpdate()->first();
            }

            CallEvent::create([
                'call_log_id' => $log?->id,
                'event'       => $event['status'] ?: (substr((string) ($payload['status'] ?? ''), 0, 50) ?: 'unknown'),
                'payload'     => $payload,
            ]);

            if (!$log) {
                return;
            }

            $changes = array_filter([
                'vendor_call_id' => $log->vendor_call_id ?: $event['call_id'],
                'answered_at'    => $event['answered_at'],
                'ended_at'       => $event['ended_at'],
                'duration'       => $event['duration'],
                'hangup_cause'   => $event['hangup_cause'],
                'recording_url'  => $event['recording_url'],
            ], fn ($v) => $v !== null);

            // the "answered" event got lost, but the end of the call says how long they talked
            if ($event['status'] === 'completed' && !$log->answered_at && !$event['answered_at'] && $event['duration'] > 0) {
                $changes['answered_at'] = now()->subSeconds($event['duration']);
            }
            if ($event['status'] && $log->canMoveTo($event['status'])) {
                $changes['status'] = $event['status'];
            }
            $log->update($changes);

            if (in_array($event['status'], self::FINAL, true)) {
                TelephonyQueue::markEnded((string) $log->client_ref);
            }

            if ($event['recording_url'] && !$log->recording_path) {
                DownloadRecording::dispatch($log->id)->afterCommit();
            }
        });
    }

    /** Keep an uploaded recording in private storage. */
    public static function storeRecording(string $ref, UploadedFile $file): void
    {
        $log = CallLog::where('client_ref', $ref)->firstOrFail();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        abort_unless(in_array($ext, ['mp3', 'wav', 'ogg', 'webm', 'm4a'], true), 422, 'Unsupported audio type');

        $path = $file->storeAs('recordings/' . now()->format('Y/m'), $log->client_ref . '.' . $ext, 'local');

        $log->update([
            'recording_path'  => $path,
            'recording_mime'  => $file->getMimeType() ?: 'audio/mpeg',
            'recording_bytes' => $file->getSize(),
        ]);

        CallEvent::create(['call_log_id' => $log->id, 'event' => 'recording', 'payload' => ['path' => $path]]);
    }

    /**
     * Normalize payload fields into internal call attributes.
     *
     * @param array<string, mixed> $p
     * @return array<string, mixed>
     */
    private static function map(array $p): array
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
        $status = $statusMap[strtoupper((string) ($p['status'] ?? ''))] ?? null;

        return [
            'client_ref'    => $p['custom_ref'] ?? null,
            'call_id'       => $p['call_id'] ?? null,
            'status'        => $status,
            'answered_at'   => isset($p['answer_time']) ? Carbon::parse($p['answer_time']) : ($status === 'answered' ? now() : null),
            'ended_at'      => isset($p['end_time']) ? Carbon::parse($p['end_time']) : (in_array($status, self::FINAL, true) ? now() : null),
            'duration'      => isset($p['duration']) && $p['duration'] !== '' ? (int) $p['duration'] : null,
            'hangup_cause'  => $p['hangup_cause'] ?? null,
            'recording_url' => $p['recording_url'] ?? null,
        ];
    }
}
