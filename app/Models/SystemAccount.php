<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * МАБ · Хэрэглэгчийн бүртгэл: мэдээллийн систем (засварын ангилал) бүрийн хэрэглэгчийн данс.
 * Системийн хариуцагч Excel-ээр оруулж, засна. Нууц үг хэзээ ч хадгалагдахгүй.
 */
class SystemAccount extends Model
{
    /** Excel-ийн баганууд (дарааллаар): талбар => гарчиг. Нууц үг баганыг уншихгүй. */
    public const COLUMNS = [
        'organization' => 'Байгууллага',
        'department' => 'Алба нэгж',
        'username' => 'Хэрэглэгчийн нэр',
        'role' => 'Эрхийн зохицуулалт',
        'full_name' => 'Нэр',
        'email' => 'Имэйл',
    ];

    protected $fillable = ['repair_category_id', 'organization', 'department', 'username', 'role', 'full_name', 'email'];

    public function system(): BelongsTo
    {
        return $this->belongsTo(RepairCategory::class, 'repair_category_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Хэрэглэгчийн бүртгэл хөтлөх системүүд: тухайн системийн хариуцагч, хамтран хариуцагч.
     * Систем хариуцсан ажилтан бүх системийг хөтөлнө.
     */
    public static function editableSystems(User $user): Collection
    {
        return RepairCategory::query()
            ->when($user->position?->access_role !== 'system', fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->where('assignee_id', $user->id)->orWhere('co_assignee_id', $user->id)))
            ->orderBy('name')
            ->get();
    }

    /** Бүх системийн бүртгэлийг зөвхөн харж хянах: админ, МАБ-ын инженер */
    public static function isReviewer(User $user): bool
    {
        return $user->isAdmin() || $user->position?->access_role === 'security';
    }

    public static function canView(User $user): bool
    {
        return self::isReviewer($user) || self::editableSystems($user)->isNotEmpty();
    }

    public static function canEditSystem(User $user, ?int $systemId): bool
    {
        return $systemId !== null && self::editableSystems($user)->contains('id', $systemId);
    }

    /** Харж болох мөрүүд: хянагч бүгдийг, хариуцагч өөрийн системүүдийнхийг */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return self::isReviewer($user) ? $query : $query->whereIn('repair_category_id', self::editableSystems($user)->pluck('id'));
    }

    /** Хандах эрхийн хүсэлт гаргагчийн тухайн системд байгаа данс (имэйл эсвэл нэрээр) */
    public static function forRequester(int $systemId, User $requester): Collection
    {
        return self::where('repair_category_id', $systemId)
            ->where(fn (Builder $q) => $q
                ->when(filled($requester->email), fn (Builder $w) => $w->orWhere('email', $requester->email))
                ->orWhere('full_name', $requester->name)
                ->when(filled($requester->username), fn (Builder $w) => $w->orWhere('username', $requester->username)))
            ->orderBy('username')
            ->get();
    }
}
