<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Models\CallLog;
use Modules\Crm\Services\CallEventRecorder;
use Modules\Crm\Services\TelephonyService;

class CallWebhookController extends Controller
{
    /**
     * Handle asynchronous call status & recording webhooks from the telephony provider.
     */
    public function __invoke(Request $r): JsonResponse
    {
        $this->verify($r);

        CallEventRecorder::record($r->all());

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

        CallEventRecorder::storeRecording($r->input('custom_ref'), $r->file('file'));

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
}
