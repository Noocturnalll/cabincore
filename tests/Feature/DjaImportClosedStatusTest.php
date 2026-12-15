<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\DjaWorkbookImporter;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DjaImportClosedStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_dja_workbook_import_preserves_closed_status_for_wo_dmi_and_nsrdi(): void
    {
        foreach (['REPLACE SEAT COVER A1', 'REPLACE SEAT COVER A2', 'REPLACE SEAT COVER A3'] as $desc) {
            DjaDescriptionFilter::register('wo', $desc);
        }
        foreach (['CARPET REPAIR B1', 'CARPET REPAIR B2'] as $desc) {
            DjaDescriptionFilter::register('dmi', $desc);
        }

        $book = new Spreadsheet;

        // WO: two STATUS columns (left OPEN, right CLOSED), CLOSE DATE only, and a genuinely open row
        $wo = $book->getActiveSheet();
        $wo->setTitle('DJA');
        $wo->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS', 'CLOSE DATE', 'STATUS'],
            ['2026-12-15', 'WG 10', 'PK-AAA', 'WO-CL-1', 'CBM', 'REPLACE SEAT COVER A1', 'CGK', '2026-12-15', 'OPEN', '', 'CLOSED'],
            ['2026-12-15', 'WG 10', 'PK-AAB', 'WO-CL-2', 'CBM', 'REPLACE SEAT COVER A2', 'CGK', '2026-12-15', '', '2026-12-15', ''],
            ['2026-12-15', 'WG 10', 'PK-AAC', 'WO-OP-3', 'CBM', 'REPLACE SEAT COVER A3', 'CGK', '2026-12-15', 'OPEN', '', ''],
        ], null, 'A1');

        // DMI: STATUS DMI open but STATUS WO closed, and CLOSE DATE only
        $dmi = $book->createSheet();
        $dmi->setTitle('DJA DMI');
        $dmi->fromArray([
            ['INPUT DATE', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS DMI', 'STATUS WO', 'CLOSE DATE'],
            ['2026-12-15', 'WG 10', 'PK-BBA', 'DMI-CL-1', 'B', 'CARPET REPAIR B1', 'SUB', '2026-12-15', 'OPEN', 'CLOSED', ''],
            ['2026-12-15', 'WG 10', 'PK-BBB', 'DMI-CL-2', 'B', 'CARPET REPAIR B2', 'SUB', '2026-12-15', 'OPEN', '', '2026-12-15'],
        ], null, 'A1');

        // NSRDI: "CLSD" wording and duplicate STATUS columns (OPEN left, CLOSED right)
        $nsrdi = $book->createSheet();
        $nsrdi->setTitle('DJA NSRD');
        $nsrdi->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'PLAN STA', 'PLAN DATE', 'STATUS', 'STATUS'],
            ['2026-12-15', 'WG 10', 'PK-CCA', 'NSRDI-CL-1', 'CABIN PANEL SCRATCH C1', 'CBM', 'DPS', '2026-12-15', 'CLSD', ''],
            ['2026-12-15', 'WG 10', 'PK-CCB', 'NSRDI-CL-2', 'CABIN PANEL SCRATCH C2', 'CBM', 'DPS', '2026-12-15', 'OPEN', 'CLOSED'],
        ], null, 'A1');

        $tmp = tempnam(sys_get_temp_dir(), 'dja_closed_').'.xlsx';
        (new Xlsx($book))->save($tmp);

        try {
            app(DjaWorkbookImporter::class)->import($tmp, 'R01 DJA 15 DESEMBER 2026.xlsx', 'xlsx');
        } finally {
            @unlink($tmp);
        }

        foreach (['WO-CL-1', 'WO-CL-2'] as $no) {
            $log = WoLog::where('wo_number', $no)->first();
            $this->assertNotNull($log, "{$no} missing");
            $this->assertSame('Closed', $log->status, "{$no} must be Closed");
            $this->assertNotNull($log->close_date, "{$no} must have close_date");
            $this->assertNull($log->code_open);
        }
        $this->assertSame('Open', WoLog::where('wo_number', 'WO-OP-3')->value('status'));

        foreach (['DMI-CL-1', 'DMI-CL-2'] as $no) {
            $log = DmiLog::where('dmi_number', $no)->first();
            $this->assertNotNull($log, "{$no} missing");
            $this->assertSame('Closed', $log->status, "{$no} must be Closed");
            $this->assertNotNull($log->close_date, "{$no} must have close_date");
        }

        foreach (['NSRDI-CL-1', 'NSRDI-CL-2'] as $no) {
            $log = NsrdiLog::where('nsrdi_number', $no)->first();
            $this->assertNotNull($log, "{$no} missing");
            $this->assertSame('Closed', $log->status, "{$no} must be Closed");
            $this->assertNotNull($log->close_date, "{$no} must have close_date");
        }
    }

    public function test_promote_from_review_if_closed_saves_log_as_closed_not_open(): void
    {
        DjaSyncReview::create([
            'row_key' => 'DJA NSRD|NSAJ-999|PK-ZZZ|SCROOP MISSING',
            'tab' => 'DJA NSRD',
            'kind' => 'nsrdi',
            'task_id' => 'NSAJ-999',
            'aircraft_registration' => 'PK-ZZZ',
            'description' => 'SCROOP MISSING',
            'bucket' => 'review',
            'rule' => 'test.review',
            'reason' => 'parked',
            'payload' => [
                'kind' => 'nsrdi',
                'tab' => 'DJA NSRD',
                'task_id' => 'NSAJ-999',
                'ac_reg' => 'PK-ZZZ',
                'description' => 'SCROOP MISSING',
                'station' => 'CGK',
                'job_type' => 'AOC/NSRDI',
                'date' => '2026-12-14',
                'log' => ['status' => 'Open', 'category' => 'CBM', 'plan_station' => 'CGK', 'code_open' => 'NS', 'reason_open' => 'tunggu part'],
            ],
            'last_seen_at' => now(),
        ]);

        $dja = app(DjaPersister::class)->promoteFromReviewIfClosed('nsrdi', 'NSAJ-999', 'Closed');

        $this->assertInstanceOf(DailyJobAssignment::class, $dja);
        $log = NsrdiLog::where('nsrdi_number', 'NSAJ-999')->firstOrFail();
        $this->assertSame('Closed', $log->status);
        $this->assertNotNull($log->close_date);
        $this->assertNull($log->code_open);
        $this->assertNull($log->reason_open);
    }

    public function test_compact_tables_render_closed_without_pending_reason(): void
    {
        $admin = $this->admin();
        $day = DjaPersister::activeDate();

        $dja = DailyJobAssignment::create([
            'task_id' => 'WO-TBL-1', 'date' => $day, 'aircraft_registration' => 'PK-TBL',
            'job_type' => 'R01/WO', 'description' => 'TABLE CHECK', 'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $dja->id, 'wo_number' => 'WO-TBL-1', 'aircraft_registration' => 'PK-TBL',
            'description' => 'TABLE CHECK', 'plan_station' => 'CGK', 'date' => $day, 'plan_date' => $day,
            'close_date' => $day, 'status' => 'Closed', 'is_submitted' => false,
        ]);

        $dja2 = DailyJobAssignment::create([
            'task_id' => 'DMI-TBL-1', 'date' => $day, 'aircraft_registration' => 'PK-TBD',
            'job_type' => 'DMI', 'description' => 'TABLE DMI', 'station' => 'CGK',
        ]);
        DmiLog::create([
            'dja_id' => $dja2->id, 'dmi_number' => 'DMI-TBL-1', 'aircraft_registration' => 'PK-TBD',
            'description' => 'TABLE DMI', 'plan_station' => 'CGK', 'date' => $day, 'plan_date' => $day,
            'close_date' => $day, 'status' => 'Closed', 'is_submitted' => false,
        ]);

        $dja3 = DailyJobAssignment::create([
            'task_id' => 'NSRDI-TBL-1', 'date' => $day, 'aircraft_registration' => 'PK-TBN',
            'job_type' => 'AOC/NSRDI', 'description' => 'TABLE NSRDI', 'station' => 'CGK',
        ]);
        NsrdiLog::create([
            'dja_id' => $dja3->id, 'nsrdi_number' => 'NSRDI-TBL-1', 'aircraft_registration' => 'PK-TBN',
            'description' => 'TABLE NSRDI', 'category' => 'CBM', 'plan_station' => 'CGK', 'plan_date' => $day,
            'report_date' => $day, 'close_date' => $day, 'status' => 'Closed', 'is_submitted' => false,
            'import_source' => 'dja',
        ]);

        foreach (['modules.wo' => 'WO-TBL-1', 'modules.dmi' => 'DMI-TBL-1', 'modules.nsrdi' => 'NSRDI-TBL-1'] as $route => $doc) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('mod-table-compact', false)
                ->assertSee($doc)
                ->assertSee('Closed')
                ->assertDontSee('Pending Reason');
        }
    }
}
