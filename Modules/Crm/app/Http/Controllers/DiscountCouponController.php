<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CouponInfo;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DiscountCouponController extends Controller
{
    /**
     * Display the Discount Coupon Master interface (finance.couponinfo) using Eloquent models.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? $user->getActiveRoleId() : \Modules\Auth\Services\RoleService::defaultStaffRoleId();
        $roleName = $user ? $user->role_label : 'CRM Official';
        $activeTab = $request->query('tab', 'discountcoupon');

        $roleMenus = collect();
        try {
            $roleMenus = \Modules\Auth\Models\MenuAccessRole::forRole($roleId);
        } catch (\Throwable $e) {}

        $availableRoles = collect();
        try {
            $userAssigned = $user ? $user->getAssignedRoles() : [];
            $availableRoles = !empty($userAssigned)
                ? collect($userAssigned)->map(fn($r) => (object)['role_id' => (int)$r['role_id'], 'role_name' => $r['role_name']])
                : \Modules\Auth\Models\Role::where('role_id', $roleId)->get();
        } catch (\Throwable $e) {}

        // Fetch currently ACTIVE Default coupon via Eloquent Model
        $activeDefaultCoupon = CouponInfo::where(function ($q) {
                $q->where('coupontype', 'DEFAULT')
                  ->orWhere('coupontype', 'BATCH')
                  ->orWhereNull('coupontype');
            })
            ->where('coupstatus', 'ACTIVE')
            ->orderBy('id', 'desc')
            ->first();

        // Fetch currently ACTIVE Counseller coupon via Eloquent Model
        $activeCounsellerCoupon = CouponInfo::where('coupontype', 'COUNSELLER')
            ->where('coupstatus', 'ACTIVE')
            ->orderBy('id', 'desc')
            ->first();

        $filterType = strtoupper(trim((string) $request->query('type', 'ALL')));
        if (!in_array($filterType, ['ALL', 'DEFAULT', 'COUNSELLER'], true)) {
            $filterType = 'ALL';
        }

        // Fetch all coupons history via Eloquent Model
        $couponsQuery = CouponInfo::query();
        if ($filterType === 'COUNSELLER') {
            $couponsQuery->where('coupontype', 'COUNSELLER');
        } elseif ($filterType === 'DEFAULT') {
            $couponsQuery->where(function ($q) {
                $q->where('coupontype', 'DEFAULT')
                  ->orWhere('coupontype', 'BATCH')
                  ->orWhereNull('coupontype');
            });
        }
        $coupons = $couponsQuery->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $totalCount = CouponInfo::count();
        $activeCount = CouponInfo::where('coupstatus', 'ACTIVE')->count();
        $inactiveCount = CouponInfo::where('coupstatus', '!=', 'ACTIVE')->count();

        return view('crm::discountcoupon', [
            'user'                   => $user,
            'roleId'                 => $roleId,
            'roleName'               => $roleName,
            'roleMenus'              => $roleMenus,
            'availableRoles'         => $availableRoles,
            'activeCoupon'           => $activeDefaultCoupon,
            'activeDefaultCoupon'    => $activeDefaultCoupon,
            'activeCounsellerCoupon' => $activeCounsellerCoupon,
            'filterType'             => $filterType,
            'coupons'                => $coupons,
            'totalCount'             => $totalCount,
            'activeCount'            => $activeCount,
            'inactiveCount'          => $inactiveCount,
            'activeTab'              => $activeTab,
            'todayDate'              => date('Y-m-d'),
        ]);
    }

    /**
     * Save a new discount coupon (DEFAULT or COUNSELLER).
     * Stops the last active coupon of the same type and activates the new one from coupstartdate
     * (previous coupon's closed date becomes this coupon's start date).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'coupontype'     => 'nullable|in:DEFAULT,COUNSELLER',
            'coupstartdate'  => 'required|string',
            'couponname'     => 'required|string|max:255',
            'discountamount' => 'required|numeric|min:0|max:1200',
            'coupstdcount'   => 'nullable|integer|min:1',
        ]);

        $couponType = strtoupper(trim((string) $request->input('coupontype', 'DEFAULT')));
        if (!in_array($couponType, ['DEFAULT', 'COUNSELLER'], true)) {
            $couponType = 'DEFAULT';
        }

        $startDate = trim($request->input('coupstartdate'));
        $name      = trim($request->input('couponname'));
        $amount    = (float)$request->input('discountamount');
        $hasCount  = $request->filled('coupstdcount') && (int)$request->input('coupstdcount') > 0;
        $stdCount  = $hasCount ? (int)$request->input('coupstdcount') : null;
        $userCode  = Auth::user()?->usercode ?? '02598';
        $ip        = $request->ip() ?? '127.0.0.1';

        // Auto-generate clean coupon code identifier
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
        $code = substr($code, 0, 14);
        if (empty($code)) {
            $code = ($couponType === 'COUNSELLER' ? '27COUNS' : '27DISC') . (int)$amount;
        }

        // 1. STOP previously active coupon(s) of the SAME type ONLY
        // End/Closing date of previous coupon becomes the start date of this new coupon
        $previousQuery = CouponInfo::where('coupstatus', 'ACTIVE');
        if ($couponType === 'COUNSELLER') {
            $previousQuery->where('coupontype', 'COUNSELLER');
        } else {
            $previousQuery->where(function ($q) {
                $q->where('coupontype', 'DEFAULT')
                  ->orWhere('coupontype', 'BATCH')
                  ->orWhereNull('coupontype');
            });
        }
        $previousActive = $previousQuery->get();

        if ($previousActive->isNotEmpty()) {
            CouponInfo::whereIn('id', $previousActive->pluck('id'))
                ->update([
                    'coupstatus'    => 'INACTIVE',
                    'coupclosedate' => $startDate,
                    'log_timestamp' => now(),
                ]);
        }

        // 2. Insert and ACTIVATE the new discount coupon via Eloquent Model
        CouponInfo::create([
            'couponyear'     => '2027-28',
            'campuscode'     => 'VAD',
            'coupontype'     => $couponType,
            'coupstartdate'  => $startDate,
            'couponname'     => $name,
            'discountamount' => number_format($amount, 2, '.', ''),
            'discount'       => $amount,
            'coupstdcount'   => $stdCount,
            'coupcount'      => $stdCount,
            'coupcurrcount'  => 0,
            'couponsno'      => $code,
            'coupstatus'     => 'ACTIVE',
            'coupclosedate'  => null,
            'log_userid'     => $userCode,
            'log_ipaddress'  => $ip,
            'log_timestamp'  => now(),
        ]);

        $typeLabel = $couponType === 'COUNSELLER' ? 'Counseller' : 'Default';
        $stoppedNote = $previousActive->isNotEmpty()
            ? " Previous {$typeLabel} coupon ('{$previousActive->first()->couponname}') closed on {$startDate}."
            : "";

        $quotaMsg = $stdCount ? "for {$stdCount} students" : "for ALL students (works until stopped)";

        return redirect()->route('crm.discountcoupon', ['tab' => 'discountcoupon', 'form_type' => $couponType])
            ->with('status', "✓ New {$typeLabel} coupon '{$name}' (₹" . number_format($amount, 2) . ") activated {$quotaMsg} starting from {$startDate}!{$stoppedNote}");
    }

    /**
     * Stop/Deactivate an active coupon via Eloquent Model.
     */
    public function stop(int $id): RedirectResponse
    {
        $coupon = CouponInfo::find($id);
        if (!$coupon) {
            return redirect()->back()->with('error', 'Coupon record not found.');
        }

        $coupon->update([
            'coupstatus'    => 'INACTIVE',
            'coupclosedate' => date('Y-m-d'),
            'log_timestamp' => now(),
        ]);

        return redirect()->back()
            ->with('status', "✓ Coupon '{$coupon->couponname}' has been stopped successfully.");
    }

    /**
     * Re-activate a previously stopped coupon of its type (DEFAULT or COUNSELLER).
     */
    public function activate(int $id): RedirectResponse
    {
        $target = CouponInfo::find($id);
        if (!$target) {
            return redirect()->back()->with('error', 'Coupon record not found.');
        }

        $isCounseller = strtoupper(trim((string) $target->coupontype)) === 'COUNSELLER';

        // Stop all other active coupons of the SAME type only
        $deactivateQuery = CouponInfo::where('coupstatus', 'ACTIVE');
        if ($isCounseller) {
            $deactivateQuery->where('coupontype', 'COUNSELLER');
        } else {
            $deactivateQuery->where(function ($q) {
                $q->where('coupontype', 'DEFAULT')
                  ->orWhere('coupontype', 'BATCH')
                  ->orWhereNull('coupontype');
            });
        }

        $deactivateQuery->update([
            'coupstatus'    => 'INACTIVE',
            'coupclosedate' => date('Y-m-d'),
            'log_timestamp' => now(),
        ]);

        // Activate target coupon
        $target->update([
            'coupstatus'    => 'ACTIVE',
            'coupclosedate' => null,
            'log_timestamp' => now(),
        ]);

        $typeLabel = $isCounseller ? 'Counseller' : 'Default';

        return redirect()->back()
            ->with('status', "✓ {$typeLabel} coupon '{$target->couponname}' (₹" . number_format((float)$target->discountamount, 2) . ") is now ACTIVE.");
    }
}
