<?php

namespace App\Models;

use App\Notifications\CameraRequestUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * МАБ · Хяналтын камерын бичлэг шүүх хүсэлт:
 * 1. Хүсэлт гаргах → 2. Зөвхөн Гүйцэтгэх захирал зөвшөөрөх/татгалзах
 * → 3. МТТ-ийн системийн админ инженерт шийдвэрийг мэдэгдэнэ; зөвшөөрсөн бол бичлэг шүүж гүйцэтгэлийг тэмдэглэнэ.
 */
class CameraRequest extends Model
{
    public const STATUSES = [
        'pending' => 'Шийдвэр хүлээж байна',
        'approved' => 'Зөвшөөрсөн · бичлэг шүүнэ',
        'rejected' => 'Татгалзсан',
        'completed' => 'Гүйцэтгэсэн',
    ];

    protected $fillable = ['placement', 'floor', 'location', 'camera_no', 'footage_from', 'footage_to', 'purpose', 'wants_copy', 'wants_review'];

    protected function casts(): array
    {
        return [
            'footage_from' => 'datetime',
            'footage_to' => 'datetime',
            'wants_copy' => 'boolean',
            'wants_review' => 'boolean',
            'decided_at' => 'datetime',
            'executed_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    /** Дугаар олгож бүртгээд шийдвэр гаргагчдад мэдэгдэнэ */
    public static function submit(User $user, array $data): self
    {
        $request = DB::transaction(function () use ($user, $data) {
            $prefix = 'КБ-'.now()->format('Y').'-';
            $last = static::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $request = new static($data);
            $request->forceFill([
                'number' => $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'department' => $user->department?->name,
                'status' => 'pending',
            ])->save();

            return $request;
        });

        $request->notify(self::deciders(), 'pending');

        return $request;
    }

    /** Зөвшөөрөл олгох албан тушаалтан: зөвхөн Гүйцэтгэх захирал */
    public static function deciders(): Collection
    {
        return AccessRequest::staff('director');
    }

    /** Шинээр томилогдсон Гүйцэтгэх захиралд шийдвэр хүлээж буй хүсэлтүүдийг мэдэгдэнэ (давхардуулахгүй) */
    public static function notifyNewDecider(User $user): void
    {
        if ($user->is_active === false || ! self::canDecide($user)) {
            return;
        }

        $sent = $user->notifications()->where('type', CameraRequestUpdated::class)->get()
            ->filter(fn ($n) => ($n->data['event'] ?? null) === 'pending')
            ->pluck('data.request_id')
            ->all();

        self::where('status', 'pending')->where('user_id', '!=', $user->id)->whereNotIn('id', $sent)->get()
            ->each(fn (self $r) => $r->notify([$user], 'pending'));
    }

    /** Шинээр томилогдсон системийн админ инженерт зөвшөөрөгдөөд бичлэг шүүх хүлээж буй хүсэлтүүдийг мэдэгдэнэ */
    public static function notifyNewExecutor(User $user): void
    {
        if ($user->is_active === false || $user->position?->access_role !== 'system') {
            return;
        }

        $sent = $user->notifications()->where('type', CameraRequestUpdated::class)->get()
            ->filter(fn ($n) => ($n->data['event'] ?? null) === 'execute')
            ->pluck('data.request_id')
            ->all();

        self::where('status', 'approved')->where('user_id', '!=', $user->id)->whereNotIn('id', $sent)->get()
            ->each(fn (self $r) => $r->notify([$user], 'execute'));
    }

    public static function canDecide(User $user): bool
    {
        return $user->position?->access_role === 'director';
    }

    /** Бичлэг шүүж, мэдээлэл олгох гүйцэтгэгч: МТТ-ийн системийн админ инженер */
    public static function executors(): Collection
    {
        return AccessRequest::staff('system');
    }

    public static function canExecute(User $user): bool
    {
        return $user->isAdmin() || $user->position?->access_role === 'system';
    }

    /** Тайлан, бүх хүсэлтийг харах: админ, Гүйцэтгэх захирал, системийн админ, МАБ инженер */
    public static function isOfficer(User $user): bool
    {
        return $user->isAdmin() || in_array($user->position?->access_role, ['director', 'system', 'security'], true);
    }

    public function canBeDecidedBy(User $user): bool
    {
        return $this->status === 'pending' && $user->id !== $this->user_id && self::canDecide($user);
    }

    public function canBeExecutedBy(User $user): bool
    {
        return $this->status === 'approved' && self::canExecute($user);
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id || self::isOfficer($user);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return self::isOfficer($user) ? $query : $query->where('user_id', $user->id);
    }

    /** Тухайн хэрэглэгчийн шийдвэрлэх эсвэл гүйцэтгэх ёстой хүсэлтүүд */
    public function scopeAwaiting(Builder $query, User $user): Builder
    {
        $decide = self::canDecide($user);
        $execute = self::canExecute($user);

        if (! $decide && ! $execute) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $q) => $q
            ->when($decide, fn (Builder $q) => $q->orWhere(fn (Builder $p) => $p->where('status', 'pending')->where('user_id', '!=', $user->id)))
            ->when($execute, fn (Builder $q) => $q->orWhere('status', 'approved')));
    }

