<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairCategory extends Model
{
    protected $fillable = ['repair_type_id', 'assignee_id', 'co_assignee_id', 'owner_id', 'name', 'description', 'is_active'];

    /** Хариуцагч солигдоход тухайн системийн гүйцэтгэл хүлээж буй хандах эрхийн хүсэлтийг шинэ хариуцагчид мэдэгдэнэ */
    protected static function booted(): void
    {
        static::saved(function (RepairCategory $category) {
            if ($category->wasChanged(['assignee_id', 'co_assignee_id'])) {
                $category->unsetRelations();
                foreach (array_filter([$category->assignee, $category->coAssignee]) as $user) {
                    rescue(fn () => AccessRequest::notifyExecutor($user));
                }
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function modules(): HasMany
    {
        return $this->hasMany(SystemModule::class);
    }

    public function repairType(): BelongsTo
    {
        return $this->belongsTo(RepairType::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    // Системийн эзэмшигч: МАБ-ын хандах эрхийн хүсэлтийн эрхийн хүрээ, түвшинг хянаж зөвшөөрнө (журмын 3.3.3)
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // Хамтран гүйцэтгэгч: ангиллын хүсэлтийг үндсэн гүйцэтгэгчтэй хамт хариуцна
    public function coAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'co_assignee_id');
    }
}
