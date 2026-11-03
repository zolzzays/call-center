@extends('layouts.app')

@section('title', 'Камерын бичлэгийн тайлан')

@section('page-styles')
    .filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-top: 16px; }
    .filters .field { margin: 0; }
    .filters .input { min-width: 160px; }
    .stats { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
    .stat { padding: 10px 16px; border-radius: 10px; background: #f6f8fb; font-size: 13px; color: var(--muted); }
    .stat strong { display: block; font-size: 20px; color: var(--navy); }
    .table-wrap { overflow-x: auto; margin-top: 16px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 8px 10px; border: 1px solid #e3e9f1; vertical-align: top; }
    th { color: var(--table-head); font-weight: 700; font-size: 12px; background: var(--th-bg); }
    th small { display: block; font-weight: 500; color: var(--muted); }
    .num { font-weight: 700; color: var(--primary); text-decoration: none; white-space: nowrap; }
    .nowrap { white-space: nowrap; }
    .clip { max-width: 260px; white-space: pre-wrap; word-break: break-word; }
    .empty { text-align: center; padding: 40px 16px; color: var(--muted); }
    .print-head { display: none; }
    @media print {
        @page { size: A4 landscape; margin: 12mm; }
        .sidebar, .topbar, .no-print { display: none !important; }
        .panel { box-shadow: none; border: 0; padding: 0; }
        .print-head { display: block; text-align: center; font-weight: 700; margin-bottom: 8px; }
        table { font-size: 11px; }
    }
@endsection

@section('page')
<a href="{{ route('camera-requests.index') }}" class="no-print" style="display:inline-block;font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px">← Камерын бичлэгийн хүсэлтүүд</a>

<div class="panel">
    <div class="print-head">ХЯНАЛТЫН КАМЕРЫН БИЧЛЭГ ШҮҮХ ХҮСЭЛТИЙН ТАЙЛАН<br>{{ $from->format('Y-m-d') }} — {{ $to->format('Y-m-d') }}</div>

    <div class="panel-head no-print">
        <div>
            <h1>Камерын бичлэг шүүх хүсэлтийн тайлан</h1>
            <p>{{ $from->format('Y-m-d') }} — {{ $to->format('Y-m-d') }} хооронд гаргасан хүсэлтүүд, маягтын 10 үзүүлэлтээр.</p>
        </div>
        <div class="toolbar">
            <button type="button" class="btn btn-ghost" onclick="window.print()">Хэвлэх</button>
        </div>
    </div>

    <form method="GET" class="filters no-print">
        <div class="field">
            <label for="from">Эхлэх</label>
            <input id="from" name="from" type="date" class="input" value="{{ $from->format('Y-m-d') }}">
        </div>
        <div class="field">
            <label for="to">Дуусах</label>
            <input id="to" name="to" type="date" class="input" value="{{ $to->format('Y-m-d') }}">
        </div>
        <div class="field">
            <label for="status">Төлөв</label>
            <select id="status" name="status" class="input">
                <option value="">Бүгд</option>
                @foreach (\App\Models\CameraRequest::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Шүүх</button>
    </form>

    <div class="stats">
        <div class="stat"><strong>{{ $rows->count() }}</strong>Нийт</div>
        @foreach (\App\Models\CameraRequest::STATUSES as $key => $label)
            <div class="stat"><strong>{{ $counts[$key] }}</strong>{{ $label }}</div>
        @endforeach
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>№</th>
                    <th>1. Хүсэлт гаргасан нэгж, ажилтан</th>
                    <th>2. Огноо</th>
                    <th>3. Байршил, камер</th>
                    <th>4. Бичлэгийн огноо, интервал</th>
                    <th>5. Үндэслэл, зорилго</th>
                    <th>6. Хүсэж буй мэдээлэл</th>
                    <th>7. Шийдвэр</th>
                    <th>8. Зөвшөөрөл олгосон</th>
                    <th>9. Бичлэг шүүсэн ажилтан</th>
                    <th>10. Гүйцэтгэлийн тэмдэглэл, огноо</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td><a href="{{ route('camera-requests.show', $r) }}" class="num">{{ $r->number }}</a></td>
                        <td>{{ $r->requesterLabel() }}</td>
                        <td class="nowrap">{{ $r->created_at->format('Y-m-d') }}</td>
                        <td>{{ $r->locationLabel() }}</td>
                        <td class="nowrap">{{ $r->intervalLabel() }}</td>
                        <td class="clip">{{ $r->purpose }}</td>
                        <td>{{ $r->wantsLabel() }}</td>
                        <td>{{ $r->status === 'pending' ? 'Хүлээгдэж байна' : $r->decisionLabel() }}</td>
                        <td>{{ $r->decider ? trim(($r->decider->position?->name ? $r->decider->position->name.', ' : '').$r->decider->name) : '—' }}</td>
                        <td>{{ $r->executor?->name ?? '—' }}</td>
                        <td class="clip">@if ($r->executed_on){{ $r->execution_note }} ({{ $r->executed_on->format('Y-m-d') }})@else—@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="empty">Энэ хугацаанд хүсэлт алга.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
