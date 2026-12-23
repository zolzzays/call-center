<?php

namespace App\Models;

use App\Notifications\AccessRequestUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * МАБ-ын хандах эрхийн хүсэлт («Мэдээллийн системд хандах эрхийн маягт», журмын Хавсралт 1):
 * Хүсэлт гаргах → Нэгжийн удирдлага → МАБ-ын инженер → МАБ хариуцсан нэгжийн удирдлага
 * → Ерөнхий диспетчер зөвшөөрч баталгаажуулна → Систем хариуцсан ажилтан хянаж, гүйцэтгэнэ
 * → МАБ тогтмол хяналт (энгийн эрх хагас жил, админ эрх улирал тутам).
 * Батлагчийг албан тушаалын access_role-оор автоматаар олно.
 */
class AccessRequest extends Model
{
    /** Хянах / батлах шатууд, дарааллаар (маягтын «Баталгаажуулалт») */
    public const STAGES = [
        'head' => 'Нэгжийн удирдлага',
        'security' => 'МАБ-ын инженер',
        'security_head' => 'МАБ хариуцсан нэгжийн удирдлага',
        'chief' => 'Ерөнхий диспетчер',
    ];

    /** Шат бүрийн шийдвэрийн нэр: [зөвшөөрөх, буцаах] */
    public const DECISIONS = [
        'head' => ['Зөвшөөрсөн', 'Буцаасан'],
        'security' => ['Нийцсэн', 'Нийцээгүй'],
        'security_head' => ['Зөвшөөрсөн', 'Буцаасан'],
        'chief' => ['Баталсан', 'Татгалзсан'],
    ];

    /** Хэрэгжүүлэгч олдохгүй бол алгасаж болох шатууд (бусад шатыг админ шийдвэрлэнэ) */
    private const SKIPPABLE = ['head', 'security_head'];

    public const STATUSES = [
        'pending_head' => 'Нэгжийн удирдлага хянаж байна',
        'pending_security' => 'МАБ-ын инженер хянаж байна',
        'pending_security_head' => 'МАБ нэгжийн удирдлага хянаж байна',
        'pending_chief' => 'Ерөнхий диспетчер хянаж байна',
        'approved' => 'Батлагдсан · систем хариуцсан ажилтан гүйцэтгэнэ',
        'granted' => 'Эрх олгосон · идэвхтэй',
        'suspended' => 'Түдгэлзүүлсэн',
        'failed' => 'Гүйцэтгэх боломжгүй',
        'returned' => 'Буцаасан',
        'rejected' => 'Татгалзсан',
        'revoked' => 'Цуцалсан',
        'expired' => 'Хугацаа дууссан',
    ];

    /** Шийдвэрлэх хугацаа */
    public const PRIORITIES = ['normal' => 'Энгийн', 'urgent' => 'Яаралтай'];

    /** 2.2.2 Эрхийн зориулалт, хугацаа */
    public const TERMS = ['permanent' => 'Байнгын', 'temporary' => 'Түр', 'third_party' => 'Гуравдагч этгээд', 'emergency' => 'Яаралтай'];

    public const NETWORKS = ['internal' => 'Дотоод', 'vpn' => 'VPN', 'other' => 'Бусад'];

    /** 6. Гүйцэтгэсэн үйлдэл ба хүсэлтийн төрлийн action-оос анхдагч */
    public const EXEC_ACTIONS = ['created' => 'Үүсгэсэн', 'changed' => 'Өөрчилсөн', 'suspended' => 'Түдгэлзүүлсэн', 'restored' => 'Сэргээсэн', 'revoked' => 'Цуцалсан'];

    public const ACTION_DEFAULTS = ['new' => 'created', 'change' => 'changed', 'suspend' => 'suspended', 'restore' => 'restored', 'revoke' => 'revoked'];

    public const EXEC_RESULTS = ['full' => 'Бүрэн', 'partial' => 'Хэсэгчлэн', 'impossible' => 'Боломжгүй'];

