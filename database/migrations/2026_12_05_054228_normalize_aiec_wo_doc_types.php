<?php

use App\Models\AircraftCleaning;
use App\Support\DocTypeNormalizer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        AircraftCleaning::query()
            ->where(function ($query): void {
                $query->whereNotNull('doc_type')
                    ->orWhere('ref_no', 'like', 'W%');
            })
            ->select(['id', 'type', 'doc_type', 'ref_no'])
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    [$docType, $refNo] = DocTypeNormalizer::normalizePair($row->doc_type, $row->ref_no, $row->type);
                    if ($docType !== $row->doc_type || $refNo !== $row->ref_no) {
                        AircraftCleaning::whereKey($row->id)->update([
                            'doc_type' => $docType,
                            'ref_no' => $refNo,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data normalization cleanup is irreversible.
    }
};
