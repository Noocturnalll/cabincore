<?php

namespace App\Observers;

use App\Models\AuditLog;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Who created, changed or deleted the data that decides who may do what and what the numbers are measured against:
 * accounts, the Bandara / aircraft / category / division / position masters and the capacity stations.
 * Passwords and tokens are never written to the log, only that they changed. Jobs and imports (no signed-in user)
 * are not logged here: their own run history is the record.
 */
class AuditObserver
{
    private const SKIP_FIELDS = ['updated_at', 'created_at', 'remember_token', 'deleted_at'];

    private const SECRET_FIELDS = ['password'];

    /** @var array<string, string> */
    private const FIELD_LABELS = [
        'is_default_password' => 'Password Default',
        'name' => 'Nama',
        'nama' => 'Nama',
        'email' => 'Email',
        'nik' => 'ID Karyawan',
        'role' => 'Role',
        'status' => 'Status',
        'station' => 'Station',
        'station_code' => 'Station',
        'allowed_stations' => 'Akses Station',
        'division_id' => 'Divisi',
        'position_id' => 'Jabatan',
        'capabilities' => 'Hak Persetujuan',
        'meta' => 'Pengaturan',
    ];

    public function created(Model $model): void
    {
        $this->log($model, 'Tambah', $this->label($model));
    }

    public function updated(Model $model): void
    {
        $fields = array_diff(array_keys($model->getChanges()), self::SKIP_FIELDS);
        if (! $fields) {
            return;
        }

        $parts = [];
        foreach ($fields as $field) {
            if (in_array($field, self::SECRET_FIELDS, true)) {
                $parts[] = 'Password diubah';

                continue;
            }
            $label = self::FIELD_LABELS[$field] ?? Str::headline((string) $field);
            $parts[] = sprintf(
                '%s: %s → %s',
                $label,
                $this->short($model->getOriginal($field), $field),
                $this->short($model->getAttribute($field), $field)
            );
        }

        $this->log($model, 'Ubah', $this->label($model).' ('.implode('; ', $parts).')');
    }

    public function deleted(Model $model): void
    {
        $this->log($model, 'Hapus', $this->label($model));
    }

    private function log(Model $model, string $verb, string $description): void
    {
        // no signed-in person (scheduler, seeder, import command): nothing to attribute
        if (! auth()->check()) {
            return;
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $verb.' '.class_basename($model),
            'description' => mb_substr($description, 0, 1000),
            'ip_address' => request()?->ip(),
        ]);
    }

    private function label(Model $model): string
    {
        foreach (['nik', 'kode', 'registration', 'station_code', 'name', 'nama'] as $key) {
            $value = $model->getAttribute($key);
            if ($value !== null && $value !== '') {
                return class_basename($model).' '.$value.' (#'.$model->getKey().')';
            }
        }

        return class_basename($model).' #'.$model->getKey();
    }

    private function short(mixed $value, ?string $field = null): string
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if ($field !== null && str_starts_with($field, 'is_') && in_array($value, [0, 1, '0', '1'], true)) {
            return (int) $value === 1 ? 'Ya' : 'Tidak';
        }

        if ($value === null || $value === '') {
            return 'kosong';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s') === '00:00:00'
                ? $value->format('d M Y')
                : $value->format('d M Y H:i');
        }

        if (is_array($value)) {
            $flat = [];
            foreach ($value as $k => $v) {
                if (is_scalar($v) && (string) $v !== '') {
                    $flat[] = is_string($k) ? Str::headline($k).': '.(is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string) $v) : (string) $v;
                }
            }

            if ($flat === []) {
                return count($value) > 0 ? count($value).' item' : 'kosong';
            }

            return mb_substr(implode(', ', $flat), 0, 60);
        }

        return mb_substr(is_scalar($value) ? (string) $value : 'diperbarui', 0, 60);
    }
}
