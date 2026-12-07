<?php

use App\Livewire\Users\Index as UsersIndex;
use App\Models\Division;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $divisionId = Division::firstOrCreate(['name' => 'Cabin'])->id;
        $positionId = Position::firstOrCreate(['name' => 'Staff'])->id;
        $supervisorId = User::where('nik', '53020311')->value('id');

        $existing = User::withTrashed()->where('nik', '241924')->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $updates = [];
            if ($existing->status !== 'active') {
                $updates['status'] = 'active';
            }
            if ($existing->supervisor_id === null && $supervisorId !== null) {
                $updates['supervisor_id'] = $supervisorId;
            }
            if ($updates !== []) {
                $existing->update($updates);
            }

            return;
        }

        User::create([
            'nik' => '241924',
            'name' => 'Jihan Dwi Tamira',
            'email' => '241924@bat.local',
            'password' => Hash::make(UsersIndex::DEFAULT_PASSWORD),
            'is_default_password' => true,
            'status' => 'active',
            'station' => 'CGK',
            'division_id' => $divisionId,
            'position_id' => $positionId,
            'supervisor_id' => $supervisorId,
        ]);
    }

    public function down(): void
    {
        // Account preserved on rollback.
    }
};
