<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DomainSeeder extends Seeder
{
    public function run(): void
    {
        $leaveTypes = [
            ['code' => 'CL', 'name' => 'Casual Leave', 'annual_quota' => 10, 'carry_forward' => false, 'is_paid' => true],
            ['code' => 'SL', 'name' => 'Sick Leave', 'annual_quota' => 10, 'carry_forward' => false, 'is_paid' => true],
            ['code' => 'PL', 'name' => 'Privilege Leave', 'annual_quota' => 15, 'carry_forward' => true, 'is_paid' => true],
            ['code' => 'LWP', 'name' => 'Leave Without Pay', 'annual_quota' => 0, 'carry_forward' => false, 'is_paid' => false],
        ];

        foreach ($leaveTypes as $lt) {
            DB::table('leave_types')->updateOrInsert(
                ['code' => $lt['code']],
                $lt + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
