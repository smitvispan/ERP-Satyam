<?php

namespace Database\Seeders;

use App\Models\ErpDefectType;
use App\Models\ErpMachine;
use App\Models\Plant;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $shapar = Plant::query()->where('code', 'SM-U1')->first() ?? Plant::query()->first();

        $defects = [
            ['code' => 'BH', 'name' => 'Blow Hole', 'stage' => 'Foundry'],
            ['code' => 'SAND', 'name' => 'Sand Inclusion', 'stage' => 'Foundry'],
            ['code' => 'COLD', 'name' => 'Cold Shut', 'stage' => 'Foundry'],
            ['code' => 'LEAK', 'name' => 'Leakage', 'stage' => 'Foundry'],
            ['code' => 'SHRINK', 'name' => 'Shrinkage', 'stage' => 'Foundry'],
            ['code' => 'SP', 'name' => 'Slag / Pin Hole', 'stage' => 'Foundry'],
            ['code' => 'EM', 'name' => 'Extra Metal', 'stage' => 'Foundry'],
            ['code' => 'RIB_BRK', 'name' => 'Rib Break', 'stage' => 'Foundry'],
            ['code' => 'MLD_OUT', 'name' => 'Mould Out / Up Down', 'stage' => 'Foundry'],
            ['code' => 'MLD_BRK', 'name' => 'Mould Break', 'stage' => 'Foundry'],
            ['code' => 'BHATTI_CRK', 'name' => 'Bhatti Crack / FCE Break', 'stage' => 'Foundry'],
            ['code' => 'TEJAI_CRK', 'name' => 'Tejai Crack / Box Break', 'stage' => 'Foundry'],
            ['code' => 'OTHER', 'name' => 'Other Foundry Defect', 'stage' => 'Foundry'],
            ['code' => 'CR', 'name' => 'Casting Rejection at Machine Shop', 'stage' => 'Machining'],
            ['code' => 'MR', 'name' => 'Machining Rejection', 'stage' => 'Machining'],
        ];
        foreach ($defects as $d) {
            ErpDefectType::query()->firstOrCreate(['code' => $d['code']], $d);
        }

        if ($shapar) {
            $machines = [
                ['code' => 'VTL-01', 'name' => 'VTL 01', 'machine_type' => 'VTL', 'plant_id' => $shapar->id],
                ['code' => 'VTL-02', 'name' => 'VTL 02', 'machine_type' => 'VTL', 'plant_id' => $shapar->id],
                ['code' => 'VTL-03', 'name' => 'VTL 03', 'machine_type' => 'VTL', 'plant_id' => $shapar->id],
                ['code' => 'VTL-04', 'name' => 'VTL 04', 'machine_type' => 'VTL', 'plant_id' => $shapar->id],
                ['code' => 'CNC-01', 'name' => 'CNC 01', 'machine_type' => 'CNC', 'plant_id' => $shapar->id],
                ['code' => 'IND-01', 'name' => 'Induction Furnace 01', 'machine_type' => 'Induction', 'plant_id' => $shapar->id],
                ['code' => 'CUP-01', 'name' => 'Cupola Shapar', 'machine_type' => 'Cupola', 'plant_id' => $shapar->id],
            ];
            foreach ($machines as $m) {
                ErpMachine::query()->firstOrCreate(['code' => $m['code']], $m + ['status' => 'Active']);
            }
        }
    }
}
