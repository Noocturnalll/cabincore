<?php

namespace App\Services\Users;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class EmployeeSupervisorSyncService
{
    /** @var array<string, string> */
    private const SUPERVISOR_NIK_ALIASES = [
        'M ROKIB' => '83040043',
    ];

    public function normalizeName(string $name): string
    {
        return trim((string) preg_replace(
            '/\s+/',
            ' ',
            (string) preg_replace('/[^A-Z0-9\']+/i', ' ', strtoupper($name))
        ));
    }

    /**
     * Resolve an employee row and their matching direct-supervisor User account by NIK.
     *
     * @return array{employee: ?Employee, supervisor: ?User, supervisor_name: ?string}
     */
    public function resolveForNik(string $nik, ?int $excludeUserId = null): array
    {
        $cleanNik = trim($nik);
        if ($cleanNik === '' || ! Schema::hasTable('employees')) {
            return ['employee' => null, 'supervisor' => null, 'supervisor_name' => null];
        }

        $employee = Employee::query()->where('nik', $cleanNik)->first();
        if (! $employee) {
            return ['employee' => null, 'supervisor' => null, 'supervisor_name' => null];
        }

        $rawSup = trim((string) ($employee->supervisor_name ?? ''));
        if ($rawSup === '') {
            return ['employee' => $employee, 'supervisor' => null, 'supervisor_name' => null];
        }

        $supervisor = $this->findMatchingSupervisorUser($rawSup, $excludeUserId);

        return [
            'employee' => $employee,
            'supervisor' => $supervisor,
            'supervisor_name' => $rawSup,
        ];
    }

    /**
     * Synchronize `users.supervisor_id` across all users whose NIK matches an Employee with `supervisor_name`.
     *
     * @return array{updated: int, unchanged: int, unmatched: array<int, string>}
     */
    public function syncAllUsers(bool $overwriteExisting = true): array
    {
        if (! Schema::hasTable('employees')) {
            return ['updated' => 0, 'unchanged' => 0, 'unmatched' => []];
        }

        $users = User::query()->get(['id', 'nik', 'name', 'supervisor_id', 'status']);
        if ($users->isEmpty()) {
            return ['updated' => 0, 'unchanged' => 0, 'unmatched' => []];
        }

        $byNik = [];
        $byName = [];
        foreach ($users as $u) {
            $byNik[(string) $u->nik] = $u;
            $norm = $this->normalizeName((string) $u->name);
            if ($norm !== '') {
                $byName[$norm] ??= $u;
            }
        }

        $employees = Employee::query()
            ->whereIn('nik', $users->pluck('nik'))
            ->get(['nik', 'supervisor_name'])
            ->keyBy('nik');

        $updated = 0;
        $unchanged = 0;
        $unmatched = [];

        foreach ($users as $user) {
            $employee = $employees->get($user->nik);
            $rawSup = trim((string) ($employee?->supervisor_name ?? ''));
            if ($rawSup === '') {
                $unchanged++;

                continue;
            }

            $supNorm = $this->normalizeName($rawSup);
            $aliasNik = self::SUPERVISOR_NIK_ALIASES[$supNorm] ?? null;
            $supervisor = $byName[$supNorm] ?? ($aliasNik !== null ? ($byNik[$aliasNik] ?? null) : null);

            if (! $supervisor || (int) $supervisor->id === (int) $user->id) {
                $unmatched[$rawSup] = true;
                $unchanged++;

                continue;
            }

            if (! $overwriteExisting && $user->supervisor_id !== null) {
                $unchanged++;

                continue;
            }

            if ((int) ($user->supervisor_id ?? 0) === (int) $supervisor->id) {
                $unchanged++;

                continue;
            }

            $user->update(['supervisor_id' => $supervisor->id]);
            $updated++;
        }

        $unmatchedList = array_keys($unmatched);
        sort($unmatchedList);

        return [
            'updated' => $updated,
            'unchanged' => $unchanged,
            'unmatched' => $unmatchedList,
        ];
    }

    private function findMatchingSupervisorUser(string $supervisorName, ?int $excludeUserId = null): ?User
    {
        $targetNorm = $this->normalizeName($supervisorName);
        if ($targetNorm === '') {
            return null;
        }

        $users = User::query()
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get(['id', 'nik', 'name', 'station', 'korhub', 'status']);

        foreach ($users as $u) {
            if ($this->normalizeName((string) $u->name) === $targetNorm) {
                return $u;
            }
        }

        $aliasNik = self::SUPERVISOR_NIK_ALIASES[$targetNorm] ?? null;
        if ($aliasNik !== null) {
            return $users->firstWhere('nik', $aliasNik);
        }

        return null;
    }
}
