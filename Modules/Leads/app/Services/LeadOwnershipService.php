<?php

namespace Modules\Leads\Services;

use Modules\Auth\Models\User;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Leads\Models\BulkLead;
use Modules\Leads\Models\TelecallerLead;

/** Telecallers and bulk counsellors may only work on leads allocated to them. */
class LeadOwnershipService
{
    public static function isRestricted(int $roleId): bool
    {
        return RoleService::isTelecaller($roleId) || RoleService::isBulkCounsellor($roleId);
    }

    /**
     * May this user work on the lead?
     *
     * @param string $target application number or phone number
     */
    public static function canAccess(?User $user, string $target): bool
    {
        $roleId = $user ? (int) $user->getActiveRoleId() : RoleService::telecallerRoleId();
        if (!self::isRestricted($roleId)) {
            return true;
        }

        $empCode = trim((string) $user?->usercode);
        $target = trim(str_replace('APP', '', $target));
        if ($empCode === '' || $empCode === '0' || $target === '' || $target === '0') {
            return false;
        }

        // a lead allocated before the student registered is known by phone number only
        $phones = array_values(array_unique(array_filter([
            $target,
            (string) CrmStudentRegistration::where('applinano', $target)->value('phoneno'),
        ])));

        $isAllocated = TelecallerLead::where('empcode', $empCode)
            ->where(fn ($q) => $q->where('applino', $target)->orWhereIn('phoneno', $phones))
            ->exists();
        if ($isAllocated || !RoleService::isBulkCounsellor($roleId)) {
            return $isAllocated;
        }

        $numericPhones = array_filter($phones, fn (string $phone): bool => (bool) preg_match('/^\d{10,15}$/', $phone));

        return $numericPhones !== []
            && BulkLead::where('empcode', $empCode)->whereIn('phoneno', $numericPhones)->exists();
    }
}
