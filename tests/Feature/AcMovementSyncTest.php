<?php

namespace Tests\Feature;

use App\Livewire\Modules\AcMovement\Index;
use App\Models\AcRon;
use App\Models\AcStandby;
use App\Models\SyncSetting;
use App\Models\TerminalMovement;
use App\Models\User;
use App\Services\GoogleSheetsReader;
use Google\Service\Sheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class AcMovementSyncTest extends TestCase
{
    use RefreshDatabase;

    private const SheetId = '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789';

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $tabs
     */
    private function fakeSheet(array $tabs): void
    {
        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('tabTitles')->andReturn(array_keys($tabs));
        $reader->shouldReceive('values')->andReturnUsing(fn (string $id, string $tab) => $tabs[$tab] ?? []);

        $this->app->instance(GoogleSheetsReader::class, $reader);
    }

    public function test_command_syncs_all_tabs_from_saved_sheet_with_title_rows_and_merged_dates(): void
    {
        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, self::SheetId);

        $this->fakeSheet([
            'Terminal 1' => [
                ['AIRCRAFT MOVEMENT TERMINAL 1'],
                [],
                ['DATE', 'NO', 'REGISTRASI', 'FLIGHT NO (IN)', 'STA', 'ETA', 'PLAN PS', 'FLIGHT NO (OUT)', 'STD', 'ATD'],
                ['03/10/2026', '1', 'PK-GQA', 'QG100', '07:00', '07:05', 'P1', 'QG101', '08:00', '08:10'],
                ['', '2', 'PK-GQB', 'QG200', '09:00', '', 'P2', 'QG201', '10:00', ''],
                ['', '', '', '', '', '', '', '', '', ''],
            ],
            'TERMINAL 2' => [
                ['DATE', 'NO', 'REGISTRASI', 'FLIGHT NO (IN)', 'STA'],
                ['03/10/2026', '1', 'PK-GFA', 'GA150', '11:00'],
            ],
            'AC RON' => [
                ['TGL', 'NO', 'REG FLT', 'EX FLT', 'STA/ATA', 'STAND', 'FLT NO', 'ROUTE', 'STD', 'REMARKS', 'NOTE'],
                ['03 Oct 2026', '1', 'PK-GQC', 'QG300', '21:00', 'S5', 'QG301', 'BTH-CGK', '06:00', 'RON', ''],
            ],
            'AC STBY' => [
                ['NO', 'REG FLT', 'PARKING', 'PLAN RTS', 'REMARKS'],
                ['CITILINK'],
                ['1', 'PK-GQD', 'P7', '12:00', 'AOG'],
            ],
        ]);

        $this->artisan('sync:ac-movement')->assertSuccessful();

        $this->assertSame(2, TerminalMovement::where('terminal_name', 'TERMINAL 1')->count());
        $this->assertSame(1, TerminalMovement::where('terminal_name', 'TERMINAL 2')->count());

        $second = TerminalMovement::where('registration', 'PK-GQB')->first();
        $this->assertSame('2026-10-03', substr((string) $second->flight_date, 0, 10));
        $this->assertSame(2, (int) $second->no_seq);

        $ron = AcRon::first();
        $this->assertSame('PK-GQC', $ron->reg_flt);
        $this->assertSame('2026-10-03', substr((string) $ron->ron_date, 0, 10));

        $standby = AcStandby::first();
        $this->assertSame('CITILINK', $standby->airline_category);
        $this->assertSame('P7', $standby->parking);

        $setting = SyncSetting::for(SyncSetting::AcMovement);
        $this->assertSame('success', $setting->last_status);
        $this->assertNotNull($setting->last_synced_at);
    }

    public function test_failed_spreadsheet_access_keeps_existing_data(): void
    {
        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, self::SheetId);
        AcRon::create(['reg_flt' => 'PK-OLD']);

        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('tabTitles')->andThrow(new \RuntimeException('The caller does not have permission'));
        $this->app->instance(GoogleSheetsReader::class, $reader);

        $this->artisan('sync:ac-movement')->assertFailed();

        $this->assertSame(1, AcRon::count());
        $this->assertSame('failed', SyncSetting::for(SyncSetting::AcMovement)->last_status);
    }

    public function test_command_without_saved_sheet_does_nothing(): void
    {
        $this->artisan('sync:ac-movement')->assertSuccessful();

        $this->assertSame(0, TerminalMovement::count());
    }

    public function test_livewire_saves_new_sheet_id_and_prefills_it_next_time(): void
    {
        $this->fakeSheet(['AC RON' => [['TGL', 'NO', 'REG FLT'], ['03/10/2026', '1', 'PK-GQE']]]);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('sheetUrl', 'https://docs.google.com/spreadsheets/d/'.self::SheetId.'/edit#gid=0')
            ->call('syncNow');

        $this->assertSame(self::SheetId, SyncSetting::spreadsheetIdFor(SyncSetting::AcMovement));
        $this->assertSame(1, AcRon::count());

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSet('sheetUrl', 'https://docs.google.com/spreadsheets/d/'.self::SheetId.'/edit');

        $newId = '1ZyXwVuTsRqPoNmLkJiHgFeDcBa9876543210';
        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('sheetUrl', $newId)
            ->call('syncNow');

        $this->assertSame($newId, SyncSetting::spreadsheetIdFor(SyncSetting::AcMovement));
    }

    public function test_parse_date_handles_day_first_single_digit_and_indonesian_months(): void
    {
        $this->assertSame('2026-10-03', GoogleSheetsReader::parseDate('3/10/2026'));
        $this->assertSame('2026-10-01', GoogleSheetsReader::parseDate('01 OKT 2026'));
        $this->assertSame('2026-09-05', GoogleSheetsReader::parseDate('Senin, 5-Sept-26'));
    }

    public function test_multi_date_movement_is_grouped_by_date_without_no_seq_interleaving(): void
    {
        SyncSetting::saveSpreadsheetId(SyncSetting::AcMovement, self::SheetId);

        $this->fakeSheet([
            'TERMINAL 1' => [
                ['DATE', 'NO', 'REGISTRASI', 'FLIGHT NO (IN)', 'STA', 'ETA', 'PLAN PS', 'FLIGHT NO (OUT)', 'STD', 'ATD'],
                ['01/10/2026', '1', 'PK-LHY', 'JT690', '07:00', '', 'P1', 'JT691', '08:00', ''],
                ['', '2', 'PK-LHI', 'JT798', '09:00', '', 'P2', 'JT799', '10:00', ''],
                ['DATE', 'NO', 'REGISTRASI', 'FLIGHT NO (IN)', 'STA', 'ETA', 'PLAN PS', 'FLIGHT NO (OUT)', 'STD', 'ATD'],
                ['02/10/2026', '1', 'PK-LOP', 'JT020', '07:30', '', 'P3', 'JT021', '08:30', ''],
                ['', '2', 'PK-LOQ', 'JT890', '11:00', '', 'P4', 'JT891', '12:00', ''],
            ],
            'AC STBY' => [
                ['NO', 'REG FLT', 'PARKING', 'PLAN RTS', 'REMARKS'],
                ['LION AIR'],
                ['2', 'PK-LGG', 'R1', '12:00', 'C-Check'],
                ['BATIK AIR'],
                ['1', 'PK-LDW', 'R2', '14:00', 'AOG'],
            ],
        ]);

        $this->artisan('sync:ac-movement')->assertSuccessful();

        // Repeated mid-sheet header row must be skipped
        $this->assertSame(4, TerminalMovement::where('terminal_name', 'TERMINAL 1')->count());

        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $component = Livewire::actingAs($user)->test(Index::class);

        // Default date_desc keeps 02 Oct rows (PK-LOP, PK-LOQ) together before 01 Oct rows (PK-LHY, PK-LHI)
        $regsDesc = $component->viewData('terminal1')->pluck('registration')->all();
        $this->assertSame(['PK-LOP', 'PK-LOQ', 'PK-LHY', 'PK-LHI'], $regsDesc);

        // Date filter isolates a single date cleanly
        $regsFiltered = $component->set('dateFilter', '2026-10-01')->viewData('terminal1')->pluck('registration')->all();
        $this->assertSame(['PK-LHY', 'PK-LHI'], $regsFiltered);

        // Sheet mode restores exact synced row order from the Google Sheet
        $regsSheet = $component->set('dateFilter', '')->set('sortMode', 'sheet')->viewData('terminal1')->pluck('registration')->all();
        $this->assertSame(['PK-LHY', 'PK-LHI', 'PK-LOP', 'PK-LOQ'], $regsSheet);

        // AC STBY preserves exact synced sheet order instead of sorting by no_seq
        $standbyRegs = $component->set('activeTab', 'standby')->viewData('acStandby')->pluck('reg_flt')->all();
        $this->assertSame(['PK-LGG', 'PK-LDW'], $standbyRegs);
    }
}
