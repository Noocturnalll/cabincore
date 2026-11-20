<?php

namespace Database\Seeders;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\User;
use Illuminate\Database\Seeder;

class CbmStationSeeder extends Seeder
{
    public function run(): void
    {
        $airports = Airport::pluck('nama', 'kode')->all();

        // 3 Divisions across Indonesia for CBM:
        $stations = [
            // KORHUB 1: CGK, HLP, CBN (Base CBM)
            ['code' => 'CGK', 'name' => $airports['CGK'] ?? 'Soekarno-Hatta International Airport', 'area' => CbmStation::AREA_BASE, 'role' => RoleHelper::PIC_CBM, 'notes' => 'KORHUB 1 (CGK, HLP, CBN) & KORHUB A/C PAINTING'],
            ['code' => 'HLP', 'name' => $airports['HLP'] ?? 'Halim Perdanakusuma International Airport', 'area' => CbmStation::AREA_BASE, 'role' => RoleHelper::PIC_CBM, 'notes' => 'KORHUB 1 (CGK, HLP, CBN)'],
            ['code' => 'CBN', 'name' => $airports['CBN'] ?? 'Cakrabhuwana / Penggung Airport', 'area' => CbmStation::AREA_BASE, 'role' => RoleHelper::PIC_CBM, 'notes' => 'KORHUB 1 (CGK, HLP, CBN)'],

            // KORHUB 2: KNO, BTH, PLM, PDG, PKU + KORHUB 6 (DMK) & KORHUB 7 (KUL, SZB)
            ['code' => 'KNO', 'name' => $airports['KNO'] ?? 'Kualanamu International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 2 (KNO, BTH, PLM, PDG, PKU) & KORHUB A/C PAINTING'],
            ['code' => 'BTH', 'name' => $airports['BTH'] ?? 'Hang Nadim International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 2 (KNO, BTH, PLM, PDG, PKU)'],
            ['code' => 'PLM', 'name' => $airports['PLM'] ?? 'Sultan Mahmud Badaruddin II Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 2 (KNO, BTH, PLM, PDG, PKU)'],
            ['code' => 'PDG', 'name' => $airports['PDG'] ?? 'Minangkabau International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 2 (KNO, BTH, PLM, PDG, PKU)'],
            ['code' => 'PKU', 'name' => $airports['PKU'] ?? 'Sultan Syarif Kasim II International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 2 (KNO, BTH, PLM, PDG, PKU)'],
            ['code' => 'DMK', 'name' => $airports['DMK'] ?? 'Don Mueang International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 6 (DMK)'],
            ['code' => 'KUL', 'name' => $airports['KUL'] ?? 'Kuala Lumpur International Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 7 (KUL, SZB)'],
            ['code' => 'SZB', 'name' => $airports['SZB'] ?? 'Sultan Abdul Aziz Shah Airport', 'area' => CbmStation::AREA_OUT_A, 'role' => RoleHelper::PIC_OUT_STA_A, 'notes' => 'KORHUB 7 (KUL, SZB)'],

            // KORHUB 3: SUB, SRG, SOC, YIA, PNK
            ['code' => 'SUB', 'name' => $airports['SUB'] ?? 'Juanda International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 3 (SUB, SRG, SOC, YIA, PNK) & KORHUB A/C PAINTING'],
            ['code' => 'SRG', 'name' => $airports['SRG'] ?? 'Jenderal Ahmad Yani International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 3 (SUB, SRG, SOC, YIA, PNK)'],
            ['code' => 'SOC', 'name' => $airports['SOC'] ?? 'Adi Soemarmo International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 3 (SUB, SRG, SOC, YIA, PNK)'],
            ['code' => 'YIA', 'name' => $airports['YIA'] ?? 'Yogyakarta International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 3 (SUB, SRG, SOC, YIA, PNK)'],
            ['code' => 'PNK', 'name' => $airports['PNK'] ?? 'Supadio International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 3 (SUB, SRG, SOC, YIA, PNK)'],

            // KORHUB 4: DPS, LOP, KOE, BDJ
            ['code' => 'DPS', 'name' => $airports['DPS'] ?? 'I Gusti Ngurah Rai International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 4 (DPS, LOP, KOE, BDJ)'],
            ['code' => 'LOP', 'name' => $airports['LOP'] ?? 'Lombok International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 4 (DPS, LOP, KOE, BDJ)'],
            ['code' => 'KOE', 'name' => $airports['KOE'] ?? 'El Tari Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 4 (DPS, LOP, KOE, BDJ)'],
            ['code' => 'BDJ', 'name' => $airports['BDJ'] ?? 'Syamsudin Noor International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 4 (DPS, LOP, KOE, BDJ)'],

            // KORHUB 5: UPG, BPN, MDC, AMQ
            ['code' => 'UPG', 'name' => $airports['UPG'] ?? 'Sultan Hasanuddin International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 5 (UPG, BPN, MDC, AMQ) & KORHUB A/C PAINTING'],
            ['code' => 'BPN', 'name' => $airports['BPN'] ?? 'Sultan Aji Muhammad Sulaiman Sepinggan Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 5 (UPG, BPN, MDC, AMQ)'],
            ['code' => 'MDC', 'name' => $airports['MDC'] ?? 'Sam Ratulangi International Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 5 (UPG, BPN, MDC, AMQ)'],
            ['code' => 'AMQ', 'name' => $airports['AMQ'] ?? 'Pattimura Airport', 'area' => CbmStation::AREA_OUT_B, 'role' => RoleHelper::PIC_OUT_STA_B, 'notes' => 'KORHUB 5 (UPG, BPN, MDC, AMQ)'],
        ];

        // Match existing PIC user for CGK if available
        $cbmUser = User::role(RoleHelper::PIC_CBM)->first();

        foreach ($stations as $sta) {
            CbmStation::updateOrCreate(
                ['station_code' => $sta['code']],
                [
                    'station_name' => $sta['name'],
                    'area' => $sta['area'],
                    'pic_role' => $sta['role'],
                    'pic_user_id' => $sta['code'] === 'CGK' ? $cbmUser?->id : null,
                    'status' => 'Aktif',
                    'notes' => $sta['notes'],
                ]
            );
        }
    }
}
