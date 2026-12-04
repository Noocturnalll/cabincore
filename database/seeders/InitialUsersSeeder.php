<?php

namespace Database\Seeders;

use App\Livewire\Users\Index as UsersIndex;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Production user accounts: the core leadership/PIC accounts plus the registered staff accounts
 * awaiting manual role assignment in User Management.
 *   php artisan db:seed --class=InitialUsersSeeder
 * Every new account starts with the default password (hashed) and is sent to the change-password form at the first
 * login (is_default_password). Safe to run again: an existing ID is left alone, so nobody's own password is reset
 * and manually assigned roles on unassigned staff accounts are never overwritten.
 */
class InitialUsersSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3: string, 4?: string}> ID => [name, role, division, position, optional email] */
    private const PEOPLE = [
        '000000' => ['Super Administrator', 'Super Admin', 'IT', 'System Administrator', 'superadmin@bat.local'],
        '83119910' => ['Haris Afeni', 'PIC Finishing', 'Finishing', 'PIC Finishing'],
        '83099398' => ['Ahmad Fathurohman', 'PIC Supporting', 'Supporting', 'PIC Supporting'],
        '145340' => ['Nasrudin', 'PIC Painting', 'Painting', 'PIC Painting'],
        '83040043' => ['Muhammad Rokib', 'PIC CBM', 'Cabin', 'PIC Cabin Maintenance'],
        '53030503' => ["Nu'man Erianda", 'Manager', 'Cabin', 'General Manager'],
        '83075251' => ['Jaka Suripto', 'PIC AIEC', 'AIEC', 'PIC Aircraft Interior Cleaning'],
        '221927' => ['Chairul Anwar', 'COD', 'Cabin', 'Cabin On Duty'],
        // the system owner: master data (airports, aircraft, categories) and Users are Super Admin only
        '212223' => ['Chairul Anwar', 'Super Admin', 'Cabin', 'System Administrator'],
    ];

    /** Ahmad Fathurohman is also the Cabin On Duty */
    private const EXTRA_ROLES = ['83099398' => ['COD']];

    /**
     * Staff accounts registered without initial roles so Super Admin can configure roles manually in /users.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}> ID => [name, division, position, station]
     */
    private const UNASSIGNED_PEOPLE = [
        '240862' => ['Kalis Nir Sambikala', 'Supporting', 'Staff', 'CGK'],
        '240863' => ['M. Farhan Fathurrahman', 'Supporting', 'Staff', 'CGK'],
        '241551' => ['Anggun Khoirunissa', 'Supporting', 'Staff', 'CGK'],
        '241560' => ['Septian Diga Hemitia Melka', 'AIEC', 'Staff', 'CGK'],
        '83086608' => ['Wahjudi Prijosedjati', 'Cabin', 'PIC Cabin Maintenance', 'SUB'],
        '83102208' => ['Nanang Murjianto', 'Cabin', 'PIC Cabin Maintenance', 'KNO'],
        '152475' => ['Muhamad Mufti Rohimin', 'Cabin', 'Supervisor', 'CGK'],
        '135040' => ['Ilham Ruchiyat', 'Cabin', 'Supervisor', 'CGK'],
        '83063945' => ['Adi Priyanto', 'Supporting', 'Supervisor', 'CGK'],
        '83075406' => ['Supriyatna', 'AIEC', 'PIC Aircraft Interior Cleaning', 'CGK'],
        '145323' => ['Aminudin', 'Cabin', 'Supervisor', 'CGK'],
    ];

    public function run(): void
    {
        // roles, permissions, master airlines, fleet types, airports/stations, and baseline employees/trainings/assets must exist first
        $this->call([
            RegistryPermissionSeeder::class,
            MasterDataSeeder::class,
            AirportSeeder::class,
            CbmStationSeeder::class,
            AircraftMasterSeeder::class,
            InitialEmployeesSeeder::class,
            InitialTrainingsSeeder::class,
            InitialAssetsSeeder::class,
        ]);

        $hash = Hash::make(UsersIndex::DEFAULT_PASSWORD);

        foreach (self::PEOPLE as $nik => $entry) {
            [$name, $role, $division, $position] = $entry;
            $email = $entry[4] ?? ($nik.'@bat.local');

            $divisionId = Division::firstOrCreate(['name' => $division])->id;
            $employee = Employee::where('nik', $nik)->first();

            $user = $this->upsertAccount(
                nik: (string) $nik,
                name: $name,
                email: $email,
                passwordHash: $hash,
                station: $employee->station ?? 'CGK',
                divisionId: $divisionId,
                positionName: $position,
            );

            $user->syncRoles(array_merge([$role], self::EXTRA_ROLES[$nik] ?? []));

            // the HR record follows the division the person leads
            if ($employee && $employee->division_id !== $divisionId) {
                $employee->update(['division_id' => $divisionId]);
            }
        }

        foreach (self::UNASSIGNED_PEOPLE as $nik => [$name, $division, $position, $fallbackStation]) {
            $divisionId = Division::firstOrCreate(['name' => $division])->id;
            $employee = Employee::where('nik', $nik)->first();

            // Intentionally do not touch roles here: Super Admin configures them manually.
            $this->upsertAccount(
                nik: (string) $nik,
                name: $name,
                email: $nik.'@bat.local',
                passwordHash: $hash,
                station: $employee->station ?? $fallbackStation,
                divisionId: $divisionId,
                positionName: $position,
            );
        }
    }

    private function upsertAccount(
        string $nik,
        string $name,
        string $email,
        string $passwordHash,
        string $station,
        int $divisionId,
        string $positionName,
    ): User {
        $existing = User::withTrashed()->where('nik', $nik)->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            if ($existing->status !== 'active') {
                $existing->update(['status' => 'active']);
            }

            return $existing;
        }

        return User::create([
            'nik' => $nik,
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
            'is_default_password' => true,
            'status' => 'active',
            'station' => $station,
            'division_id' => $divisionId,
            'position_id' => Position::firstOrCreate(['name' => $positionName])->id,
        ]);
    }
}
