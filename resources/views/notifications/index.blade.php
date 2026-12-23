@extends('layouts.app')

@section('title', 'Мэдэгдэл')

@section('page-styles')
    .ntf-page .ntf-item { padding: 14px 16px; border-bottom: 1px solid #e8edf3; }
    .ntf-page .ntf-item:last-child { border-bottom: 0; }
    .ntf-page .ntf-body { -webkit-line-clamp: unset; display: block; }
    .pager { margin-top: 16px; }
@endsection

@section('page')
<div class="panel">
    <div class="panel-head">
        <div>
            <h1>Мэдэгдэл</h1>
            <p>Танд ирсэн хүсэлт, шийдвэр, гүйцэтгэлийн мэдэгдлүүд. Дээр нь дарж хүсэлтийг нээнэ.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}" class="toolbar">
                @csrf
                <button type="submit" class="btn btn-ghost">Бүгдийг уншсан болгох</button>
            </form>
        @endif
    </div>

    <div class="ntf-page" style="margin-top:16px">
        @include('notifications._list', ['items' => $notifications])
    </div>

    <div class="pager">{{ $notifications->links() }}</div>
</div>
@endsection
