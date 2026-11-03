@extends('layouts.app')

@section('title', 'МАБ · Камерын бичлэг')

@section('page-styles')
    .tabs { display: flex; gap: 4px; border-bottom: 1px solid #e3e9f1; margin-top: 16px; overflow-x: auto; }
    .tab {
        display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; font-size: 14px; font-weight: 600;
        color: var(--muted); text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -1px; white-space: nowrap;
    }
    .tab:hover { color: var(--navy); }
    .tab.active { color: var(--primary); border-bottom-color: var(--primary); }
    .tab-count { font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px; background: #eef1f4; color: var(--muted); }
    .tab.active .tab-count { background: #e8f0fe; color: var(--primary); }
    .tab-count.alert { background: #fdecea; color: var(--danger); }

    .table-wrap { overflow-x: auto; margin-top: 16px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e8edf3; vertical-align: top; }
    th { color: var(--table-head); font-weight: 700; font-size: 12px; white-space: nowrap; background: var(--th-bg); }
    tr[data-href] { cursor: pointer; }
    tr[data-href]:hover td { background: #f8fafc; }
    .num { font-weight: 700; color: var(--primary); text-decoration: none; white-space: nowrap; }
    .sub { display: block; font-size: 12px; color: var(--muted); margin-top: 2px; }
    .nowrap { white-space: nowrap; }
    .st { display: inline-block; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: #eef2f7; color: var(--navy); white-space: nowrap; }
    .st-pending { background: #fff7e6; color: #b45309; }
    .st-approved { background: #e8f0fe; color: var(--primary); }
    .st-completed { background: #e7f5ec; color: var(--excel); }
    .st-rejected { background: var(--danger-bg); color: var(--danger); }
    .empty { text-align: center; padding: 40px 16px; color: var(--muted); }
@endsection

@section('page')
@php
    $tabs = ['awaiting' => ['Шийдвэрлэх', $awaitingCount], 'mine' => ['Миний хүсэлт', $mineCount], 'all' => ['Бүгд', $allCount]];
    if ($awaitingCount === 0 && $allCount === $mineCount) {
        $tabs = ['mine' => $tabs['mine']];
    }
@endphp

<a href="{{ route('access-requests.index') }}" class="back" style="display:inline-block;font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px">← МАБ</a>

<div class="panel">
    <div class="panel-head">
        <div>
            <h1>МАБ · Хяналтын камерын бичлэг шүүх хүсэлт</h1>
            <p>Хүсэлт гаргах → Гүйцэтгэх захирал зөвшөөрнө → МТТ-ийн системийн админ инженер бичлэг шүүж, мэдээлэл олгоно.</p>
        </div>
        <div class="toolbar">
            @if (\App\Models\CameraRequest::isOfficer(auth()->user()))
                <a href="{{ route('camera-requests.report') }}" class="btn btn-ghost">Тайлан</a>
            @endif
            <a href="{{ route('camera-requests.create') }}" class="btn">+ Бичлэг шүүх хүсэлт</a>
        </div>
    </div>

    @if (count($tabs) > 1)
        <nav class="tabs" aria-label="Хүсэлт шүүх">
            @foreach ($tabs as $key => [$label, $count])
                <a href="{{ route('camera-requests.index', ['tab' => $key]) }}" class="tab {{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="tab-count {{ $key === 'awaiting' && $count > 0 ? 'alert' : '' }}">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Дугаар</th>
                    <th>Хүсэлт гаргасан</th>
                    <th>Байршил, камер</th>
                    <th>Бичлэгийн хугацаа</th>
                    <th>Хүсэж буй</th>
                    <th>Төлөв</th>
                    <th>Илгээсэн</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests as $r)
                    <tr data-href="{{ route('camera-requests.show', $r) }}">
                        <td><a href="{{ route('camera-requests.show', $r) }}" class="num">{{ $r->number }}</a></td>
                        <td>{{ $r->user?->name ?? '—' }}<span class="sub">{{ $r->department }}</span></td>
                        <td>{{ $r->locationLabel() }}</td>
                        <td class="nowrap">{{ $r->intervalLabel() }}</td>
                        <td>{{ $r->wantsLabel() }}</td>
                        <td><span class="st st-{{ $r->status }}">{{ $r->statusLabel() }}</span></td>
                        <td class="nowrap">{{ $r->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">
                        {{ $tab === 'awaiting' ? 'Танд шийдвэрлэх хүсэлт алга.' : 'Хүсэлт алга.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $requests->links('pagination::simple-default') }}</div>
</div>

<script>
    document.querySelectorAll('tr[data-href]').forEach((tr) => tr.addEventListener('click', (e) => {
        if (!e.target.closest('a')) location.href = tr.dataset.href;
    }));
</script>
@endsection