    /** 7. МАБ-ын дараах хяналтын дүн */
    public const POST_RESULTS = ['reviewed' => 'Хянасан', 'clean' => 'Зөрчилгүй', 'violation' => 'Зөрчилтэй'];

    /** 8.1 Эрх цуцлах, түдгэлзүүлэх шалтгаан */
    public const REVOKE_REASONS = [
        'inactive' => '60 хоног идэвхгүй',
        'left' => 'Ажлаас гарсан',
        'transferred' => 'Өөр алба, хэлтэс рүү шилжсэн',
        'leave' => 'Урт хугацааны чөлөө',
        'contract' => 'Гэрээт ажил, үйлчилгээ дууссан',
        'not_needed' => 'Эрх шаардлагагүй болсон',
        'violation' => 'МАБ-ын зөрчил, зөвшөөрөлгүй хандалт',
        'audit' => 'Эрхийн аудит, хяналтаар',
        'other' => 'Бусад',
    ];

    /** 7.2 Тогтмол хяналтын давтамж (хоног): энгийн эрх хагас жил, админ/давуу эрх улирал тутам */
    public const REVIEW_DAYS = 182;

    public const PRIVILEGED_REVIEW_DAYS = 91;

    public const PASSWORD_MONTHS = 6;

    protected $fillable = [
        'user_id', 'request_type_id', 'priority', 'phone', 'repair_category_id', 'system', 'access_type_id', 'access_other', 'term',
        'starts_on', 'ends_on', 'device', 'network', 'network_other', 'scope', 'reason',
        'admin_target', 'admin_actions', 'admin_monitor', 'admin_period',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'datetime',
            'ends_on' => 'datetime',
            'confirmed_at' => 'datetime',
            'granted_at' => 'datetime',
            'executed_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
            'password_reminded_at' => 'datetime',
            'revoked_at' => 'datetime',
            'post_used' => 'boolean',
            'post_from' => 'datetime',
            'post_to' => 'datetime',
            'post_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** 3.3.3 Системийн эзэмшигч (илгээх үеийнх) */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Хандах систем = засварын ангилал; түүний хариуцагч(ид) эрхийг нээж өгнө */
    public function repairCategory(): BelongsTo
    {
        return $this->belongsTo(RepairCategory::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function postReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'post_reviewed_by');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(AccessRequestStep::class)->orderBy('id');
    }

    /** Хүсэлтийг дугаар олгож бүртгээд эхний батлах шат руу илгээнэ */
    /** @param  list<int>  $moduleIds  хандах эрх хүссэн модулиуд */
    public static function submit(User $user, array $data, array $moduleIds = []): self
    {
        $request = DB::transaction(function () use ($user, $data, $moduleIds) {
            $prefix = 'МАБ-'.now()->format('Y').'-';
            $last = static::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $request = new static($data + ['user_id' => $user->id]);
            $request->number = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $request->status = 'pending_head';
            $request->confirmed_at = now();
            $request->save();
            $request->modules()->sync($moduleIds);
            $request->steps()->create(['user_id' => $user->id, 'action' => 'submitted']);

            return $request;
        });

        $request->moveTo('head');

        return $request;
    }

    /** Одоогийн батлах шат (pending_* төлөвт), эс бөгөөс null */
    public function stage(): ?string
    {
        return str_starts_with($this->status, 'pending_') ? substr($this->status, 8) : null;
    }

    /**
     * Тухайн шатны батлагчид. Нэгжийн удирдлагыг илгээгчийн алба, хэлтсээс, МАБ хариуцсан нэгжийн
     * удирдлагыг securityHeadQuery()-аар, бусдыг албан тушаалын үүргээр хайна. Илгээгч өөрөө батлагч болохгүй (4.5).
     */
    public function approvers(?string $stage = null): Collection
    {
        $stage ??= $this->stage();

        $query = match ($stage) {
            null => null,
            'head' => $this->user?->department_id
                ? User::whereHas('position', fn (Builder $q) => $q->where('access_role', 'head'))->where('department_id', $this->user->department_id)
                : null,
            'security_head' => self::securityHeadQuery(),
            default => User::whereHas('position', fn (Builder $q) => $q->where('access_role', $stage)),
        };

        return $query
            ? $query->where('is_active', true)->where('id', '!=', $this->user_id)->orderBy('name')->get()
            : new Collection;
    }

    /**
     * Гүйцэтгэгч: хүсэлтэд сонгосон системийн (засварын ангилал) хариуцагч, хамтран хариуцагч.
     * Ангилалд идэвхтэй хариуцагч тохируулаагүй бол «Систем хариуцсан ажилтан» үүрэгтэй ажилтан.
     */
    public function executors(): Collection
    {
        $category = $this->repairCategory()->with(['assignee', 'coAssignee'])->first();
        $users = collect([$category?->assignee, $category?->coAssignee])
            ->filter(fn (?User $u) => $u && $u->is_active)
            ->unique('id')
            ->values();

        return $users->isNotEmpty() ? new Collection($users->all()) : self::staff('system');
    }

    /** Ангилалд идэвхтэй хариуцагч байгаа эсэх (SQL нөхцөл) */
    private static function whereCategoryHasAssignee(Builder $c): Builder
    {
        $active = fn (Builder $u) => $u->where('is_active', true);

        return $c->where(fn (Builder $x) => $x->whereHas('assignee', $active)->orWhereHas('coAssignee', $active));
    }

    /** Тухайн хэрэглэгч гүйцэтгэгч байх хүсэлтүүд: ангиллын хариуцагч, эсвэл хариуцагчгүй ангилалд «Систем хариуцсан ажилтан» */
    private static function whereExecutor(Builder $q, User $user): Builder
    {
        return $q->where(fn (Builder $e) => $e
            ->whereHas('repairCategory', fn (Builder $c) => $c
                ->where(fn (Builder $x) => $x->where('assignee_id', $user->id)->orWhere('co_assignee_id', $user->id)))
            ->when($user->position?->access_role === 'system', fn (Builder $e) => $e
                ->orWhereDoesntHave('repairCategory', fn (Builder $c) => self::whereCategoryHasAssignee($c))));
    }

    /** Тухайн үүрэгтэй (security, security_head, system, chief) идэвхтэй хэрэглэгчид */
    public static function staff(string $role): Collection
    {
        return User::where('is_active', true)
            ->whereHas('position', fn (Builder $q) => $q->where('access_role', $role))
            ->orderBy('name')
            ->get();
    }

    /**
     * МАБ хариуцсан нэгжийн удирдлага: «МАБ хариуцсан нэгжийн удирдлага» үүрэгтэй албан тушаалтан,
     * ийм хүн томилогдоогүй бол МАБ-ын инженер ажилладаг нэгжийн (Мэдээллийн технологийн төв) дарга.
     */
    private static function securityHeadQuery(): Builder
    {
        $byRole = fn () => User::where('is_active', true)->whereHas('position', fn (Builder $q) => $q->where('access_role', 'security_head'));
        if ($byRole()->exists()) {
            return $byRole();
        }

        $units = User::where('is_active', true)
            ->whereHas('position', fn (Builder $q) => $q->where('access_role', 'security'))
            ->whereNotNull('department_id')
            ->pluck('department_id');

        return User::where('is_active', true)
            ->whereHas('position', fn (Builder $q) => $q->where('access_role', 'head'))
            ->whereIn('department_id', $units);
    }

    /** Хандах эрхийн хүсэлтийг МАБ хариуцсан нэгжийн удирдлагын хувьд зөвшөөрөх хүн эсэх */
    public static function isSecurityHead(User $user): bool
    {
        return in_array($user->position?->access_role, ['security_head', 'head'], true)
            && self::securityHeadQuery()->whereKey($user->id)->exists();
    }

    public function canBeApprovedBy(User $user): bool
    {
        return $this->stage() !== null
            && $user->id !== $this->user_id
            && ($user->isAdmin() || $this->approvers()->contains('id', $user->id));
    }

    /** 3.3.6 Системийн (засварын ангиллын) хариуцагч гүйцэтгэнэ */
    public function canBeExecutedBy(User $user): bool
    {
        return $this->status === 'approved'
            && $user->id !== $this->user_id
            && ($user->isAdmin() || $this->executors()->contains('id', $user->id));
    }

    /** 7. МАБ-ын инженер идэвхтэй эрхийг хянаж, түдгэлзүүлж, цуцална */
    public function canBeAuditedBy(User $user): bool
    {
        return $this->status === 'granted' && self::isAuditor($user);
    }

    /** 7. Яаралтай эрхийн МАБ-ын дараах хяналт */
    public function canBePostReviewedBy(User $user): bool
    {
        return $this->term === 'emergency' && $this->executed_at !== null && self::isAuditor($user);
    }

    public static function isAuditor(User $user): bool
    {
        return $user->isAdmin() || $user->position?->access_role === 'security' || self::isSecurityHead($user);
    }

    /** Админ, давуу эрх эсэх (4-р бүлэг: нэмэлт мэдээлэл, улирал тутмын хяналт) */
    public function isPrivileged(): bool
    {
        return (bool) $this->accessType?->privileged;
    }

    public function reviewDays(): int
    {
        return $this->isPrivileged() ? self::PRIVILEGED_REVIEW_DAYS : self::REVIEW_DAYS;
    }

    /** Сүүлд хянаснаас (эсвэл олгосноос) хойш хянах хугацаа өнгөрсөн идэвхтэй эрх */
    public function needsReview(): bool
    {
        $since = $this->last_reviewed_at ?? $this->granted_at;

        return $this->status === 'granted' && $since && $since->lte(now()->subDays($this->reviewDays()));
    }

    /** Илгээгч, админ, МАБ/систем/Ерөнхий диспетчер, дарга өөрийн хэлтсийнхийг харна */
    public function isVisibleTo(User $user): bool
    {
        $role = $user->position?->access_role;

        return $user->isAdmin()
            || $this->user_id === $user->id
            || in_array($role, ['security', 'security_head', 'chief', 'system'], true)
            || self::isSecurityHead($user)
            || $this->executors()->contains('id', $user->id)
            || ($role === 'head' && $user->department_id && $user->department_id === $this->user?->department_id);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $role = $user->position?->access_role;

        return match (true) {
            $user->isAdmin(), in_array($role, ['security', 'security_head', 'chief', 'system'], true), self::isSecurityHead($user) => $query,
            default => $query->where(fn (Builder $q) => $q
                ->where('user_id', $user->id)
                ->orWhere(fn (Builder $e) => self::whereExecutor($e, $user))
                ->when($role === 'head' && $user->department_id !== null, fn (Builder $q) => $q
                    ->orWhereHas('user', fn (Builder $u) => $u->where('department_id', $user->department_id)))),
        };
    }

    /** Тухайн хэрэглэгчийн батлах эсвэл гүйцэтгэх ёстой хүсэлтүүд */
    public function scopeAwaiting(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query->where(fn (Builder $q) => $q->where('status', 'like', 'pending_%')->orWhere('status', 'approved'));
        }

        $role = $user->position?->access_role;

        return $query->where('user_id', '!=', $user->id)->where(fn (Builder $q) => $q
            ->whereRaw('1 = 0')
            ->when($role === 'head' && $user->department_id, fn (Builder $q) => $q->orWhere(fn (Builder $h) => $h
                ->where('status', 'pending_head')
                ->whereHas('user', fn (Builder $u) => $u->where('department_id', $user->department_id))))
            ->when(in_array($role, ['security', 'chief'], true), fn (Builder $q) => $q->orWhere('status', 'pending_'.$role))
            ->when(self::isSecurityHead($user), fn (Builder $q) => $q->orWhere('status', 'pending_security_head'))
            ->orWhere(fn (Builder $a) => self::whereExecutor($a->where('status', 'approved'), $user)));
    }

