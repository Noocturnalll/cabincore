<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscAircraftSummary;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Acsc\AcscScoreCalculator;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcscDefectStatusScoreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, array{area: string, item: string, func: int, appearance: int}>
     */
    private function perfectItems(): array
    {
        return collect(config('acsc.checklist'))
            ->map(fn (array $area) => ['area' => $area['name'], 'item' => 'ITEM', 'func' => 5, 'appearance' => 5])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $defects
     */
    private function saveInspection(array $defects, string $reg = 'PK-LQP'): AcscInspection
    {
        return app(AcscInspectionService::class)->saveInspection([
            'acReg' => $reg,
            'date' => '2026-10-15',
            'items' => $this->perfectItems(),
            'defects' => $defects,
        ]);
    }

    private function cabinDefect(string $noDoc, array $overrides = []): array
    {
        return ['area' => 'CABIN', 'docType' => 'NSRDI', 'noDoc' => $noDoc, 'description' => 'SEAT TORN', 'photos' => [], ...$overrides];
    }

    private function openNsrdi(string $number): NsrdiLog
    {
        // NsrdiLog force-closes any row without a DJA on save, so an open row skips that hook.
        return NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => $number,
            'aircraft_registration' => 'PK-LQP',
            'status' => 'Open',
        ]));
    }

    public function test_calculator_penalizes_open_defects_only(): void
    {
        $calculator = app(AcscScoreCalculator::class);
        $items = $this->perfectItems();

        $clean = $calculator->computeScore($items, []);
        $open = $calculator->computeScore($items, [['area' => 'CABIN', 'status' => 'Open']]);
        $closed = $calculator->computeScore($items, [['area' => 'CABIN', 'status' => 'Closed']]);
        $unset = $calculator->computeScore($items, [['area' => 'CABIN']]);

        $this->assertSame(100.0, $clean['finalScore']);
        $this->assertLessThan($clean['finalScore'], $open['finalScore']);
        $this->assertSame(98.0, $open['areaScores']['CABIN']);
        $this->assertSame($clean['finalScore'], $closed['finalScore']);
        $this->assertSame($open['finalScore'], $unset['finalScore']);
    }

    public function test_score_rises_when_finding_closes_and_falls_when_it_reopens(): void
    {
        $log = $this->openNsrdi('NLA075509');
        $inspection = $this->saveInspection([$this->cabinDefect('NLA075509')]);
        $service = app(AcscInspectionService::class);

        $openScore = (float) $inspection->score_total;
        $this->assertLessThan(100.0, $openScore);
        $this->assertSame(1, AcscAircraftSummary::where('ac_reg', 'PK-LQP')->value('last_open_defect_count'));

        NsrdiLog::withoutEvents(fn () => $log->forceFill(['status' => 'Closed'])->save());
        $this->assertSame(['defects' => 1, 'inspections' => 1], $service->syncDefectStatuses());

        $inspection->refresh();
        $this->assertSame(100.0, (float) $inspection->score_total);
        $this->assertSame('A', $inspection->grade);
        $this->assertSame(100.0, (float) $inspection->area_scores['CABIN']);
        $summary = AcscAircraftSummary::where('ac_reg', 'PK-LQP')->first();
        $this->assertSame(100.0, (float) $summary->last_score);
        $this->assertSame(0, $summary->last_open_defect_count);
        $this->assertSame(1, $summary->last_defect_count);

        NsrdiLog::withoutEvents(fn () => $log->forceFill(['status' => 'Open'])->save());
        $service->syncDefectStatuses();

        $this->assertSame($openScore, (float) $inspection->refresh()->score_total);
        $this->assertSame(1, AcscAircraftSummary::where('ac_reg', 'PK-LQP')->value('last_open_defect_count'));
    }

    public function test_each_open_finding_lowers_the_registration_score_further(): void
    {
        $oneOpen = $this->saveInspection([$this->cabinDefect('SRV 1')], 'PK-AAA');
        $twoOpen = $this->saveInspection([$this->cabinDefect('SRV 1'), $this->cabinDefect('SRV 2')], 'PK-BBB');
        $oneOfTwoClosed = $this->saveInspection([$this->cabinDefect('SRV 1'), $this->cabinDefect('SRV 2', ['status' => 'Closed'])], 'PK-CCC');

        $this->assertLessThan((float) $oneOpen->score_total, (float) $twoOpen->score_total);
        $this->assertSame((float) $oneOpen->score_total, (float) $oneOfTwoClosed->score_total);
    }

    public function test_status_is_found_in_every_cbm_source_regardless_of_number_format(): void
    {
        NsrdiLog::forceCreate(['nsrdi_number' => 'NBA047649', 'aircraft_registration' => 'PK-LQP']);
        NsrdiOverdue::create(['nsrdi_number' => 'NID006055', 'status' => 'Closed']);
        NsrdiOverdue::create(['nsrdi_number' => 'NID006056', 'mddr' => 'MD-777', 'status' => 'Closed']);
        CmlLog::forceCreate(['no_doc' => 'C028776', 'aircraft_registration' => 'PK-LQP', 'status' => 'Closed']);

        $lookup = app(AcscDefectStatusResolver::class)->lookup();

        foreach (['NBA47649', 'nba-047649', 'NID006055', 'MD777', 'C 028776'] as $docNo) {
            $this->assertSame('Closed', $lookup[AcscDefectStatusResolver::canonicalDocNo($docNo)] ?? null, $docNo);
        }
    }

    public function test_a_document_closed_in_any_source_counts_as_closed(): void
    {
        $this->openNsrdi('NLA075509');
        NsrdiOverdue::create(['nsrdi_number' => 'NLA075509', 'status' => 'Closed']);

        $inspection = $this->saveInspection([$this->cabinDefect('NLA075509')]);

        $this->assertSame('Closed', $inspection->defects()->value('status'));
        $this->assertSame(100.0, (float) $inspection->score_total);
    }

    public function test_cbm_status_overrides_the_status_set_on_the_form(): void
    {
        $this->openNsrdi('NLA075509');

        $inspection = $this->saveInspection([$this->cabinDefect('NLA075509', ['status' => 'Closed'])]);

        $this->assertSame('Open', $inspection->defects()->value('status'));
        $this->assertLessThan(100.0, (float) $inspection->score_total);
    }

    public function test_finding_unknown_to_cbm_keeps_its_manual_status_through_sync(): void
    {
        $inspection = $this->saveInspection([
            $this->cabinDefect('SRV 10724', ['docType' => 'Additional', 'status' => 'Closed']),
            $this->cabinDefect('', ['docType' => 'Additional']),
        ]);

        $this->assertSame(['defects' => 0, 'inspections' => 0], app(AcscInspectionService::class)->syncDefectStatuses());

        $this->assertSame(['Closed', 'Open'], $inspection->defects()->orderBy('id')->pluck('status')->all());
        $this->assertSame(98.0, (float) $inspection->refresh()->area_scores['CABIN']);
    }

    public function test_sync_keeps_stored_score_when_inspection_has_no_items(): void
    {
        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'date' => '2026-10-15',
            'score_total' => 77.5,
            'grade' => 'C',
            'area_scores' => ['CABIN' => 77.5],
        ]);
        $inspection->defects()->create(['area' => 'CABIN', 'doc_type' => 'NSRDI', 'no_doc' => 'NLA075509']);
        NsrdiLog::forceCreate(['nsrdi_number' => 'NLA075509', 'aircraft_registration' => 'PK-LQP']);

        app(AcscInspectionService::class)->syncDefectStatuses();

        $this->assertSame('Closed', $inspection->defects()->value('status'));
        $this->assertSame(77.5, (float) $inspection->refresh()->score_total);
    }

    public function test_opening_detail_modal_shows_refreshed_status_and_score(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => Division::firstOrCreate(['name' => 'Cabin'])->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        $inspection = $this->saveInspection([$this->cabinDefect('NLA075509')]);
        $this->assertLessThan(100.0, (float) $inspection->score_total);
        NsrdiLog::forceCreate(['nsrdi_number' => 'NLA075509', 'aircraft_registration' => 'PK-LQP']);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openDetail', $inspection->id)
            ->assertSee('CLOSED');

        $this->assertSame(100.0, (float) $inspection->refresh()->score_total);
        $this->assertSame(AcscDefect::STATUS_CLOSED, $inspection->defects()->value('status'));
    }
}
