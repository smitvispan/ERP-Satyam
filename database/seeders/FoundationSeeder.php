<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\ErpPermission;
use App\Models\ErpRole;
use App\Models\ErpSetting;
use App\Models\Plant;
use Illuminate\Database\Seeder;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $shapar = Plant::query()->firstOrCreate(
            ['code' => 'SM-U1'],
            [
                'name' => 'Satyam Metals Unit-1 (Shapar)',
                'location' => 'Veraval - Shapar, Rajkot',
                'address' => 'Plot No. 158-160, 162 & 163, S.I.D.C., Nr. Jayshree School, Veraval - Shapar, Rajkot 360 024',
                'is_external_jobworker' => false,
                'is_active' => true,
            ]
        );

        $aji = Plant::query()->firstOrCreate(
            ['code' => 'SM-U2'],
            [
                'name' => 'Satyam Metals Unit-2 (Aji)',
                'location' => 'Aji GIDC, Rajkot',
                'is_external_jobworker' => false,
                'is_active' => true,
            ]
        );

        Plant::query()->firstOrCreate(
            ['code' => 'FCI'],
            [
                'name' => 'FCI Unit',
                'location' => 'Rajkot',
                'is_external_jobworker' => true,
                'is_active' => true,
            ]
        );

        $departments = [
            ['code' => 'FDY', 'name' => 'Foundry', 'plant_id' => $shapar->id],
            ['code' => 'MCS', 'name' => 'Machine Shop', 'plant_id' => $shapar->id],
            ['code' => 'QC', 'name' => 'Quality Control', 'plant_id' => $shapar->id],
            ['code' => 'PPC', 'name' => 'Planning & Dispatch', 'plant_id' => $shapar->id],
            ['code' => 'PST', 'name' => 'Purchase & Stores', 'plant_id' => $shapar->id],
            ['code' => 'MNT', 'name' => 'Maintenance', 'plant_id' => $shapar->id],
            ['code' => 'HR', 'name' => 'HR & MR', 'plant_id' => $shapar->id],
            ['code' => 'ACC', 'name' => 'Accounts', 'plant_id' => $shapar->id],
            ['code' => 'AJI-FDY', 'name' => 'Foundry (Aji)', 'plant_id' => $aji->id],
        ];
        foreach ($departments as $dept) {
            Department::query()->firstOrCreate(['code' => $dept['code']], $dept + ['is_active' => true]);
        }

        $permissions = [
            ['key' => 'dashboard.view', 'module' => 'Dashboard', 'label' => 'View management dashboard'],
            ['key' => 'customer.view', 'module' => 'Masters', 'label' => 'View customers & aliases'],
            ['key' => 'customer.manage', 'module' => 'Masters', 'label' => 'Create & edit customers'],
            ['key' => 'production.create', 'module' => 'Production', 'label' => 'Create production plans & entries'],
            ['key' => 'production.approve', 'module' => 'Production', 'label' => 'Approve production plans'],
            ['key' => 'stock.view', 'module' => 'Inventory', 'label' => 'View 3-stage stock balances'],
            ['key' => 'stock.adjust', 'module' => 'Inventory', 'label' => 'Adjust stock ledger'],
            ['key' => 'rejection.create', 'module' => 'Quality', 'label' => 'Record rejections & inspections'],
            ['key' => 'rejection.approve', 'module' => 'Quality', 'label' => 'Approve QC release & deviations'],
            ['key' => 'dispatch.create', 'module' => 'Dispatch', 'label' => 'Create challans & invoices'],
            ['key' => 'dispatch.approve', 'module' => 'Dispatch', 'label' => 'Approve gate release'],
            ['key' => 'complaint.manage', 'module' => 'Quality', 'label' => 'Manage customer complaints & CAPA'],
            ['key' => 'employee.view', 'module' => 'HR', 'label' => 'View employee directory'],
            ['key' => 'employee.manage', 'module' => 'HR', 'label' => 'Manage employees & leave approvals'],
            ['key' => 'reports.export', 'module' => 'Reports', 'label' => 'Export CSV, Excel & PDF reports'],
            ['key' => 'settings.manage', 'module' => 'Settings', 'label' => 'Manage plants, roles & settings'],
        ];
        $permIds = [];
        foreach ($permissions as $perm) {
            $permIds[$perm['key']] = ErpPermission::query()->firstOrCreate(['key' => $perm['key']], $perm)->id;
        }

        $roles = [
            ['slug' => 'super-admin', 'name' => 'Super Admin', 'description' => 'Full enterprise access across all plants', 'is_system' => true, 'perms' => array_keys($permIds)],
            ['slug' => 'operations-manager', 'name' => 'Production Manager', 'description' => 'Foundry, Machining, Planning, Stock & Dispatch', 'is_system' => true, 'perms' => ['dashboard.view', 'customer.view', 'production.create', 'production.approve', 'stock.view', 'rejection.create', 'dispatch.create', 'reports.export']],
            ['slug' => 'quality-manager', 'name' => 'Quality Manager', 'description' => 'Inspections, Rejections, Calibration & CAPA', 'is_system' => true, 'perms' => ['dashboard.view', 'rejection.create', 'rejection.approve', 'complaint.manage', 'reports.export']],
            ['slug' => 'hr-manager', 'name' => 'HR Manager', 'description' => 'Employees, Leave Approvals & Training', 'is_system' => true, 'perms' => ['dashboard.view', 'employee.view', 'employee.manage', 'reports.export']],
            ['slug' => 'employee', 'name' => 'Employee', 'description' => 'Self-service leave & assigned station entries', 'is_system' => true, 'perms' => ['dashboard.view']],
        ];
        foreach ($roles as $r) {
            $role = ErpRole::query()->firstOrCreate(
                ['slug' => $r['slug']],
                ['name' => $r['name'], 'description' => $r['description'], 'is_system' => $r['is_system']]
            );
            $role->permissions()->sync(array_map(fn (string $k) => $permIds[$k], $r['perms']));
        }

        $settings = [
            ['key' => 'company.name', 'value' => 'SATYAM METALS', 'group' => 'company'],
            ['key' => 'company.address', 'value' => 'Plot No. 158-160, 162 & 163, S.I.D.C., Nr. Jayshree School, Veraval - Shapar, Rajkot 360 024', 'group' => 'company'],
            ['key' => 'company.financial_year', 'value' => '2026-27', 'group' => 'general'],
            ['key' => 'planning.multiplier', 'value' => '1.5', 'group' => 'planning'],
            ['key' => 'leave.notice_days', 'value' => '1', 'group' => 'hr'],
        ];
        foreach ($settings as $setting) {
            ErpSetting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