    public function approve(User $actor, ?string $note = null): void
    {
        $stage = $this->stage();

        DB::transaction(fn () => $this->steps()->create([
            'user_id' => $actor->id, 'stage' => $stage, 'action' => 'approved', 'note' => $note,
        ]));

        $next = array_keys(self::STAGES)[array_search($stage, array_keys(self::STAGES), true) + 1] ?? null;
        $next ? $this->moveTo($next) : $this->finishApproval();
    }

    /** 3.5 Буцаах (Ерөнхий диспетчер бол татгалзах); үндэслэлийг бүртгэнэ */
    public function reject(User $actor, string $reason): void
    {
        $stage = $this->stage();

        DB::transaction(function () use ($actor, $reason, $stage) {
            $this->steps()->create(['user_id' => $actor->id, 'stage' => $stage, 'action' => 'rejected', 'note' => $reason]);
            $this->forceFill(['status' => $stage === 'chief' ? 'rejected' : 'returned'])->save();
        });

        $this->notify([$this->user], 'rejected');
    }

    /**
     * 3.3.6–3.3.7 Систем хариуцсан ажилтан зөвшөөрөгдсөн хүсэлтийн дагуу эрхийг үүсгэж/өөрчилж/түдгэлзүүлж/сэргээж/цуцлаад
     * гүйцэтгэлийг бүртгэнэ. Нууц үг системээр дамжихгүй.
     *
     * @param  array{exec_action: string, exec_result: string, exec_rights?: ?string, account_id?: ?string, executed_at: string, exec_note?: ?string, instructions?: ?string}  $data
     */
    public function execute(User $actor, array $data): void
    {
        $status = match (true) {
            $data['exec_result'] === 'impossible' => 'failed',
            $data['exec_action'] === 'suspended' => 'suspended',
            $data['exec_action'] === 'revoked' => 'revoked',
            default => 'granted',
        };

        DB::transaction(function () use ($actor, $data, $status) {
            $this->forceFill([
                'status' => $status,
                'exec_action' => $data['exec_action'],
                'exec_result' => $data['exec_result'],
                'exec_rights' => $data['exec_rights'] ?? null,
                'account_id' => $data['account_id'] ?? $this->account_id,
                'executed_at' => $data['executed_at'],
                'executed_by' => $actor->id,
                'exec_note' => $data['exec_note'] ?? null,
                'instructions' => $data['instructions'] ?? null,
                'granted_at' => $status === 'granted' ? now() : $this->granted_at,
                'revoked_at' => in_array($status, ['revoked', 'suspended'], true) ? now() : $this->revoked_at,
                'last_reviewed_at' => null,
                'password_reminded_at' => null,
            ])->save();
            $this->steps()->create([
                'user_id' => $actor->id,
                'action' => 'granted',
                'note' => self::EXEC_ACTIONS[$data['exec_action']].' · '.self::EXEC_RESULTS[$data['exec_result']]
                    .(filled($data['account_id'] ?? null) ? ' · ID: '.$data['account_id'] : ''),
            ]);
        });

        $this->notify([$this->user], $status === 'granted' ? 'granted' : 'executed');
    }

