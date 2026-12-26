<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Crm\Models\CallLog;
use Modules\Crm\Services\TelephonyService;

class CallController extends Controller
{
    /**
     * Initiate an outbound click-to-call session for the authenticated agent.
     */
    public function initiate(Request $r, TelephonyService $tel): JsonResponse
    {
        $data = $r->validate([
            'phone'   => ['required', 'regex:/^(\+91|0)?[6-9]\d{9}$/'],
            'lead_id' => ['nullable', 'integer'],
        ]);

        $user = $r->user();
        $userId = (int) ($user->id ?? preg_replace('/\D/', '', (string) ($user->phnno ?? $user->usercode ?? 0)));
        $agentNumber = (string) ($user->phone_secondary ?? $user->employee?->phone_secondary ?? $user->phone_secondary ?? '');
        $dest = substr(preg_replace('/\D/', '', $data['phone']), -10);

        // Close this agent's stuck calls first (Asterisk never reported back)
        CallLog::where('user_id', $userId)
            ->where('status', 'initiated')
            ->where('created_at', '<', now()->subSeconds(60))
            ->update(['status' => 'failed', 'error' => 'No response from PBX', 'updated_at' => now()]);

        CallLog::where('user_id', $userId)
            ->whereIn('status', ['ringing', 'answered'])
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'completed', 'updated_at' => now()]);

        // Block double-clicks: one live call per agent at a time
        $active = CallLog::where('user_id', $userId)
            ->whereIn('status', ['initiated', 'ringing', 'answered'])
            ->latest('id')
            ->first();

        if ($active) {
            return response()->json([
                'message' => "You already have an active call (#{$active->id}, {$active->status}). Try again in a minute.",
                'active_call_id' => $active->id,
            ], 409);
        }

        $log = CallLog::create([
            'client_ref'   => (string) Str::uuid(),
            'user_id'      => $userId,
            'lead_id'      => $data['lead_id'] ?? null,
            'agent_number' => $agentNumber,
            'destination'  => $dest,
            'status'       => 'initiated',
        ]);

        // Bridge mode: the campus Asterisk bridge collects this call via /webhooks/pbx-pending
        if (config('services.asterisk.driver') === 'bridge') {
            return response()->json([
                'id'         => $log->id,
                'client_ref' => $log->client_ref,
                'status'     => $log->status,
            ]);
        }

        try {
            $resp = $tel->clickToCall($log);
            $log->update(['vendor_call_id' => data_get($resp, 'call_id')]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            report($e);

            return response()->json(['message' => 'Call could not be placed: ' . $e->getMessage()], 502);
        }

        return response()->json([
            'id'         => $log->id,
            'client_ref' => $log->client_ref,
            'status'     => $log->status,
        ]);
    }

    /**
     * Poll the current status of a placed call.
     */
    public function show(CallLog $call): array
    {
        Gate::authorize('view', $call);

        return $call->only('id', 'status', 'duration', 'recording_path');
    }

    /**
     * Stream a stored call recording to an authorised user.
     */
    public function recording(CallLog $call)
    {
        Gate::authorize('view', $call);
        abort_unless($call->recording_path && Storage::disk('local')->exists($call->recording_path), 404);

        return Storage::disk('local')->response($call->recording_path, null, [
            'Content-Type' => $call->recording_mime ?: 'audio/mpeg',
        ]);
    }
}