<?php

namespace Tests\Unit;

use App\Support\DocTypeNormalizer;
use PHPUnit\Framework\TestCase;

class DocTypeNormalizerTest extends TestCase
{
    public function test_normalizes_all_wo_punctuation_zero_and_typo_variants_to_wo(): void
    {
        $variants = [
            'WO', 'wo', 'Wo', 'wO',
            'W/o', 'W/O', 'w/o',
            'w.o', 'W.O', 'W.O.', 'w.o.',
            'W-O', 'W_O', 'W\\O', 'W O', 'W:O',
            'W/0', 'W.0', 'W-0', 'W0', 'W 0',
            'WLO', 'WOO', 'WWO',
            'WORK ORDER', 'Work-Order', 'work order', 'work oder',
        ];

        foreach ($variants as $variant) {
            $this->assertSame('WO', DocTypeNormalizer::normalize($variant), "Failed normalizing variant: {$variant}");
        }
    }

    public function test_extracts_embedded_wo_numbers_and_clean_numeric_strings(): void
    {
        $this->assertSame(['WO', '2325770'], DocTypeNormalizer::normalizePair('w.o 2325770', null, 'DCI'));
        $this->assertSame(['WO', '2325770'], DocTypeNormalizer::normalizePair('W/O 2325770', 'RON', 'DCI'));
        $this->assertSame(['WO', '2325770'], DocTypeNormalizer::normalizePair('w.o.2325770', null, 'DCE'));
        $this->assertSame(['WO', '2325770'], DocTypeNormalizer::normalizePair('WO2325770', null, 'DCE'));
        $this->assertSame(['WO', '2321161'], DocTypeNormalizer::normalizePair('WLO 2321161', null, 'DCI'));
        $this->assertSame(['WO', '2311490'], DocTypeNormalizer::normalizePair('N/A', 'WO/2311490', 'DCE'));
        $this->assertSame(['WO', '2311490'], DocTypeNormalizer::normalizePair(null, 'w.o 2311490', 'DCI'));
        $this->assertSame(['WO', '2265380'], DocTypeNormalizer::normalizePair('2265380.0', 'RON', 'DCE'));
        $this->assertSame(['WO', '2327343'], DocTypeNormalizer::normalizePair('w.o.', 2327343.0, 'DCI'));
    }

    public function test_does_not_misclassify_unrelated_doc_types_as_wo(): void
    {
        $nonWo = ['CML', 'DMI', 'NSRDI', 'AIEC', 'CEKLIST', 'DAILY CHECK', 'W/A', 'WA', 'NO', 'PO', 'DO'];

        foreach ($nonWo as $value) {
            $this->assertNotSame('WO', DocTypeNormalizer::normalize($value), "Incorrectly converted to WO: {$value}");
        }

        $this->assertNull(DocTypeNormalizer::normalize('N/A'));
        $this->assertNull(DocTypeNormalizer::normalize('-'));
    }
}
