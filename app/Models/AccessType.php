<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// МАБ-ын хандах эрхийн түвшин (журмын 2.2.1: Ерөнхий, Хязгаарлагдмал, Админ, Давуу).
// privileged — админ/давуу эрх: нэмэлт мэдээлэл шаардаж, улирал тутам хянана.
class AccessType extends Model
{
    protected $fillable = ['name', 'description', 'privileged', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'privileged' => 'boolean'];
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class);
    }
}
