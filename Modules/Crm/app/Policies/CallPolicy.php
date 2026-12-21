<?php

namespace Modules\Crm\Policies;

use App\Models\User;
use Modules\Crm\Models\CallLog;

class CallPolicy
{
    /**
     * Allow the caller or CRM Incharge / Dean to view call status.
     */
    public function view(User $user, CallLog $call): bool
    {
        $userId = (int) ($user->id ?? preg_replace('/\D/', '', (string) ($user->phnno ?? $user->usercode ?? 0)));
        $roleId = method_exists($user, 'getActiveRoleId') ? (int) $user->getActiveRoleId() : (int) ($user->role_id ?? 0);

        return $call->user_id === $userId || in_array($roleId, [2, 3, 7], true);
    }
}
