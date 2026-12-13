<?php

namespace Tests\Unit;

use App\Services\Dja\DjaClassifier;
use Tests\TestCase;

class DjaClassifierTest extends TestCase
{
    public function test_config_contains_no_automatic_keyword_filter_lists(): void
    {
        $config = config('dja');

        $this->assertArrayNotHasKey('wo', $config);
        $this->assertArrayNotHasKey('dmi', $config);
        $this->assertArrayNotHasKey('hard_exclude', $config);
        $this->assertArrayNotHasKey('exclude', $config);
        $this->assertArrayNotHasKey('review', $config);
        $this->assertArrayNotHasKey('work_group_exclude', $config);
        $this->assertArrayNotHasKey('cockpit_emergency_include', $config);
        $this->assertArrayNotHasKey('ata_reject', $config);
        $this->assertArrayNotHasKey('ata_accept', $config);
    }

    public function test_wo_and_dmi_rows_require_quick_filter_or_review_instead_of_keyword_filtering(): void
    {
        $classifier = new DjaClassifier(config('dja'));

        foreach ([
            ['wo', '72-00', 'REPLACE ENGINE COWLING', 'ENGINE'],
            ['wo', '25-21', 'REPLACE SEAT COVER', 'CABIN'],
            ['wo', null, 'INSPECT CARGO COMPARTMENT', 'AVIONICS'],
            ['dmi', '32-10', 'MAIN LANDING GEAR INSPECTION', 'MECHANIC'],
            ['dmi', null, 'NO SMOKING SIGN NOT ILL', null],
            ['dmi', null, '', null],
        ] as [$kind, $ata, $description, $workGroup]) {
            $verdict = $classifier->classify($kind, $ata, null, $description, $workGroup);

            $this->assertSame(DjaClassifier::REVIEW, $verdict['action']);
            $this->assertSame('dja.unfiltered', $verdict['rule']);
        }
    }

    public function test_nsrdi_is_decided_by_explicit_category_only(): void
    {
        $classifier = new DjaClassifier(config('dja'));

        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('nsrdi', null, 'CBM', 'FWD CARGO NET BAD CONDITION')['action']);
        $this->assertSame(DjaClassifier::ACCEPT, $classifier->classify('nsrdi', null, ' painting ', 'ENGINE COWLING PEEL OFF')['action']);
        $this->assertSame(DjaClassifier::REJECT, $classifier->classify('nsrdi', null, 'AVIONICS', 'SEAT BELT')['action']);
        $this->assertSame(DjaClassifier::REVIEW, $classifier->classify('nsrdi', null, '', 'SEAT BELT')['action']);
    }

    public function test_ata_extraction_from_task_card_still_works(): void
    {
        $this->assertSame('25', DjaClassifier::ataFromTaskCard('B789-25-430-00-01-IDN'));
        $this->assertSame('33', DjaClassifier::ataFromTaskCard('335121-RAI-10000-1-IDN'));
        $this->assertNull(DjaClassifier::ataFromTaskCard('999999-LCC-00000-3-WA-C-IDN'));
    }
}
