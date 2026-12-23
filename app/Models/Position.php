<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    /** МАБ-ын хандах эрхийн хүсэлтийг батлах үүрэг */
    public const ACCESS_ROLES = [
        'head' => 'Албаны дарга (өөрийн хэлтсийн хүсэлтийг батална)',
        'security' => 'МАБ-ын инженер (аюулгүй байдлын хяналт, тогтмол хяналт)',
        'security_head' => 'МАБ хариуцсан нэгжийн удирдлага (хандах эрхийг зөвшөөрнө; томилоогүй бол МАБ-ын инженерийн нэгжийн дарга)',
        'chief' => 'Ерөнхий диспетчер (хандах эрхийг эцэслэн батална)',
        'system' => 'Систем хариуцсан ажилтан (эрх үүсгэж, гүйцэтгэлийг бүртгэнэ; камерын бичлэг шүүнэ)',
        'director' => 'Гүйцэтгэх захирал (камерын бичлэг шүүх хүсэлтийг зөвшөөрнө)',
        'it' => 'Мэдээлэл технологи хариуцсан инженер (хөрөнгийн бүртгэл хөтөлнө)',
    ];

    protected $fillable = ['department_id', 'name', 'access_role', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getAccessRoleLabelAttribute(): ?string
    {
        return $this->access_role ? explode(' (', self::ACCESS_ROLES[$this->access_role] ?? $this->access_role)[0] : null;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
