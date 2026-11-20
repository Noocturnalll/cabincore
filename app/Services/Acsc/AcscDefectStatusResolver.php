<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use App\Models\CmlLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;

class AcscDefectStatusResolver
{
    /**
     * Current status of every document known to CBM, keyed by canonical document number.
     * A document closed in any source counts as closed.
     *
     * @return array<string, string>
     */
    public function lookup(): array
    {
        $statuses = [];

        $record = function (?string $docNo, ?string $status) use (&$statuses): void {
            $key = self::canonicalDocNo($docNo);
            if ($key === '') {
                return;
            }
            $normalized = self::normalizeStatus($status);
            if (($statuses[$key] ?? null) !== AcscDefect::STATUS_CLOSED) {
                $statuses[$key] = $normalized;
            }
        };

        foreach (NsrdiLog::query()->toBase()->get(['nsrdi_number', 'status']) as $row) {
            $record($row->nsrdi_number, $row->status);
        }
        foreach (NsrdiOverdue::query()->toBase()->get(['nsrdi_number', 'mddr', 'status']) as $row) {
            $record($row->nsrdi_number, $row->status);
            $record($row->mddr, $row->status);
        }
        foreach (CmlLog::query()->toBase()->get(['no_doc', 'status']) as $row) {
            $record($row->no_doc, $row->status);
        }

        return $statuses;
    }

    /**
     * Status a defect should carry: CBM wins when it knows the document, otherwise the status set on the defect stands.
     *
     * @param  array<string, string>  $lookup
     */
    public function resolve(?string $docNo, ?string $currentStatus, array $lookup): string
    {
        return $lookup[self::canonicalDocNo($docNo)] ?? self::normalizeStatus($currentStatus);
    }

    /**
     * Apply CBM statuses to defects shaped like the inspection form payload.
     *
     * @param  array<int, array<string, mixed>>  $defects
     * @return array<int, array<string, mixed>>
     */
    public function applyToPayload(array $defects): array
    {
        if ($defects === []) {
            return [];
        }

        $lookup = $this->lookup();

        return array_map(
            fn (array $defect) => [...$defect, 'status' => $this->resolve($defect['noDoc'] ?? null, $defect['status'] ?? null, $lookup)],
            $defects
        );
    }

    /**
     * Uppercase, drop separators, and drop the zero padding after the prefix, so NBA47649 and NBA-047649 match.
     */
    public static function canonicalDocNo(?string $docNo): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $docNo));

        return (string) preg_replace('/^([A-Z]+)0+(?=\d)/', '$1', $clean);
    }

    public static function normalizeStatus(?string $status): string
    {
        return strtolower(trim((string) $status)) === 'closed' ? AcscDefect::STATUS_CLOSED : AcscDefect::STATUS_OPEN;
    }
}
