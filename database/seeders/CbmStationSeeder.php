<?php

namespace Database\Seeders;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\User;
use Illuminate\Database\Seeder;

class CbmStationSeeder extends Seeder
{
    public function run(): void
    {
        CbmStation::syncFromKorhubDefaults();

        // Assign CGK PIC user only when not already set manually
        $cgk = CbmStation::where('station_code', 'CGK')->first();
        if ($cgk && $cgk->pic_user_id === null) {
            $cbmUser = User::role(RoleHelper::PIC_CBM)->first();
            if ($cbmUser) {
                $cgk->update(['pic_user_id' => $cbmUser->id]);
            }
        }
    }
}
