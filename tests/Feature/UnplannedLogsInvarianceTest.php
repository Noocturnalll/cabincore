<?php

namespace Tests\Feature;

use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnplannedLogsInvarianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unplanned_wo_log_is_always_closed_upon_saving(): void
    {
        $log = WoLog::create([
            'dja_id' => null,
            'aircraft_registration' => 'PK-GFA',
            'wo_number' => 'WO-UNP-01',
            'status' => 'Open',
            'reason_open' => 'Waiting for part',
            'code_open' => 'MATERIAL',
            'hold_remarks' => 'Waiting for part',
            'hold_reason_category' => 'MATERIAL',
        ]);

        $log->refresh();

        $this->assertNull($log->dja_id);
        $this->assertSame('Closed', $log->status);
        $this->assertTrue($log->is_submitted);
        $this->assertNull($log->code_open);
        $this->assertNull($log->reason_open);
        $this->assertNull($log->hold_reason_category);
        $this->assertNull($log->hold_remarks);
    }

    public function test_unplanned_dmi_log_is_always_closed_upon_saving(): void
    {
        $log = DmiLog::create([
            'dja_id' => null,
            'aircraft_registration' => 'PK-GFB',
            'dmi_number' => 'DMI-UNP-01',
            'status' => 'Open',
            'hold_remarks' => 'Hold reason',
            'hold_reason_category' => 'TOOLS',
        ]);

        $log->refresh();

        $this->assertNull($log->dja_id);
        $this->assertSame('Closed', $log->status);
        $this->assertTrue($log->is_submitted);
        $this->assertNull($log->hold_reason_category);
        $this->assertNull($log->hold_remarks);
    }

    public function test_unplanned_nsrdi_log_is_always_closed_upon_saving(): void
    {
        $log = NsrdiLog::create([
            'dja_id' => null,
            'aircraft_registration' => 'PK-GFC',
            'nsrdi_number' => 'NSRDI-UNP-01',
            'status' => 'Open',
            'reason_open' => 'Spare unavailable',
            'code_open' => 'SPARES',
        ]);

        $log->refresh();

        $this->assertNull($log->dja_id);
        $this->assertSame('Closed', $log->status);
        $this->assertTrue($log->is_submitted);
        $this->assertNull($log->code_open);
        $this->assertNull($log->reason_open);
    }

    public function test_planned_tasks_with_dja_id_retain_open_status_and_reasons(): void
    {
        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-PLN',
            'date' => '2026-11-01',
            'task_id' => 'TASK-01',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);

        $wo = WoLog::create([
            'dja_id' => $dja->id,
            'aircraft_registration' => 'PK-PLN',
            'wo_number' => 'WO-PLN-01',
            'status' => 'Open',
            'code_open' => 'MANPOWER',
            'reason_open' => 'Shortage',
        ]);

        $wo->refresh();

        $this->assertSame($dja->id, $wo->dja_id);
        $this->assertSame('Open', $wo->status);
        $this->assertSame('MANPOWER', $wo->code_open);
        $this->assertSame('Shortage', $wo->reason_open);
    }

    public function test_log_status_actions_component_renders_only_closed_badge_for_unplanned(): void
    {
        $unplannedWo = new WoLog(['dja_id' => null, 'status' => 'Closed', 'is_submitted' => true]);
        $view = $this->blade('<x-log-status-actions :log="$log" />', ['log' => $unplannedWo]);

        $view->assertSee('Closed');
        $view->assertDontSee('Open');
        $view->assertDontSee('Ubah alasan');
        $view->assertDontSee('Isi alasan');
    }

    public function test_log_status_actions_component_renders_actions_for_planned(): void
    {
        $plannedWo = new WoLog(['id' => 99, 'dja_id' => 1, 'status' => 'Closed', 'is_submitted' => true]);
        $view = $this->blade('<x-log-status-actions :log="$log" />', ['log' => $plannedWo]);

        $view->assertSee('Open');
    }
}
