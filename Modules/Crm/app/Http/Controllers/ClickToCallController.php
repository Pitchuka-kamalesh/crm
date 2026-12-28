<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Models\CallLog;
use Modules\Crm\Services\TelephonyQueue;
use Modules\Leads\Services\LeadOwnershipService;

/** Call / Cancel / Hang up buttons in the CRM (logged-in telecallers). */
class ClickToCallController extends Controller
{
    private function resolveUserId($user): int
    {
        return (int) ($user->id ?? preg_replace('/\D/', '', (string) ($user->phnno ?? $user->usercode ?? 0)));
    }

    /** Call button: put the call in the queue. */
    public function call(Request $r): JsonResponse
    {
        $data = $r->validate([
            'phone'    => 'required|string|max:20',
            'lead_ref' => 'nullable|string|max:50',
        ]);
        $user = $r->user();
        $userId = $this->resolveUserId($user);

        $phone = TelephonyQueue::normalizePhone($data['phone']);
        if ($phone === null) {
            return response()->json(['message' => 'Not a valid 10-digit mobile number'], 422);
        }
        if (!LeadOwnershipService::canAccess($user, $phone)) {
            return response()->json(['message' => 'This student is not allocated to you'], 403);
        }
        $ext = TelephonyQueue::extensionFor($user->usercode);
        if ($ext === null) {
            return response()->json(['message' => 'No phone extension is set for your user. Please contact the CRM admin.'], 422);
        }

        TelephonyQueue::closeStale();   // an old call that never finished must not block this one

        try {
            $ref = TelephonyQueue::enqueue($ext, $phone, $data['lead_ref'] ?? null, $userId);
        } catch (UniqueConstraintViolationException) {
            // one active call per user, enforced by the database, so double clicks and two tabs cannot dial twice
            return response()->json(['message' => 'You already have a call in progress'], 409);
        }

        return response()->json(['ref' => $ref, 'status' => 'queued']);
    }

    /** Polled by the page to show progress. */
    public function status(Request $r, string $ref): JsonResponse
    {
        $userId = $this->resolveUserId($r->user());
        $row = $this->findCall($ref, $userId);
        if ($row?->is_stale && in_array($row->status, TelephonyQueue::ACTIVE, true)) {
            TelephonyQueue::closeStale();
            $row = $this->findCall($ref, $userId);
        }
        abort_unless($row !== null, 404);

        return response()->json($this->describe($row));
    }

    /** The user's call in progress, so a reloaded page gets its Hang up button back. */
    public function active(Request $r): JsonResponse
    {
        TelephonyQueue::closeStale();
        $row = DB::table('crm.call_requests')
            ->where('user_id', $this->resolveUserId($r->user()))
            ->whereIn('status', TelephonyQueue::ACTIVE)
            ->first();

        return response()->json(['call' => $row ? $this->describe($row) : null]);
    }

    /** Cancel / Hang up button. */
    public function hangup(Request $r, string $ref): JsonResponse
    {
        $userId = $this->resolveUserId($r->user());

        return response()->json(['result' => TelephonyQueue::requestHangup($ref, $userId)]);
    }

    private function findCall(string $ref, int $userId): ?object
    {
        return DB::table('crm.call_requests')
            ->where('custom_ref', $ref)
            ->where('user_id', $userId)
            ->selectRaw("*, updated_at < now() - interval '60 seconds' AS is_stale")
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(object $row): array
    {
        $log = CallLog::where('client_ref', $row->custom_ref)->first();
        $talkSeconds = null;
        if ($log?->answered_at) {
            $talkSeconds = $log->duration ?? (int) abs($log->answered_at->diffInSeconds($log->ended_at ?? now()));
        }

        return [
            'ref'          => $row->custom_ref,
            'phone'        => $row->phone,
            'lead_ref'     => $row->lead_ref,
            'status'       => $row->status,
            'error'        => $row->error,
            'call_status'  => $log?->status,       // answered / completed only when the STUDENT picked up
            'talk_seconds' => $talkSeconds,        // counted from the student's answer; null = not answered
            'started_at'   => $log?->created_at?->toIso8601String(),
        ];
    }
}
