<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\JobDesk\Index as JobDeskIndex;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\User;
use App\Models\WoLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DjaSortToJobDeskFlowTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $this->seedPermissions();
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');

        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    private function stationLeader(string $stationCode): User
    {
        $this->seedPermissions();
        $role = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        if (! $role->hasPermissionTo($prodPerm)) {
            $role->givePermissionTo($prodPerm);
        }

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => $stationCode,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function seedPermissions(): void
    {
        Permission::findOrCreate('menu.production', 'web');
        foreach (['CGK', 'SUB', 'DPS'] as $code) {
            CbmStation::firstOrCreate(
                ['station_code' => $code],
                ['station_name' => $code, 'status' => 'Aktif']
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function makeWoPayload(string $taskId, string $acReg, string $planSta, string $planDate, string $taskCard, string $desc): array
    {
        return [
            'kind' => 'wo',
            'tab' => 'DJA',
            'task_id' => $taskId,
            'ac_reg' => $acReg,
            'description' => $desc,
            'station' => $planSta,
            'job_type' => 'R01/WO',
            'date' => $planDate,
            'plan_date' => $planDate,
            'log' => [
                'wo_number' => $taskId,
                'aircraft_registration' => $acReg,
                'task_card' => $taskCard,
                'task_card_description' => $desc,
                'description' => $desc,
                'wo_category' => 'CBM',
                'plan_station' => $planSta,
                'plan_date' => $planDate,
                'date' => $planDate,
                'status' => 'Open',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeDmiPayload(string $dmiNo, string $acReg, string $planSta, string $planDate, string $desc): array
    {
        return [
            'kind' => 'dmi',
            'tab' => 'DJA DMI',
            'task_id' => $dmiNo,
            'ac_reg' => $acReg,
            'description' => $desc,
            'station' => $planSta,
            'job_type' => 'DMI',
            'date' => $planDate,
            'plan_date' => $planDate,
            'log' => [
                'dmi_number' => $dmiNo,
                'aircraft_registration' => $acReg,
                'description' => $desc,
                'dmi_category' => 'B',
                'plan_station' => $planSta,
                'plan_date' => $planDate,
                'date' => $planDate,
                'status' => 'Open',
            ],
        ];
    }

    public function test_dja_sortir_for_target_date_appears_in_job_desk_for_each_plan_station_including_compound_and_existing_logs(): void
    {
        $admin = $this->adminUser();
        $subLeader = $this->stationLeader('SUB');
        $cgkLeader = $this->stationLeader('CGK');

        $targetDate = '2026-12-15';
        $olderDate = '2026-12-14';

        // Existing open WO log from 2026-12-14 that gets sorted again on 2026-12-15 for SUB
        $oldDja = DailyJobAssignment::create([
            'task_id' => 'WO-RE-150',
            'date' => $olderDate,
            'last_dja_date' => $olderDate,
            'aircraft_registration' => 'PK-RE15',
            'job_type' => 'R01/WO',
            'description' => 'Seat recline check carry over',
            'station' => 'SUB',
        ]);
        WoLog::create([
            'dja_id' => $oldDja->id,
            'wo_number' => 'WO-RE-150',
            'aircraft_registration' => 'PK-RE15',
            'task_card' => '25-21-RE',
            'task_card_description' => 'Seat recline check carry over',
            'description' => 'Seat recline check carry over',
            'plan_station' => 'SUB',
            'date' => $olderDate,
            'plan_date' => $olderDate,
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        // Reviews pending sort for 2026-12-15 across CGK, SUB (re-sorted), DPS, compound CGK/SUB, and DMI at SUB
        $rCgk = DjaSyncReview::create([
            'row_key' => 'wo|wo-cgk-151',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-CGK-151',
            'aircraft_registration' => 'PK-C151',
            'description' => 'Galley latches inspection 15 Dec',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeWoPayload('WO-CGK-151', 'PK-C151', 'CGK', $targetDate, 'TC-25-GAL-15', 'Galley latches inspection 15 Dec'),
            'last_seen_at' => now(),
        ]);

        $rReSub = DjaSyncReview::create([
            'row_key' => 'wo|wo-re-150',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-RE-150',
            'aircraft_registration' => 'PK-RE15',
            'description' => 'Seat recline check carry over',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeWoPayload('WO-RE-150', 'PK-RE15', 'SUB', $targetDate, '25-21-RE', 'Seat recline check carry over'),
            'last_seen_at' => now(),
        ]);

        $rDps = DjaSyncReview::create([
            'row_key' => 'wo|wo-dps-152',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-DPS-152',
            'aircraft_registration' => 'PK-D152',
            'description' => 'Lavatory door seal replacement DPS',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeWoPayload('WO-DPS-152', 'PK-D152', 'DPS', $targetDate, 'TC-25-LAV-15', 'Lavatory door seal replacement DPS'),
            'last_seen_at' => now(),
        ]);

        $rCompound = DjaSyncReview::create([
            'row_key' => 'wo|wo-mix-153',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-MIX-153',
            'aircraft_registration' => 'PK-M153',
            'description' => 'PSU panel repair CGK SUB route',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeWoPayload('WO-MIX-153', 'PK-M153', 'CGK/SUB', $targetDate, 'TC-25-PSU-15', 'PSU panel repair CGK SUB route'),
            'last_seen_at' => now(),
        ]);

        $rDmiSub = DjaSyncReview::create([
            'row_key' => 'dmi|dmi-sub-154',
            'tab' => 'DJA DMI',
            'kind' => 'dmi',
            'task_id' => 'DMI-SUB-154',
            'aircraft_registration' => 'PK-S154',
            'description' => 'Cargo smoke barrier tape loose',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeDmiPayload('DMI-SUB-154', 'PK-S154', 'SUB', $targetDate, 'Cargo smoke barrier tape loose'),
            'last_seen_at' => now(),
        ]);

        // Unrelated 2026-12-14 pending row that should NOT be touched by 2026-12-15 date-filtered sorting
        $rOldUnrelated = DjaSyncReview::create([
            'row_key' => 'wo|wo-old-140',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-OLD-140',
            'aircraft_registration' => 'PK-OLD1',
            'description' => 'Galley latches inspection 15 Dec',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => $this->makeWoPayload('WO-OLD-140', 'PK-OLD1', 'CGK', $olderDate, 'TC-25-GAL-15', 'Galley latches inspection 15 Dec'),
            'last_seen_at' => now()->subDay(),
        ]);

        // 1. Sort WO on 2026-12-15 via Sortir Checkbox tab
        Livewire::actingAs($admin)
            ->test(DjaIndex::class)
            ->set('activeTab', 'sortir')
            ->set('sortirKind', 'wo')
            ->set('dateFilter', $targetDate)
            ->assertSee('WO-CGK-151')
            ->assertSee('WO-DPS-152')
            ->assertSee('WO-MIX-153')
            ->assertDontSee('WO-OLD-140')
            ->set('selectedSortIds', [(string) $rCgk->id, (string) $rReSub->id, (string) $rDps->id, (string) $rCompound->id])
            ->call('acceptSelectedSort');

        // Unrelated 2026-12-14 review stays untouched when dateFilter = 2026-12-15
        $this->assertNull($rOldUnrelated->fresh()->decision);
        $this->assertSame('accepted', $rCgk->fresh()->decision);
        $this->assertSame('accepted', $rReSub->fresh()->decision);
        $this->assertSame('accepted', $rDps->fresh()->decision);
        $this->assertSame('accepted', $rCompound->fresh()->decision);

        // 2. Sort DMI on 2026-12-15 via Quick Filter Modal
        Livewire::actingAs($admin)
            ->test(DjaIndex::class)
            ->set('dateFilter', $targetDate)
            ->call('openQuickFilterModal', 'dmi')
            ->set('quickFilterCheckedKeys', ['CARGO SMOKE BARRIER TAPE LOOSE'])
            ->call('applyQuickFilter');

        $this->assertNull(DjaSyncReview::find($rDmiSub->id));
        $dmiSub = DmiLog::where('dmi_number', 'DMI-SUB-154')->firstOrFail();
        $this->assertSame('SUB', $dmiSub->plan_station);
        $this->assertSame($targetDate, $dmiSub->plan_date?->format('Y-m-d'));

        // 3. Manager views Modul Job filtered to 2026-12-15 Planned -> sees CGK, SUB, DPS in station chips + all 5 sorted items
        Livewire::actingAs($admin)
            ->test(JobDeskIndex::class)
            ->set('activeTab', 'planned')
            ->set('dateFilter', $targetDate)
            ->assertViewHas('stationCounts', function (array $counts): bool {
                return ($counts['CGK'] ?? 0) >= 2
                    && ($counts['SUB'] ?? 0) >= 3
                    && ($counts['DPS'] ?? 0) >= 1;
            })
            ->assertSee('WO-CGK-151')
            ->assertSee('WO-RE-150')
            ->assertSee('WO-DPS-152')
            ->assertSee('WO-MIX-153')
            ->assertSee('DMI-SUB-154')
            ->assertDontSee('WO-OLD-140');

        // 4. CGK Station Leader sees CGK + compound CGK/SUB on 2026-12-15, and does NOT see DPS or SUB-only
        Livewire::actingAs($cgkLeader)
            ->test(JobDeskIndex::class)
            ->set('activeTab', 'planned')
            ->set('dateFilter', $targetDate)
            ->assertSee('WO-CGK-151')
            ->assertSee('WO-MIX-153')
            ->assertDontSee('WO-DPS-152')
            ->assertDontSee('DMI-SUB-154');

        // 5. SUB Station Leader sees SUB items (including carried-over WO-RE-150 & compound WO-MIX-153) as "Belum Diisi" and can mark Open + Reason
        $compoundWo = WoLog::where('wo_number', 'WO-MIX-153')->firstOrFail();
        $reSortedWo = WoLog::where('wo_number', 'WO-RE-150')->firstOrFail();

        Livewire::actingAs($subLeader)
            ->test(JobDeskIndex::class)
            ->set('activeTab', 'planned')
            ->set('dateFilter', $targetDate)
            ->assertSee('WO-RE-150')
            ->assertSee('WO-MIX-153')
            ->assertSee('DMI-SUB-154')
            ->assertSee('Belum Diisi')
            ->assertDontSee('WO-DPS-152')
            ->call('openStatusOpenModal', 'wo', $compoundWo->id)
            ->set('holdReasonCategory', 'NS')
            ->set('holdRemarks', 'Menunggu spare part trim panel')
            ->call('submitOpenReason');

        $compoundWo->refresh();
        $this->assertSame('Open', $compoundWo->status);
        $this->assertSame('NS', $compoundWo->hold_reason_category);
        $this->assertSame('Menunggu spare part trim panel', $compoundWo->hold_remarks);
        $this->assertSame('2026-12-15', $reSortedWo->plan_date?->format('Y-m-d'));
    }
}
