@php
    $kinds = ['access' => 'Хандах эрх', 'camera' => 'Камерын бичлэг', 'ticket' => 'Дуудлага'];
@endphp
@forelse ($items as $n)
    <a href="{{ route('notifications.open', $n->id) }}" class="ntf-item {{ $n->read_at ? '' : 'unread' }}">
        <span class="ntf-dot ntf-{{ $n->data['kind'] ?? 'other' }}" aria-hidden="true"></span>
        <span class="ntf-text">
            <strong>{{ $n->data['title'] ?? 'Мэдэгдэл' }}</strong>
            @if (! empty($n->data['body'])) <span class="ntf-body">{{ $n->data['body'] }}</span> @endif
            <small>{{ $kinds[$n->data['kind'] ?? ''] ?? 'Мэдэгдэл' }} · {{ $n->created_at->format('Y-m-d H:i') }}</small>
        </span>
    </a>
@empty
    <div class="ntf-empty">Мэдэгдэл алга.</div>
@endforelse