    /** 7. МАБ-ын инженер эрх идэвхтэй, зохистой ашиглагдаж байгааг шалгасан гэж тэмдэглэнэ */
    public function markReviewed(User $actor): void
    {
        DB::transaction(function () use ($actor) {
            $this->forceFill(['last_reviewed_at' => now()])->save();
            $this->steps()->create(['user_id' => $actor->id, 'action' => 'reviewed']);
        });
    }

    /** 7. Яаралтай эрхийн дараах хяналт (маягтын 7-р хэсэг) */
    public function postReview(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data) {
            $this->forceFill([
                'post_used' => $data['post_used'],
                'post_from' => $data['post_from'] ?? null,
                'post_to' => $data['post_to'] ?? null,
                'post_result' => $data['post_result'],
                'post_reviewed_at' => now(),
                'post_reviewed_by' => $actor->id,
            ])->save();
            $this->steps()->create(['user_id' => $actor->id, 'action' => 'post_reviewed', 'note' => self::POST_RESULTS[$data['post_result']]]);
        });
    }

    /**
     * 7, 8. Эрхийг цуцлах эсвэл түдгэлзүүлэх (МАБ-ын инженер, эсвэл ажлаас гарсан/шилжсэн, хугацаа дууссан үед автоматаар).
     * Хэрэглэгч болон систем хариуцсан ажилтанд (системээс хаахаар) мэдэгдэнэ. Сэргээхэд шинэ хүсэлт шаардана (8.6).
     */
    public function revoke(?User $actor, string $reason, string $action = 'revoked'): void
    {
        DB::transaction(function () use ($actor, $reason, $action) {
            $this->forceFill([
                'status' => $action,
                'revoked_at' => now(),
                'revoke_reason' => $reason,
            ])->save();
            $this->steps()->create(['user_id' => $actor?->id, 'action' => $action, 'note' => $reason]);
        });

        $this->notify([$this->user], $action);
        $this->notify($this->executors(), 'disable');
    }

    /** 6 сар тутам нууц үг солих сануулга */
    public function remindPassword(): void
    {
        DB::transaction(function () {
            $this->forceFill(['password_reminded_at' => now()])->save();
            $this->steps()->create(['action' => 'reminded', 'note' => 'Нууц үг солих сануулга илгээсэн.']);
        });

        $this->notify([$this->user], 'password');
    }

    /** Шат руу шилжүүлж батлагчдад мэдэгдэнэ. Хэрэгжүүлэгч олдохгүй алгасаж болох шатыг тэмдэглээд дараагийнх руу шилжүүлнэ. */
    private function moveTo(string $stage): void
    {
        $approvers = $this->approvers($stage);

        if ($approvers->isEmpty() && in_array($stage, self::SKIPPABLE, true)) {
            $why = match ($stage) {
                'head' => 'Илгээгчийн алба, хэлтэст дарга бүртгэлгүй',
                default => 'МАБ хариуцсан нэгжийн удирдлага бүртгэлгүй',
            };
            $this->steps()->create(['stage' => $stage, 'action' => 'skipped', 'note' => $why.' тул алгассан.']);
            $next = array_keys(self::STAGES)[array_search($stage, array_keys(self::STAGES), true) + 1];
            $this->moveTo($next);

            return;
        }

        $this->forceFill(['status' => 'pending_'.$stage])->save();
        $this->notify($approvers, 'pending');
    }

    /**
     * Шинээр томилогдсон (хэрэглэгч үүсгэсэн, албан тушаал/хэлтэс солигдсон) батлагчид өөрийн шатанд
     * аль хэдийн хүлээгдэж буй хүсэлтүүдийг мэдэгдэнэ. Нэг хүсэлтийг давхар мэдэгдэхгүй.
     */
    public static function notifyNewApprover(User $user): void
    {
        if ($user->is_active === false || ! $user->position_id) { // шинэ хэрэглэгчид is_active нь DB-ийн анхдагч (идэвхтэй)
            return;
        }

        $pending = self::where('status', 'like', 'pending_%')->where('user_id', '!=', $user->id)->get()
            ->filter(fn (self $r) => $r->approvers()->contains('id', $user->id));
        if ($pending->isEmpty()) {
            return;
        }

        $sent = $user->notifications()->where('type', AccessRequestUpdated::class)->get()
            ->map(fn ($n) => ($n->data['request_id'] ?? null).':'.($n->data['stage'] ?? ''))
            ->all();

        $pending->reject(fn (self $r) => in_array($r->id.':'.$r->stage(), $sent, true))
            ->each(fn (self $r) => $r->notify([$user], 'pending'));
    }

    /**
     * Гүйцэтгэгчид (системийн хариуцагч / систем хариуцсан ажилтан) батлагдаад гүйцэтгэл хүлээж буй
     * хүсэлтүүдийг мэдэгдэнэ: хожим томилогдсон, ангиллын хариуцагч солигдсон үед. Давхар мэдэгдэхгүй.
     */
    public static function notifyExecutor(User $user): void
    {
        if ($user->is_active === false) {
            return;
        }

        $waiting = self::where('status', 'approved')->where('user_id', '!=', $user->id)->get()
            ->filter(fn (self $r) => $r->executors()->contains('id', $user->id));
        if ($waiting->isEmpty()) {
            return;
        }

        $sent = $user->notifications()->where('type', AccessRequestUpdated::class)->get()
            ->filter(fn ($n) => ($n->data['event'] ?? null) === 'grant')
            ->pluck('data.request_id')
            ->all();

        $waiting->reject(fn (self $r) => in_array($r->id, $sent, true))
            ->each(fn (self $r) => $r->notify([$user], 'grant'));
    }

    /** Бүх шатанд батлагдсан: илгээгчид мэдэгдэж, систем хариуцсан ажилтнаар гүйцэтгүүлнэ */
    private function finishApproval(): void
    {
        $this->forceFill(['status' => 'approved'])->save();
        $this->notify([$this->user], 'approved');
        $this->notify($this->executors(), 'grant');
    }

    /** Системийн мэдэгдэл + мэйл (и-мэйлтэй бол). Илгээж чадаагүй ч үйлдлийг зогсоохгүй */
    private function notify(iterable $users, string $event): void
    {
        foreach ($users as $user) {
            if (! $user) {
                continue;
            }
            try {
                $user->notify(new AccessRequestUpdated($this, $event));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Эрхийн түвшин (Тохиргоо → Эрхийн түвшин) */
    public function accessType(): BelongsTo
    {
        return $this->belongsTo(AccessType::class);
    }

    /** Систем (Тохиргоо → Засвар ангилал) */
    public function systemCategory(): BelongsTo
    {
        return $this->belongsTo(RepairCategory::class, 'repair_category_id');
    }

    /** Хандах эрх хүссэн модулиуд (Тохиргоо → Системийн модуль) */
    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(SystemModule::class, 'access_request_module')->orderBy('system_modules.id');
    }

    /** «Бүлэг › модуль» хэлбэрийн нэрс */
    public function moduleNames(): array
    {
        return $this->modules->map(fn (SystemModule $m) => ($m->parent ? $m->parent->name.' › ' : '').$m->name)->all();
    }

    /** Хүсэлтийн төрөл (Тохиргоо → Хүсэлтийн төрөл) */
    public function requestType(): BelongsTo
    {
        return $this->belongsTo(AccessRequestType::class, 'request_type_id');
    }

    public function requestTypeLabel(): string
    {
        return $this->requestType?->name ?? '—';
    }

    /** Хандах эрхийн түвшин; «Бусад» бол тайлбартай */
    public function accessTypeLabel(): string
    {
        return filled($this->access_other) ? 'Бусад: '.$this->access_other : ($this->accessType?->name ?? '—');
    }

    public function termLabel(): string
    {
        return self::TERMS[$this->term] ?? '—';
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? '—';
    }

    public function networkLabel(): string
    {
        return $this->network === 'other' ? 'Бусад: '.$this->network_other : (self::NETWORKS[$this->network] ?? '—');
    }

    /** Хүсэлтийн төрлөөс гүйцэтгэлийн анхдагч үйлдэл */
    public function defaultExecAction(): string
    {
        return self::ACTION_DEFAULTS[$this->requestType?->action] ?? 'created';
    }

    public function periodLabel(): string
    {
        return $this->starts_on->format('Y-m-d H:i').' — '.($this->ends_on?->format('Y-m-d H:i') ?? 'Байнгын');
    }
}
