<?php

namespace Modules\Auth\Services;

use Modules\Auth\Models\Menu;
use Modules\Auth\Models\MenuAccessRole;
use Modules\Auth\Models\Role;
use Illuminate\Support\Facades\Log;

class MenuService
{
    /**
     * Get structured navigation menus for the authenticated user and their active role.
     */
    

    public static function getMenusForUser($user): array
    {
        if (!$user) {
            return [];
        }

        $roleId = method_exists($user, 'getActiveRoleId') ? (int) $user->getActiveRoleId() : (int) ($user->role_id ?? 2);
        $roleMenus = MenuAccessRole::forRole($roleId);

        $menuGroups = [];
        $parentCache = [];

        foreach ($roleMenus as $access) {
            $menu = $access->menu;
            if (!$menu) {
                continue;
            }

            if ((int) $access->mposition === 1) {
                if (!isset($menuGroups[$menu->menu_id])) {
                    $menuGroups[$menu->menu_id] = [
                        'main' => $menu,
                        'access' => $access,
                        'submenus' => [],
                    ];
                }
            } elseif ((int) $access->mposition === 2) {
                $parentId = $menu->parent_menu_id ? (int) $menu->parent_menu_id : null;

                if ($parentId && !isset($menuGroups[$parentId])) {
                    if (!array_key_exists($parentId, $parentCache)) {
                        $parentCache[$parentId] = Menu::where('menu_id', $parentId)->first();
                    }
                    $parentMenu = $parentCache[$parentId];
                    if ($parentMenu) {
                        $menuGroups[$parentId] = [
                            'main' => $parentMenu,
                            'access' => $access,
                            'submenus' => [],
                        ];
                    }
                }

                if ($parentId && isset($menuGroups[$parentId])) {
                    $menuGroups[$parentId]['submenus'][] = [
                        'menu' => $menu,
                        'access' => $access,
                    ];
                } else {
                    $menuGroups[$menu->menu_id] = [
                        'main' => $menu,
                        'access' => $access,
                        'submenus' => [],
                    ];
                }
            }
        }

        return $menuGroups;
    }







    /**
     * Resolve the route URL for a given controller reference.
     * Uses defensive Route::has() checks to guarantee zero RouteNotFoundExceptions.
     */
    public static function resolveMenuUrl(?string $controllerRef): string
    {
        $controllerRef = trim((string)$controllerRef);

        if (preg_match('/step\D*(\d+)/i', $controllerRef, $matches)) {
            $step = (int)$matches[1];
            return \Illuminate\Support\Facades\Route::has('dashboards.index')
                ? route('dashboards.index', ['step' => $step])
                : url('/step' . $step);
        }
        if (str_starts_with($controllerRef, 'dashboards?step=')) {
            $step = (int)str_replace('dashboards?step=', '', $controllerRef);
            return \Illuminate\Support\Facades\Route::has('dashboards.index')
                ? route('dashboards.index', ['step' => $step])
                : url('/step' . $step);
        }

        $safeRoute = function(string $routeName, array $params = []) use ($controllerRef): string {
            return \Illuminate\Support\Facades\Route::has($routeName)
                ? route($routeName, $params)
                : url('/' . ltrim($controllerRef, '/'));
        };

        return match ($controllerRef) {
            'crm/stddata' => $safeRoute('crm.stddata', ['tab' => 'stddata']),
            'crm/stdsearch' => $safeRoute('crm.stdsearch', ['tab' => 'stdsearch']),
            'crm/crmdatatracking', 'crm/datatracking' => $safeRoute('crm.crmdatatracking', ['tab' => 'stdsearch']),
            'crm/employeelist', 'crm/employee-list' => $safeRoute('crm.employeelist', ['tab' => 'employeelist']),
            'crm/percoupongen', 'percoupongen', 'coupoungenration', 'crm/coupoungenration', 'crm/couponinfo', 'crm/coupon-info' => $safeRoute('crm.percoupongen', ['tab' => 'couponinfo']),
            'discountcoupon', 'crm/discountcoupon' => $safeRoute('crm.discountcoupon', ['tab' => 'discountcoupon']),
            'crm/index' => $safeRoute('crm.stddata', ['tab' => 'stddata']),
           
                       'leads/allottedleads' => $safeRoute('leads.allotted'),
            'leads/leadsallocation' => $safeRoute('leads.allocation', ['tab' => 'allocation']),
            'leads/leadsupload' => $safeRoute('leads.upload', ['tab' => 'upload']),
            'leads/leads input', 'leads/leadsinput', 'leads/lead-input', 'leads/leads-input' => $safeRoute('leads.input', ['tab' => 'input']),
            'leads/index' => $safeRoute('leads.index'),
            'bulkleads/allottedleads' => $safeRoute('bulkleads.allotted'),
            'bulkleads/leadsallocation' => $safeRoute('bulkleads.allocation', ['tab' => 'allocation']),
            'bulkleads/leadsdetails' => $safeRoute('bulkleads.details'),
            'bulkleads/leadsupload' => $safeRoute('bulkleads.upload', ['tab' => 'upload']),
            'bulkleads/attendance' => $safeRoute('bulkleads.attendance'),
            'bulkleads/index' => $safeRoute('bulkleads.index'),


            'finance/paiddetails' => $safeRoute('finance.paiddetails', ['tab' => 'paiddetails']),
            'finance/payfee' => $safeRoute('dashboards.index', ['step' => 1]),
            'finance/index' => $safeRoute('finance.index'),

            
            'exam/examslotdata', 'exam/index', 'examslotdata' => $safeRoute('exam.examslotdata'),
            'exam/totaldetails', 'exam/TotalDetails', 'totaldetails' => $safeRoute('exam.totaldetails'),


            'kpi/studentkpi' => $safeRoute('kpi.studentkpi', ['tab' => 'studentkpi']),
            'kpi/telecallerkpi' => $safeRoute('kpi.telecallerkpi', ['tab' => 'telecallerkpi']),
            'kpi/leadskpi' => $safeRoute('kpi.leadskpi', ['tab' => 'leadskpi']),
            'kpi/errors', 'kpi/errorlogs', 'kpi/errorkpi' => $safeRoute('kpi.errors', ['tab' => 'errorkpi']),
            'kpi/counsellerkpi' => $safeRoute('kpi.counsellerkpi', ['tab' => 'counsellerkpi']),
            'kpi/index' => $safeRoute('kpi.index', ['tab' => 'kpi']),
            'sms/index', 'sms' => $safeRoute('sms.index'),
            default => url('/' . ltrim($controllerRef, '/')),
        };
    }

