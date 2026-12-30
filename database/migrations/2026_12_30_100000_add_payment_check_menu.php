<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Auth\Models\Menu;
use Modules\Auth\Models\MenuAccessRole;

return new class extends Migration
{
    private const CONTROLLER_REF = 'finance/paymentcheck';

    private const MENU_CODE = 'FINAPC01';

    /** Roles that may open the finance pages, see Modules/Finance/routes/web.php. */
    private const FINANCE_ROLES = [2, 3, 6, 7];

    /**
     * Add "Payment Check" next to "Paid details", for the finance roles that see "Paid details". Safe to run again.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $paid = Menu::query()->where('controller_ref', 'finance/paiddetails')->first();
            $menuId = Menu::query()->where('controller_ref', self::CONTROLLER_REF)->value('menu_id');
            if ($menuId === null) {
                $menuId = (int) Menu::query()->max('menu_id') + 1;
                $menu = [
                    'menu_id'        => $menuId,
                    'menu_code'      => self::MENU_CODE,
                    'module_id'      => $paid->module_id ?? 3,
                    'menu_name'      => 'Payment Check',
                    'controller_ref' => self::CONTROLLER_REF,
                    'icon_name'      => 'fa fa-credit-card',
                    'is_collapsible' => false,
                    'lock_status'    => 0,
                    'project_id'     => 0,
                    'campus_id'      => '1',
                    'log_timestamp'  => now(),
                    'parent_menu_id' => $paid->parent_menu_id ?? null,
                ];
                if (Schema::hasColumn('master.menus', 'created_by')) {
                    $menu['created_by'] = '1';
                }
                Menu::insert($menu);
            }

            foreach (['master', 'crm'] as $schema) {
                $table = $schema . '.menu_access_roles';
                if (!Schema::hasTable($table)) {
                    continue;
                }
                $access = (new MenuAccessRole())->setTable($table);
                $roles = $access->newQuery()->where('menu_id', $paid->menu_id ?? 0)
                    ->whereIn('role_id', self::FINANCE_ROLES)->distinct()->pluck('role_id')->all() ?: [2];
                foreach ($roles as $roleId) {
                    if ($access->newQuery()->where('menu_id', $menuId)->where('role_id', $roleId)->exists()) {
                        continue;
                    }
                    $access->newQuery()->insert([
                        'menu_code'     => self::MENU_CODE,
                        'menu_id'       => $menuId,
                        'role_id'       => $roleId,
                        'campus_id'     => '1',
                        'morder'        => (int) $access->newQuery()->where('role_id', $roleId)->max('morder') + 1,
                        'mposition'     => 2,
                        'log_timestamp' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (['master', 'crm'] as $schema) {
            $table = $schema . '.menu_access_roles';
            if (Schema::hasTable($table)) {
                (new MenuAccessRole())->setTable($table)->newQuery()->where('menu_code', self::MENU_CODE)->delete();
            }
        }
        Menu::query()->where('menu_code', self::MENU_CODE)->delete();
    }
};
