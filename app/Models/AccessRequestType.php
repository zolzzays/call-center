<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// МАБ-ын хүсэлтийн төрөл (Шинэ, Өөрчлөх, Түдгэлзүүлэх, Сэргээх, Цуцлах).
// action — гүйцэтгэлийн анхдагч үйлдэл (AccessRequest::ACTION_DEFAULTS).
class AccessRequestType extends Model
{
    public const ACTIONS = ['new' => 'Шинэ эрх үүсгэх', 'change' => 'Өөрчлөх', 'suspend' => 'Түдгэлзүүлэх', 'restore' => 'Сэргээх', 'revoke' => 'Цуцлах'];

    protected $fillable = ['name', 'description', 'action', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Тохиргооны жагсаалтад харуулах үйлдлийн нэр */
    public function getActionLabelAttribute(): ?string
    {
        return self::ACTIONS[$this->action] ?? null;
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class, 'request_type_id');
    }
}
