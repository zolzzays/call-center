<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// МАБ хүсэлтийн явц: илгээсэн, шат бүрийн шийдвэр, гүйцэтгэл, хяналт (3.7 — хэрэгжилтийн түүх)
class AccessRequestStep extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'submitted' => 'Илгээсэн',
        'approved' => 'Зөвшөөрсөн',
        'rejected' => 'Буцаасан',
        'skipped' => 'Алгассан',
        'granted' => 'Систем хариуцсан ажилтан гүйцэтгэсэн',
        'reviewed' => 'МАБ-ын инженер хянасан',
        'post_reviewed' => 'МАБ-ын дараах хяналт',
        'reminded' => 'Нууц үг солих сануулга',
        'suspended' => 'Эрх түдгэлзүүлсэн',
        'revoked' => 'Эрх цуцалсан',
        'expired' => 'Хугацаа дууссан',
    ];

    protected $fillable = ['user_id', 'stage', 'action', 'note'];

    public function accessRequest(): BelongsTo
    {
        return $this->belongsTo(AccessRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** «МАБ-ын инженер · Нийцсэн», «Ерөнхий диспетчер · Баталсан» г.м. */
    public function label(): string
    {
        // Маягтаас хасагдсан хуучин шат (системийн эзэмшигч) түүхэнд нэрээрээ үлдэнэ
        if ($this->stage === 'owner') {
            return 'Системийн эзэмшигч · '.(self::ACTIONS[$this->action] ?? $this->action);
        }
        if (! $this->stage || ! isset(AccessRequest::STAGES[$this->stage])) {
            return self::ACTIONS[$this->action] ?? $this->action;
        }

        $action = match ($this->action) {
            'approved' => AccessRequest::DECISIONS[$this->stage][0],
            'rejected' => AccessRequest::DECISIONS[$this->stage][1],
            default => self::ACTIONS[$this->action] ?? $this->action,
        };

        return AccessRequest::STAGES[$this->stage].' · '.$action;
    }
}