    /**
     * Check if a submenu item is active based on current path and active tab.
     */
    public static function isSubActive(?string $controllerRef, string $currentPath, ?string $currentTab = null): bool
    {
        $controllerRef = trim((string)$controllerRef);
        $currentPath = trim($currentPath, '/');
        $currentTab = (string)$currentTab;

        if (preg_match('/step\D*(\d+)/i', $controllerRef, $matches)) {
            $stepNum = (int)$matches[1];
            return (request()->routeIs('dashboards.*') && request()->query('step', 1) == $stepNum) || $currentPath === 'step' . $stepNum;
        }

               return match ($controllerRef) {
            'Dashoard/Dashoard', 'Dashoard/dashoard', 'Dashboard/Dashoard', 'dean/dashboard' => request()->routeIs('dean.dashboard') || str_contains(strtolower($currentPath), 'dashoard') || str_contains(strtolower($currentPath), 'dean/dashboard'),
            'crm/stddata' => $currentTab === 'stddata' || request()->routeIs('crm.stddata') || $currentPath === 'crm/stddata',

            'crm/crmdatatracking', 'crm/datatracking' => request()->routeIs('crm.crmdatatracking') || str_contains($currentPath, 'crmdatatracking'),
            'crm/employeelist', 'crm/employee-list' => $currentTab === 'employeelist' || request()->routeIs('crm.employeelist*') || str_contains($currentPath, 'employeelist') || str_contains($currentPath, 'employee-list'),
            'crm/stdsearch' => (request()->routeIs('crm.stdsearch') && !str_contains($currentPath, 'crmdatatracking')) || ($currentPath === 'crm/stdsearch' && !str_contains($currentPath, 'crmdatatracking')),
            'crm/percoupongen', 'percoupongen', 'coupoungenration', 'crm/coupoungenration', 'crm/couponinfo', 'crm/coupon-info' => !str_contains($currentPath, 'discountcoupon') && !request()->routeIs('crm.discountcoupon*') && ($currentTab === 'couponinfo' || request()->routeIs('crm.percoupongen*') || request()->routeIs('crm.couponinfo*') || request()->routeIs('crm.coupoungenration*') || str_contains($currentPath, 'percoupongen') || str_contains($currentPath, 'coupoungenration') || str_contains($currentPath, 'coupon-info') || str_contains($currentPath, 'couponinfo')),
            'discountcoupon', 'crm/discountcoupon' => request()->routeIs('crm.discountcoupon*') || str_contains($currentPath, 'discountcoupon') || $currentTab === 'discountcoupon',
            
                       'bulkleads/attendance' => request()->routeIs('bulkleads.attendance*') || str_contains($currentPath, 'bulkleads/attendance'),
            'bulkleads/allottedleads' => request()->routeIs('bulkleads.allotted') || str_contains($currentPath, 'bulkleads/allotted'),
            'bulkleads/leadsallocation' => request()->routeIs('bulkleads.allocation') || str_contains($currentPath, 'bulkleads/leadsallocation'),
            'bulkleads/leadsdetails' => request()->routeIs('bulkleads.details*') || str_contains($currentPath, 'bulkleads/leadsdetails'),
            'bulkleads/leadsupload' => request()->routeIs('bulkleads.upload') || str_contains($currentPath, 'bulkleads/leadsupload'),
            'leads/allottedleads' => !str_contains($currentPath, 'bulkleads') && (request()->routeIs('leads.allotted') || str_contains($currentPath, 'allotted')),
            'leads/leadsallocation' => !str_contains($currentPath, 'bulkleads') && ($currentTab === 'allocation' || request()->routeIs('leads.allocation') || str_contains($currentPath, 'allocation')),
            'leads/leadsupload' => !str_contains($currentPath, 'bulkleads') && ($currentTab === 'upload' || request()->routeIs('leads.upload') || str_contains($currentPath, 'leadsupload')),


            
            'leads/leads input', 'leads/leadsinput', 'leads/lead-input', 'leads/leads-input' => $currentTab === 'input' || request()->routeIs('leads.input') || str_contains($currentPath, 'leadsinput') || str_contains($currentPath, 'leads-input') || str_contains($currentPath, 'leads%20input') || str_contains($currentPath, 'leads input'),
            'finance/paiddetails' => request()->routeIs('finance.paiddetails') || str_contains($currentPath, 'paiddetails'),
            'finance/payfee' => str_contains($currentPath, 'payfee'),
            
                        'exam/totaldetails', 'exam/TotalDetails', 'totaldetails' => request()->routeIs('exam.totaldetails*') || str_contains(strtolower($currentPath), 'totaldetails'),
            'exam/Emp-slots', 'exam/emp-slots', 'emp-slots' => request()->routeIs('exam.empslots*') || str_contains(strtolower($currentPath), 'emp-slots'),
            'exam/vsat-uploaddata', 'vsat-uploaddata' => request()->routeIs('exam.vsatuploaddata*') || str_contains(strtolower($currentPath), 'vsat-uploaddata'),
            'exam/examslotdata', 'exam/index' => (request()->routeIs('exam.*') && !request()->routeIs('exam.totaldetails*') && !request()->routeIs('exam.empslots*') && !request()->routeIs('exam.vsatuploaddata*')) || (str_contains($currentPath, 'exam') && !str_contains(strtolower($currentPath), 'totaldetails') && !str_contains(strtolower($currentPath), 'emp-slots') && !str_contains(strtolower($currentPath), 'vsat-uploaddata')),

            
            
            'exam/examslotdata', 'exam/index' => (request()->routeIs('exam.*') && !request()->routeIs('exam.totaldetails*') && !request()->routeIs('exam.empslots*')) || (str_contains($currentPath, 'exam') && !str_contains(strtolower($currentPath), 'totaldetails') && !str_contains(strtolower($currentPath), 'emp-slots')),

            'kpi/studentkpi' => request()->routeIs('kpi.studentkpi') || $currentTab === 'studentkpi' || str_contains($currentPath, 'studentkpi'),
            'kpi/telecallerkpi' => request()->routeIs('kpi.telecallerkpi') || $currentTab === 'telecallerkpi' || str_contains($currentPath, 'telecallerkpi'),
            'kpi/leadskpi' => request()->routeIs('kpi.leadskpi') || $currentTab === 'leadskpi' || str_contains($currentPath, 'leadskpi'),
            'kpi/counsellerkpi' => request()->routeIs('kpi.counsellerkpi') || $currentTab === 'counsellerkpi' || str_contains($currentPath, 'counsellerkpi'),
            default => $currentPath === trim($controllerRef, '/'),
        };
    }

