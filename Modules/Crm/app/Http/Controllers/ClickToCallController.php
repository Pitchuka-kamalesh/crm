<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Crm\Services\TelephonyQueue;

/** Call / Cancel / Hang up buttons in the CRM (logged-in telecallers). */
class ClickToCallController extends Controller
{
    private function resolveUserId($user): int
    {
        return (int) ($user->id ?? preg_replace('/\D/', '', (string) ($user->phnno ?? $user->usercode ?? 0)));
    }

    /** Call button: put the call in the queue. */
    public function call(Request $r)
    {
        $data = $r->validate([
            'phone'   => 'required|string|max:20',
            'lead_id' => 'nullable|integer',
        ]);
        $user = $r->user();
        $userId = $this->resolveUserId($user);
        $ext = '1009';      // change if your users table uses another column name
        if ($ext === '') {
            return response()->json(['message' => 'No phone extension is set for your user'], 422);
        }

        // a second click must not queue a second call
        $busy = DB::table('crm.call_requests')
            ->where('user_id', $userId)
            ->whereIn('status', ['queued', 'claimed'])
            ->exists();
        if ($busy) {
            return response()->json(['message' => 'You already have a call in progress'], 409);
        }

        try {
            $ref = TelephonyQueue::enqueue($ext, $data['phone'], $data['lead_id'] ?? null, $userId);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ref' => $ref, 'status' => 'queued']);
    }

    /** Polled by the page to show progress. */
    public function status(Request $r, string $ref)
    {
        $userId = $this->resolveUserId($r->user());
        $row = DB::table('crm.call_requests')
            ->where('custom_ref', $ref)
            ->where('user_id', $userId)
            ->first(['status', 'error']);
        abort_unless($row !== null, 404);

        return response()->json($row);
    }

    /** Cancel / Hang up button. */
    public function hangup(Request $r, string $ref)
    {
        $userId = $this->resolveUserId($r->user());

        return response()->json(['result' => TelephonyQueue::requestHangup($ref, $userId)]);
    }
}
