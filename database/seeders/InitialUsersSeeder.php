<?php

namespace Database\Seeders;

use App\Livewire\Users\Index as UsersIndex;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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
    /** @var array<string, array{0: string, 1: string, 2: ?string, 3: string, 4?: string}> ID => [name, role, division, position, optional email] */
    private const PEOPLE = [
        '000000' => ['Super Administrator', 'Super Admin', null, 'System Administrator', 'superadmin@bat.local'],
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
        '142262' => ['Joko Suprayitno', 'Supporting', 'Staff', 'CGK'],
        '83102209' => ['Andi Werdana', 'Supporting', 'Staff', 'CGK'],
        '83130108' => ['Dian Adiyanti', 'Supporting', 'Staff', 'CGK'],
        '83102747' => ['Dwi Lestari', 'Supporting', 'Staff', 'CGK'],
        '53020311' => ['Bambang Yuliardi', 'Cabin', 'PIC Cabin Maintenance', 'CGK'],
        '241925' => ['Muhammad Arfi Abdillah', 'Cabin', 'Staff', 'CGK'],
        '240740' => ['Khusnul Padila', 'Cabin', 'Staff', 'CGK'],
        '240879' => ['Dina Rachmawati', 'Cabin', 'Staff', 'CGK'],
        '241924' => ['Jihan Dwi Tamira', 'Cabin', 'Staff', 'CGK'],
        '53041523' => ['Dody Wirman', 'Cabin', 'Staff', 'CGK'],
        '241923' => ['Deni Andreanus', 'Cabin', 'Staff', 'CGK'],
        '241926' => ['RM Iqbal', 'Cabin', 'Staff', 'CGK'],
        '83075849' => ['Fajar Harahap', 'Cabin', 'Staff', 'CGK'],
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

            $divisionId = $division !== null && trim($division) !== ''
                ? Division::firstOrCreate(['name' => $division])->id
                : null;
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
            if ($employee && $divisionId !== null && $employee->division_id !== $divisionId) {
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
                station: $employee?->station ?: $fallbackStation,
                divisionId: $employee?->division_id ?: $divisionId,
                positionName: $position,
            );
        }

        $this->linkSupervisorsFromEmployees();
        $this->removeLegacyItDivision();
    }

    private function removeLegacyItDivision(): void
    {
        $itDivision = Division::where('name', 'IT')->first();
        if (! $itDivision) {
            return;
        }

        User::withTrashed()
            ->where('division_id', $itDivision->id)
            ->update(['division_id' => null]);

        $referencedByEmployees = Schema::hasTable('employees')
            && Schema::hasColumn('employees', 'division_id')
            && DB::table('employees')->where('division_id', $itDivision->id)->exists();

        $referencedByAssets = Schema::hasTable('assets')
            && Schema::hasColumn('assets', 'division_id')
            && DB::table('assets')->where('division_id', $itDivision->id)->exists();

        if (! $referencedByEmployees && ! $referencedByAssets && ! User::withTrashed()->where('division_id', $itDivision->id)->exists()) {
            $itDivision->delete();
        }
    }

    private function linkSupervisorsFromEmployees(): void
    {
        $unassignedNiks = array_keys(self::UNASSIGNED_PEOPLE);
        $accounts = User::query()
            ->whereIn('nik', $unassignedNiks)
            ->whereNull('supervisor_id')
            ->get();

        if ($accounts->isEmpty()) {
            return;
        }

        $employees = Employee::query()
            ->whereIn('nik', $accounts->pluck('nik'))
            ->get(['nik', 'supervisor_name'])
            ->keyBy('nik');

        $byNik = [];
        $byName = [];
        foreach (User::query()->get(['id', 'nik', 'name']) as $user) {
            $byNik[(string) $user->nik] = (int) $user->id;
            $normName = $this->normalizePersonName((string) $user->name);
            if ($normName !== '') {
                $byName[$normName] ??= (int) $user->id;
            }
        }

        $aliases = [
            'M ROKIB' => $byNik['83040043'] ?? null,
        ];

        foreach ($accounts as $account) {
            $supRaw = (string) ($employees->get($account->nik)?->supervisor_name ?? '');
            $supNorm = $this->normalizePersonName($supRaw);
            if ($supNorm === '') {
                continue;
            }

            $supervisorId = $byName[$supNorm] ?? $aliases[$supNorm] ?? null;
            if ($supervisorId !== null && $supervisorId !== (int) $account->id) {
                $account->update(['supervisor_id' => $supervisorId]);
            }
        }
    }

    private function normalizePersonName(string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Z0-9\']+/i', ' ', strtoupper($name))));
    }

    private function upsertAccount(
        string $nik,
        string $name,
        string $email,
        string $passwordHash,
        string $station,
        ?int $divisionId,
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