    /**
     * Get SVG icon markup for a menu item.
     */
    public static function getMenuSvgIcon(?string $iconName, ?string $menuCode): string
    {
        $code = strtoupper((string)$menuCode);
        $icon = (string)$iconName;

        if (str_starts_with($code, 'DASH')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>';
        }
        if (str_starts_with($code, 'CRM')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>';
        }

        if (str_starts_with($code, 'BULKC') || str_starts_with($code, 'BULKL') || str_contains($icon, 'phone')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
        }
        
        if (str_starts_with($code, 'LEADS')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        }
        if (str_starts_with($code, 'FINA')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>';
        }
        if (str_starts_with($code, 'EXAM')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>';
        }
        if (str_contains($icon, 'envelope') || str_starts_with($code, 'SMS')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
        }
        if (str_starts_with($code, 'KPI')) {
            return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>';
        }
        return '<svg class="menu-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/></svg>';
    }

    /**
     * Check if dashboard is active for the current user and view.
     */
    public static function isDashboardActive(?int $roleId, ?string $currentTab = null): bool
    {
        if (RoleService::isTelecaller((int)$roleId)) {
            return request()->routeIs('leads.allotted') && empty($currentTab);
        }

        return ($currentTab === 'overview' || empty($currentTab))
            && !request()->routeIs('leads.*')
            && !request()->routeIs('finance.*')
            && !request()->routeIs('sms.*')
            && !request()->routeIs('kpi.*')
            && !request()->routeIs('crm.std*');
    }
}


