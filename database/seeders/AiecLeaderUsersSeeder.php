<?php

namespace Database\Seeders;

use App\Helpers\RoleHelper;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Seed all 29 AIEC leadership accounts (27 Group Leaders + 2 PIC AIEC) with their assigned STA,
 * position, division, Korhub, supervisor hierarchy, and permissions to access AIEC Stock & Usage.
 *
 *   php artisan db:seed --class=AiecLeaderUsersSeeder
 */
class AiecLeaderUsersSeeder extends Seeder
{
    /**
     * Exact AIEC roster mapping: NIK => [Name, Station, Role, Position Title].
     * All accounts are mapped under KORHUB 1–7 based on station (no legacy Main/Out Station split).
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    private const ACCOUNTS = [
        // PIC AIEC
        '83075251' => ['Jaka Suripto', 'CGK', RoleHelper::PIC_AIEC, 'PIC AIEC'],
        '83075406' => ['Supriyatna', 'CGK', RoleHelper::PIC_AIEC, 'PIC AIEC'],

        // BPN (KORHUB 5)
        '131240' => ['Dedy Tri Harianto', 'BPN', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC BPN'],

        // BTH (KORHUB 2)
        '155000' => ['Muhammad Ridwan', 'BTH', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC BTH'],

        // CGK (KORHUB 1)
        '83040044' => ['Nanang Kosim', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2E-B'],
        '83086810' => ['Jaenudin', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2D-A'],
        '83075871' => ['Akhmad Fauzi', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T1A-B'],
        '83087494' => ['Adim Komarudin', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T1A-C'],
        '83075877' => ['Idrus Setiawan', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2E-A'],
        '83040090' => ['Rudi Bin Hamdani', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2E-C'],
        '83074917' => ['M. Ridwan', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2D-B'],
        '152579' => ['Erik Samola', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T2D-C'],
        '83086469' => ['Dani Setiawan', 'CGK', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIC T1A-A'],

        // HLP (KORHUB 1)
        '154599' => ['Reza Fathoni', 'HLP', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC HLP'],
        '83040081' => ['Amaruloh', 'HLP', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC HLP'],

        // KNO (KORHUB 2)
        '84088210' => ['Zaki Rifana', 'KNO', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC KNO C'],
        '84088198' => ['Muhammad Fadli', 'KNO', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC KNO A'],
        '240739' => ['Janter Sem Simbolon', 'KNO', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC KNO B'],
        '131759' => ['Fachrurazie', 'KNO', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC KNO D'],

        // KOE (KORHUB 4)
        '83119340' => ['Henci Siki', 'KOE', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC KOE'],

        // MDC & AMQ (KORHUB 5)
        '240881' => ['Lira Andini', 'MDC', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC MDC - AMQ'],

        // SUB (KORHUB 3)
        '83104426' => ['Misbahul Munir', 'SUB', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC SUB A'],
        '83117269' => ['Fajar Hakim', 'SUB', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC SUB B'],
        '83117279' => ['Mohamad Samsul Efendi', 'SUB', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC SUB C'],
        '83117277' => ['Sugi Udi Santoso', 'SUB', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC SUB D'],

        // UPG (KORHUB 5)
        '83117886' => ['Ahmad', 'UPG', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC UPG A'],
        '83117892' => ['Ari Sahrial', 'UPG', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC UPG B'],
        '83117915' => ['Junaid', 'UPG', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC UPG C'],
        '83117941' => ['Samsul Bin Muhd Saleh', 'UPG', RoleHelper::LEADER_AIEC, 'GROUP LEADER AIEC UPG D'],
    ];

    public function run(): void
    {
        if (! Role::where('name', RoleHelper::LEADER_AIEC)->exists() || ! Role::where('name', RoleHelper::PIC_AIEC)->exists()) {
            $this->call(RegistryPermissionSeeder::class);
        }

        if (! CbmStation::query()->where('status', 'Aktif')->exists()) {
            $this->call(CbmStationSeeder::class);
        }

        $aiecDivisionId = Division::firstOrCreate(['name' => 'AIEC'])->id;
        $passwordHash = Hash::make(UsersIndex::DEFAULT_PASSWORD);
        $korhubMap = $this->korhubLookup();

        foreach (self::ACCOUNTS as $nik => [$name, $station, $roleName, $positionTitle]) {
            $positionId = Position::firstOrCreate(['name' => $positionTitle])->id;
            $korhub = $korhubMap[$station] ?? CbmStation::korhubForStation($station);
            $defaultAoc = null;
            if ($station === 'CGK' && $roleName === RoleHelper::LEADER_AIEC) {
                $upperPos = strtoupper($positionTitle);
                if (str_contains($upperPos, 'T1A')) {
                    $defaultAoc = 'JT';
                } elseif (str_contains($upperPos, 'T2D')) {
                    $defaultAoc = 'ID';
                } elseif (str_contains($upperPos, 'T2E')) {
                    $defaultAoc = 'IU';
                }
            }

            $user = User::withTrashed()->where('nik', $nik)->first();
            if ($user) {
                if ($user->trashed()) {
                    $user->restore();
                }

                $updateData = [
                    'name' => $name,
                    'station' => $station,
                    'division_id' => $aiecDivisionId,
                    'position_id' => $positionId,
                    'korhub' => $korhub,
                    'supervisor_id' => null,
                    'status' => 'active',
                ];
                if ($defaultAoc !== null && empty($user->aiec_aoc)) {
                    $updateData['aiec_aoc'] = $defaultAoc;
                }
                $user->update($updateData);
            } else {
                $user = User::create([
                    'nik' => $nik,
                    'name' => $name,
                    'email' => $nik.'@bat.local',
                    'password' => $passwordHash,
                    'is_default_password' => true,
                    'status' => 'active',
                    'station' => $station,
                    'aiec_aoc' => $defaultAoc,
                    'division_id' => $aiecDivisionId,
                    'position_id' => $positionId,
                    'korhub' => $korhub,
                ]);
            }

            if (! $user->hasRole($roleName)) {
                $user->assignRole($roleName);
            }
        }

        foreach (['PIC AIEC MAIN STATION', 'PIC AIEC OUT STATION'] as $legacyPos) {
            $pos = Position::where('name', $legacyPos)->first();
            if ($pos && ! User::withTrashed()->where('position_id', $pos->id)->exists()) {
                $pos->delete();
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function korhubLookup(): array
    {
        $map = [];
        foreach (RoleHelper::KORHUB_STATIONS as $kh => $stations) {
            if ($kh === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            foreach ($stations as $sta) {
                $map[$sta] = $kh;
            }
        }

        return $map;
    }
}