    /** 7–8. Шийдвэр: хүсэгч болон гүйцэтгэгч (системийн админ инженер)-д зөвшөөрсөн/татгалзсаныг мэдэгдэнэ */
    public function decide(User $actor, bool $approved, ?string $note = null): void
    {
        $this->forceFill([
            'status' => $approved ? 'approved' : 'rejected',
            'decided_by' => $actor->id,
            'decided_at' => now(),
            'decision_note' => $note,
        ])->save();

        $this->notify([$this->user], $approved ? 'approved' : 'rejected');
        $this->notify(self::executors(), $approved ? 'execute' : 'rejected_info');
    }

    /** 9–10. Бичлэг шүүсэн ажилтан, гүйцэтгэлийн тэмдэглэл, огноо */
    public function complete(User $actor, string $note, string $executedOn): void
    {
        $this->forceFill([
            'status' => 'completed',
            'executed_by' => $actor->id,
            'executed_on' => $executedOn,
            'execution_note' => $note,
        ])->save();

        $this->notify([$this->user], 'completed');
    }

    /** Системийн мэдэгдэл + мэйл (и-мэйлтэй бол). Илгээж чадаагүй ч үйлдлийг зогсоохгүй */
    private function notify(iterable $users, string $event): void
    {
        foreach ($users as $user) {
            if (! $user) {
                continue;
            }
            try {
                $user->notify(new CameraRequestUpdated($this, $event));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** 1. Хүсэлт гаргасан нэгж, ажилтан */
    public function requesterLabel(): string
    {
        return trim(($this->department ? $this->department.', ' : '').($this->user?->name ?? ''), ', ');
    }

    /** 3. Байршил, камерын дугаар */
    public function locationLabel(): string
    {
        return ($this->floor ? $this->floor.' · ' : '').$this->location.($this->camera_no ? ' · камер '.$this->camera_no : '');
    }

    /** Байрлалын камерууд: дугаар → [floor, name] (config/cameras.php) */
    public static function cameras(string $placement): array
    {
        return config("cameras.cameras.{$placement}", []);
    }

    /** 4. Бичлэгийн огноо, цагийн интервал */
    public function intervalLabel(): string
    {
        return $this->footage_from->isSameDay($this->footage_to)
            ? $this->footage_from->format('Y-m-d H:i').' – '.$this->footage_to->format('H:i')
            : $this->footage_from->format('Y-m-d H:i').' – '.$this->footage_to->format('Y-m-d H:i');
    }

    /** 6. Хүсэж буй мэдээлэл */
    public function wantsLabel(): string
    {
        return implode(', ', array_filter([$this->wants_copy ? 'Хуулбар авах' : null, $this->wants_review ? 'Шалгуулах' : null]));
    }

    /** 7. Шийдвэр */
    public function decisionLabel(): string
    {
        return match (true) {
            $this->status === 'rejected' => 'Татгалзсан',
            in_array($this->status, ['approved', 'completed'], true) => 'Зөвшөөрсөн',
            default => '—',
        };
    }
}
