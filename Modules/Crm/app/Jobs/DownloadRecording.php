<?php

namespace Modules\Crm\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Crm\Models\CallLog;

class DownloadRecording implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $callLogId) {}

    /**
     * Download the call recording from the vendor URL and store it privately.
     */
    public function handle(): void
    {
        $log = CallLog::find($this->callLogId);
        if (!$log || !$log->recording_url || $log->recording_path) {
            return;
        }

        $apiKey = config('services.telephony.api_key');
        $request = Http::timeout(30);
        if (!empty($apiKey)) {
            $request = $request->withToken($apiKey);
        }

        $res = $request->get($log->recording_url);
        if ($res->failed()) {
            throw new \RuntimeException('Recording download failed: HTTP ' . $res->status());
        }

        $mime = $res->header('Content-Type') ?: 'audio/mpeg';
        $ext = str_contains($mime, 'wav') ? 'wav' : 'mp3';
        $path = 'recordings/' . now()->format('Y/m') . '/' . $log->id . '.' . $ext;
        $body = $res->body();

        Storage::disk('local')->put($path, $body);

        $log->update([
            'recording_path'  => $path,
            'recording_mime'  => $mime,
            'recording_bytes' => strlen($body),
        ]);
    }
}
