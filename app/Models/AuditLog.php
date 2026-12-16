<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_id',
        'action',
        'description',
        'ip_address',
        'prev_hash',
        'integrity_hash',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if (! static::supportsHashChain()) {
                return;
            }

            $log->created_at ??= now();
            $log->actor_id ??= $log->user_id !== null ? (int) $log->user_id : null;

            $previous = static::query()
                ->whereNotNull('integrity_hash')
                ->orderByDesc('id')
                ->first(['id', 'integrity_hash']);

            $prevHash = $previous?->integrity_hash ?? 'GENESIS';
            $log->prev_hash = $prevHash;
            $log->integrity_hash = static::computeIntegrityHash(
                prevHash: $prevHash,
                actorId: $log->actor_id,
                action: (string) $log->action,
                description: (string) ($log->description ?? ''),
                ipAddress: (string) ($log->ip_address ?? ''),
                createdAt: $log->created_at->format('Y-m-d H:i:s'),
            );
        });

        static::updating(function (): void {
            throw new LogicException('AuditLog bersifat immutable (append-only) dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('AuditLog bersifat immutable (append-only) dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Format stored audit descriptions into human-readable text without mutating the immutable ledger row.
     */
    public function formattedDescription(): string
    {
        $raw = trim((string) ($this->description ?? ''));
        if ($raw === '') {
            return '-';
        }

        // Fix legacy boolean/empty values where (string) false rendered blank after "->"
        $formatted = (string) preg_replace_callback(
            '/\bis_default_password\s*:\s*([^;)]*?)\s*(?:->|→)\s*([^;)]*)/i',
            static function (array $m): string {
                $fromRaw = trim($m[1]);
                $toRaw = trim($m[2]);
                $toBoolLabel = static function (string $val): string {
                    if ($val === '' || $val === '0' || strtolower($val) === 'false' || $val === '∅') {
                        return 'Tidak';
                    }
                    if ($val === '1' || strtolower($val) === 'true') {
                        return 'Ya';
                    }

                    return $val;
                };

                return 'Password Default: '.$toBoolLabel($fromRaw).' → '.$toBoolLabel($toRaw);
            },
            $raw
        );

        // Replace any remaining dangling "-> )" or "-> ;" caused by legacy empty/false values
        $formatted = (string) preg_replace('/\s*(?:->|→)\s*(?=[;)]|$)/', ' → kosong', $formatted);
        $formatted = str_replace([' -> ', '∅'], [' → ', 'kosong'], $formatted);

        // Clean legacy raw JSON snippets inside change details (e.g. ["CGK","SUB"] or {"a":"b"})
        $formatted = (string) preg_replace_callback(
            '/\{[^;)]*?\}|\[(?:\s*"|\s*\{|\s*\d|\s*\])[^;)]*?\]/',
            static function (array $m): string {
                $decoded = json_decode($m[0], true);
                if (! is_array($decoded)) {
                    return trim(str_replace(['{', '}', '[', ']', '"'], ['', '', '', '', ''], $m[0]));
                }
                $items = [];
                foreach ($decoded as $k => $v) {
                    if (is_scalar($v) && (string) $v !== '') {
                        $val = is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string) $v;
                        $items[] = is_string($k) ? Str::headline($k).': '.$val : $val;
                    }
                }

                return $items !== [] ? implode(', ', $items) : (count($decoded) > 0 ? count($decoded).' item' : 'kosong');
            },
            $formatted
        );

        // Humanize legacy snake_case field keys like "last_login_at:" or "station_code:"
        $formatted = (string) preg_replace_callback(
            '/\b([a-z]+(?:_[a-z0-9]+)+)\s*:/',
            static fn (array $m): string => Str::headline($m[1]).':',
            $formatted
        );

        return $formatted;
    }

    public static function supportsHashChain(): bool
    {
        return Schema::hasTable('audit_logs')
            && Schema::hasColumn('audit_logs', 'integrity_hash')
            && Schema::hasColumn('audit_logs', 'prev_hash')
            && Schema::hasColumn('audit_logs', 'actor_id');
    }

    public static function computeIntegrityHash(
        string $prevHash,
        ?int $actorId,
        string $action,
        string $description,
        string $ipAddress,
        string $createdAt,
    ): string {
        $payload = implode('|', [
            $prevHash,
            (string) ($actorId ?? ''),
            $action,
            $description,
            $ipAddress,
            $createdAt,
        ]);

        return hash_hmac('sha256', $payload, (string) config('app.key', 'cbm-audit-ledger'));
    }

    /**
     * Verify cryptographic hash-chain integrity across all chained AuditLog entries.
     *
     * @return array{valid: bool, checked: int, tampered_id: ?int, reason: ?string, head_hash: string}
     */
    public static function verifyChain(): array
    {
        if (! static::supportsHashChain()) {
            return [
                'valid' => false,
                'checked' => 0,
                'tampered_id' => null,
                'reason' => 'Kolom hash-chain belum tersedia pada tabel audit_logs.',
                'head_hash' => 'UNINITIALIZED',
            ];
        }

        $expectedPrev = 'GENESIS';
        $checked = 0;

        foreach (static::query()->whereNotNull('integrity_hash')->orderBy('id')->cursor() as $log) {
            $checked++;

            if (! hash_equals($expectedPrev, (string) $log->prev_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'tampered_id' => (int) $log->id,
                    'reason' => 'Rantai prev_hash terputus (indikasi penghapusan atau penyisipan baris secara paksa).',
                    'head_hash' => $expectedPrev,
                ];
            }

            if ($log->user_id !== null && $log->actor_id !== null && (int) $log->user_id !== (int) $log->actor_id) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'tampered_id' => (int) $log->id,
                    'reason' => 'Atribut user_id tidak cocok dengan snapshot actor_id.',
                    'head_hash' => $expectedPrev,
                ];
            }

            $recomputed = static::computeIntegrityHash(
                prevHash: (string) $log->prev_hash,
                actorId: $log->actor_id !== null ? (int) $log->actor_id : null,
                action: (string) $log->action,
                description: (string) ($log->description ?? ''),
                ipAddress: (string) ($log->ip_address ?? ''),
                createdAt: $log->created_at?->format('Y-m-d H:i:s') ?? '',
            );

            if (! hash_equals($recomputed, (string) $log->integrity_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'tampered_id' => (int) $log->id,
                    'reason' => 'Nilai integrity_hash tidak cocok (indikasi manipulasi isi log di database).',
                    'head_hash' => $expectedPrev,
                ];
            }

            $expectedPrev = (string) $log->integrity_hash;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'tampered_id' => null,
            'reason' => null,
            'head_hash' => $expectedPrev,
        ];
    }
}
