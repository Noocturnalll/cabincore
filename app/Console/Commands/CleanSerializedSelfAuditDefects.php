<?php

namespace App\Console\Commands;

use App\Support\SelfAuditChecklistResponseParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanSerializedSelfAuditDefects extends Command
{
    protected $signature = 'self-audit:clean-serialized-defects';

    protected $description = 'Clean raw serialized XML checklist tags from self_audit_defects and ict_findings records';

    public function handle(): int
    {
        $stats = self::cleanDatabase();

        $this->info("Cleaned ict_findings: {$stats['ict_cleaned']} updated, {$stats['ict_deleted']} phantom all-SAT deleted.");
        $this->info("Cleaned self_audit_defects: {$stats['defects_cleaned']} updated, {$stats['defects_deleted']} phantom all-SAT deleted.");
        $this->info("Recalculated self_audits: {$stats['audits_recalculated']} updated.");

        return self::SUCCESS;
    }

    /**
     * Shared cleanup routine used by both the Artisan command and migration.
     *
     * @return array{ict_cleaned: int, ict_deleted: int, defects_cleaned: int, defects_deleted: int, audits_recalculated: int}
     */
    public static function cleanDatabase(): array
    {
        $stats = [
            'ict_cleaned' => 0,
            'ict_deleted' => 0,
            'defects_cleaned' => 0,
            'defects_deleted' => 0,
            'audits_recalculated' => 0,
        ];

        $affectedAuditIds = [];
        $phantomIctIds = [];

        if (Schema::hasTable('self_audit_defects')) {
            $defectRows = DB::table('self_audit_defects')
                ->where('defect_description', 'like', '%<%')
                ->where('defect_description', 'like', '%</%')
                ->get(['id', 'self_audit_id', 'ict_finding_id', 'defect_description', 'corrective_action']);

            foreach ($defectRows as $row) {
                $raw = (string) $row->defect_description;
                if (! SelfAuditChecklistResponseParser::isSerialized($raw)) {
                    continue;
                }

                $readable = SelfAuditChecklistResponseParser::extractReadableDescription($raw);
                $refs = SelfAuditChecklistResponseParser::extractRefs($raw);
                $affectedAuditIds[(int) $row->self_audit_id] = true;

                if ($readable === '') {
                    if ($row->ict_finding_id) {
                        $phantomIctIds[] = (int) $row->ict_finding_id;
                    }
                    DB::table('self_audit_defects')->where('id', $row->id)->delete();
                    $stats['defects_deleted']++;

                    continue;
                }

                $update = ['defect_description' => $readable];
                if (trim((string) ($row->corrective_action ?? '')) === '' && $refs !== []) {
                    $update['corrective_action'] = 'Ref: '.implode(', ', $refs);
                }

                DB::table('self_audit_defects')->where('id', $row->id)->update($update);
                $stats['defects_cleaned']++;
            }
        }

        if (Schema::hasTable('ict_findings')) {
            if ($phantomIctIds !== []) {
                $stats['ict_deleted'] += DB::table('ict_findings')
                    ->whereIn('id', array_values(array_unique($phantomIctIds)))
                    ->delete();
            }

            $ictRows = DB::table('ict_findings')
                ->where('defect_description', 'like', '%<%')
                ->where('defect_description', 'like', '%</%')
                ->get(['id', 'defect_description', 'remarks']);

            foreach ($ictRows as $row) {
                $raw = (string) $row->defect_description;
                if (! SelfAuditChecklistResponseParser::isSerialized($raw)) {
                    continue;
                }

                $readable = SelfAuditChecklistResponseParser::extractReadableDescription($raw);
                $refs = SelfAuditChecklistResponseParser::extractRefs($raw);

                if ($readable === '') {
                    DB::table('ict_findings')->where('id', $row->id)->delete();
                    $stats['ict_deleted']++;

                    continue;
                }

                $update = ['defect_description' => $readable];
                if (trim((string) ($row->remarks ?? '')) === '' && $refs !== []) {
                    $update['remarks'] = 'Ref: '.implode(', ', $refs);
                }

                DB::table('ict_findings')->where('id', $row->id)->update($update);
                $stats['ict_cleaned']++;
            }
        }

        if ($affectedAuditIds !== [] && Schema::hasTable('self_audits') && Schema::hasTable('self_audit_defects')) {
            foreach (array_keys($affectedAuditIds) as $auditId) {
                $remaining = DB::table('self_audit_defects')
                    ->where('self_audit_id', $auditId)
                    ->get(['status']);

                $total = $remaining->count();
                $open = $remaining->filter(fn ($d) => strcasecmp((string) $d->status, 'closed') !== 0)->count();

                $status = match (true) {
                    $total === 0 => 'Passed',
                    $open === 0 => 'Resolved',
                    default => 'Defect Found',
                };

                DB::table('self_audits')->where('id', $auditId)->update([
                    'total_published_findings' => $total,
                    'status' => $status,
                ]);
                $stats['audits_recalculated']++;
            }
        }

        return $stats;
    }
}
