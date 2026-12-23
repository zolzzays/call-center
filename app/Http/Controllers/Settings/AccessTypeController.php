<?php

namespace App\Http\Controllers\Settings;

use App\Models\AccessType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** МАБ-ын хандах эрхийн хүсэлтэд сонгох эрхийн түвшин (журмын 2.2.1) */
class AccessTypeController extends LookupController
{
    protected function model(): string
    {
        return AccessType::class;
    }

    protected function routePrefix(): string
    {
        return 'settings.access-types';
    }

    protected function labels(): array
    {
        return ['title' => 'Хандах эрхийн түвшин', 'singular' => 'Эрхийн түвшин'];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Нэр', 'type' => 'text', 'list' => true],
            'description' => ['label' => 'Тайлбар', 'type' => 'textarea', 'list' => true],
            'privileged' => [
                'label' => 'Админ / давуу эрх',
                'type' => 'checkbox',
                'list' => true,
                'hint' => 'Сонговол хүсэлтэд админ эрхийн нэмэлт мэдээлэл шаардаж, улирал тутам хянана (журмын 4, 7.2.2).',
            ],
            'is_active' => ['label' => 'Идэвхтэй', 'type' => 'checkbox', 'list' => true],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('access_types', 'name')->ignore($item)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function query(): Builder
    {
        return AccessType::withCount('accessRequests');
    }

    protected function extraColumns(): array
    {
        return ['access_requests_count' => 'Хүсэлт'];
    }

    protected function deleteBlockedReason(Model $item): ?string
    {
        return $item->accessRequests()->exists()
            ? 'Энэ эрхийн түвшнээр хүсэлт бүртгэлтэй тул устгах боломжгүй. Идэвхгүй болгож болно.'
            : null;
    }
}
