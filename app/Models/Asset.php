<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// МАБ · Хөрөнгийн бүртгэл: төхөөрөмж, сервер, программ хангамж, тэдгээрийн IP, эзэмшигч, SIEM-д лог илгээдэг эсэх
class Asset extends Model
{
    /** Хөрөнгийн төрлийн санал болгох утгууд (бусдыг гараар бичиж болно) */
    public const TYPES = ['Firewall', 'Router', 'Switch', 'Appliance', 'Server', 'Virtual Server', 'Workstation', 'Laptop', 'Application'];

    public const LOCATIONS = ['Datacenter', 'HQ'];

    public const OWNERS = ['Security team', 'IT team'];

    /** Excel / хүснэгтийн баганууд: талбар => гарчиг */
    public const COLUMNS = [
        'asset_type' => 'Asset Type',
        'vendor' => 'Vendor',
        'purpose' => 'Role / Purpose',
        'model' => 'Model',
        'software' => 'Software / Application',
        'version' => 'Version',
        'hostname' => 'Asset Name / Hostname',
        'location' => 'Location',
        'public_ip' => 'Public IP Address',
        'private_ip' => 'Private IP Address',
        'owner' => 'Owner of Asset',
        'siem' => 'Log File Location (SIEM - Yes/No)',
    ];

    protected $fillable = [
        'asset_type', 'vendor', 'purpose', 'model', 'software', 'version', 'hostname',
        'location', 'public_ip', 'private_ip', 'owner', 'siem', 'note',
    ];

    protected function casts(): array
    {
        return ['siem' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Бүртгэл хөтлөх (нэмэх, засах, хасах): МТТ-ийн Системийн админ, Мэдээлэл технологи хариуцсан инженер */
    public static function canEdit(User $user): bool
    {
        return in_array($user->position?->access_role, ['system', 'it'], true);
    }

    /**
     * Харах: бүртгэл хөтлөгч, мөн хянагч — МАБ-ын инженер, админ (зөвхөн харж, Excel татна).
     * IP хаяг зэрэг эмзэг мэдээлэл тул бусад хэрэглэгчид харагдахгүй.
     */
    public static function canView(User $user): bool
    {
        return self::canEdit($user) || $user->isAdmin() || $user->position?->access_role === 'security';
    }

    public function siemLabel(): string
    {
        return match ($this->siem) {
            true => 'Yes',
            false => 'No',
            default => '',
        };
    }

    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when(filled($f['q'] ?? null), function (Builder $q) use ($f) {
                $term = '%'.addcslashes(trim($f['q']), '%_\\').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('hostname', 'like', $term)->orWhere('vendor', 'like', $term)->orWhere('model', 'like', $term)
                    ->orWhere('software', 'like', $term)->orWhere('purpose', 'like', $term)
                    ->orWhere('public_ip', 'like', $term)->orWhere('private_ip', 'like', $term));
            })
            ->when(filled($f['type'] ?? null), fn (Builder $q) => $q->where('asset_type', $f['type']))
            ->when(filled($f['location'] ?? null), fn (Builder $q) => $q->where('location', $f['location']))
            ->when(filled($f['owner'] ?? null), fn (Builder $q) => $q->where('owner', $f['owner']))
            ->when(in_array($f['siem'] ?? null, ['1', '0'], true), fn (Builder $q) => $q->where('siem', $f['siem'] === '1'))
            ->when(($f['siem'] ?? null) === 'none', fn (Builder $q) => $q->whereNull('siem'));
    }

    /** Талбарын санал болгох утгууд: үндсэн жагсаалт + бүртгэлд байгаа утгууд */
    public static function suggestions(string $field, array $defaults = []): array
    {
        return collect($defaults)
            ->merge(self::query()->whereNotNull($field)->distinct()->orderBy($field)->pluck($field))
            ->filter()->unique()->values()->all();
    }
}
