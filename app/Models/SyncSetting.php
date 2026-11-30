<?php

namespace App\Models;

use App\Helpers\RoleHelper;
use App\Services\Auth\RbacTierService;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class SyncSetting extends Model
{
    public const AcMovement = 'ac_movement';

    public const Dja = 'dja';

    public const DjaR00 = 'dja_r00';

    public const Cleaning = 'cleaning';

    protected $fillable = [
        'key',
        'spreadsheet_id',
        'last_synced_at',
        'last_status',
        'last_message',
    ];

    protected $hidden = [
        'spreadsheet_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
        ];
    }

    public static function for(string $key): self
    {
        return static::firstOrCreate(['key' => $key]);
    }

    public static function spreadsheetIdFor(string $key): ?string
    {
        return static::where('key', $key)->value('spreadsheet_id');
    }

    public static function canOverrideSheet(?User $user = null): bool
    {
        $user ??= auth()->user();
        if ($user === null || RbacTierService::isViewOnly($user)) {
            return false;
        }

        // When Spatie roles are seeded, only central planners / sync admins may overwrite global spreadsheet IDs
        if (Role::count() === 0) {
            return true;
        }

        return $user->can('sources.sync')
            || $user->hasAnyRole([
                RoleHelper::SUPER_ADMIN,
                RoleHelper::MANAGER,
                RoleHelper::DEPUTY,
                RoleHelper::PEMBINA,
                RoleHelper::ADMIN_CGK,
                RoleHelper::ADMIN_AIEC,
                RoleHelper::PIC_CBM_PRODUCTION,
                RoleHelper::PIC_CBM_DEVELOPMENT,
                RoleHelper::PIC_CBM,
                RoleHelper::PIC_AIEC,
                ...RoleHelper::COD_DESK,
            ]);
    }

    public static function authorizeSheetOverride(?User $user = null): void
    {
        $user ??= auth()->user();
        RbacTierService::authorizeWrite($user);

        abort_unless(
            self::canOverrideSheet($user),
            403,
            'Hanya Admin / Planner Pusat yang berwenang mengubah sumber Google Spreadsheet global.'
        );
    }

    public static function saveSpreadsheetId(string $key, string $spreadsheetId): self
    {
        $setting = static::for($key);
        $previous = $setting->spreadsheet_id;
        $setting->update(['spreadsheet_id' => $spreadsheetId]);

        if ($previous !== $spreadsheetId && auth()->check()) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Ubah Sumber GSS',
                'description' => sprintf('Key %s: %s -> %s', $key, $previous ?: '∅', $spreadsheetId),
                'ip_address' => request()?->ip(),
            ]);
        }

        return $setting;
    }

    public static function recordResult(string $key, bool $isSuccessful, string $message): void
    {
        static::for($key)->update([
            'last_synced_at' => now(),
            'last_status' => $isSuccessful ? 'success' : 'failed',
            'last_message' => mb_substr($message, 0, 1000),
        ]);
    }

    /**
     * Accepts a full Google Sheets URL or a raw spreadsheet ID and returns the ID.
     */
    public static function extractSpreadsheetId(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $input, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^[a-zA-Z0-9_-]{20,}$/', $input)) {
            return $input;
        }

        return null;
    }

    public function sheetUrl(): ?string
    {
        return $this->spreadsheet_id
            ? "https://docs.google.com/spreadsheets/d/{$this->spreadsheet_id}/edit"
            : null;
    }
}
