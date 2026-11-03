@extends('layouts.app')

@section('title', 'Хүсэлтийн тайлан')

@section('page-styles')
    .filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-top: 16px; }
    .filters .field { margin: 0; }
    .filters .input { min-width: 150px; }
    .quick { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .quick a { font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 999px; background: #eef2f7; color: var(--navy); text-decoration: none; }
    .quick a.active, .quick a:hover { background: var(--primary); color: #fff; }

    .stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; margin-top: 16px; }
    .stat { padding: 12px 14px; border-radius: 10px; background: #f6f8fb; font-size: 12px; color: var(--muted); }
    .stat strong { display: block; font-size: 22px; color: var(--navy); line-height: 1.2; }
    .stat.ok strong { color: var(--excel); }

    .section { margin-top: 20px; }
    .section h2 { font-size: 15px; margin: 0 0 10px; color: var(--navy); }
    .groups { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 460px), 1fr)); gap: 20px; }
    .table-wrap { overflow-x: auto; }
    table.rep { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.rep th, table.rep td { text-align: left; padding: 7px 10px; border: 1px solid #e3e9f1; vertical-align: top; }
    table.rep th { color: var(--table-head); font-weight: 700; font-size: 12px; background: var(--th-bg); white-space: nowrap; }
    table.rep td.n, table.rep th.n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.rep tfoot td { font-weight: 700; background: #f8fafc; }
    .num { font-weight: 700; color: var(--primary); text-decoration: none; white-space: nowrap; }
    .clip { max-width: 320px; white-space: pre-wrap; word-break: break-word; }
    .nowrap { white-space: nowrap; }
    .bar { height: 6px; border-radius: 3px; background: var(--primary); opacity: .75; margin-top: 4px; }
    .empty { text-align: center; padding: 30px 16px; color: var(--muted); }
    .print-head { display: none; }

    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .sidebar, .topbar, .no-print { display: none !important; }
        .panel { box-shadow: none; border: 0; padding: 0; }
        .print-head { display: block; text-align: center; font-weight: 700; margin-bottom: 8px; }
        .groups { grid-template-columns: 1fr 1fr; }
        table.rep { font-size: 10px; }
        .section { break-inside: avoid; }
        .section.list { break-inside: auto; }
    }
@endsection

@section('page')
@use('App\Http\Controllers\TicketReportController')
@php
    $range = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    $query = array_filter($range + $filters);
    $s = $summary;
@endphp

<div class="panel">
    <div class="print-head">ХҮСЭЛТИЙН ТАЙЛАН<br>{{ $from->format('Y-m-d') }} — {{ $to->format('Y-m-d') }}</div>

    <div class="panel-head no-print">
        <div>
            <h1>Хүсэлтийн тайлан</h1>
            <p>{{ $isAdmin ? 'Бүх хүсэлт' : 'Танд ирсэн хүсэлтүүд' }} · {{ $from->format('Y-m-d') }} — {{ $to->format('Y-m-d') }} хооронд ирсэн</p>
        </div>
        <div class="toolbar">
            <button type="button" class="btn btn-ghost" onclick="window.print()">Хэвлэх</button>
            <a href="{{ route('reports.tickets.export', $query) }}" class="btn">Excel татах</a>
        </div>
    </div>

    <form method="GET" class="filters no-print">
        <div class="field">
            <label for="from">Эхлэх</label>
            <input id="from" name="from" type="date" class="input" value="{{ $range['from'] }}">
        </div>
        <div class="field">
            <label for="to">Дуусах</label>
            <input id="to" name="to" type="date" class="input" value="{{ $range['to'] }}">
        </div>
        <div class="field">
            <label for="repair_type_id">Ангилал</label>
            <select id="repair_type_id" name="repair_type_id" class="input">
                <option value="">Бүгд</option>
                @foreach ($repairTypes as $id => $name)
                    <option value="{{ $id }}" @selected($filters['repair_type_id'] === $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        @if ($isAdmin)
            <div class="field">
                <label for="assignee_id">Гүйцэтгэгч</label>
                <select id="assignee_id" name="assignee_id" class="input">
                    <option value="">Бүгд</option>
                    @foreach ($assigneeOptions as $id => $name)
                        <option value="{{ $id }}" @selected($filters['assignee_id'] === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="field">
            <label for="status">Төлөв</label>
            <select id="status" name="status" class="input">
                <option value="">Бүгд</option>
                @foreach (\App\Models\Ticket::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Шүүх</button>
    </form>
    <nav class="quick no-print" aria-label="Хугацаа сонгох">
        @foreach ($quick as $label => [$qFrom, $qTo])
            @php $active = $qFrom->isSameDay($from) && $qTo->isSameDay($to); @endphp
            <a href="{{ route('reports.tickets', array_filter(['from' => $qFrom->format('Y-m-d'), 'to' => $qTo->format('Y-m-d')] + $filters)) }}" class="{{ $active ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Нэгтгэл --}}
    <div class="stats">
        <div class="stat"><strong>{{ $s['total'] }}</strong>Нийт ирсэн</div>
        <div class="stat ok"><strong>{{ $s['closed'] }}</strong>Хаасан</div>
        <div class="stat"><strong>{{ $s['open'] }}</strong>Шийдвэрлэж байгаа</div>
        <div class="stat"><strong>{{ $s['new'] }}</strong>Хуваарилаагүй</div>
        <div class="stat"><strong>{{ $s['postponed'] }}</strong>Хойшлуулсан</div>
        <div class="stat"><strong>{{ $s['returned'] }}</strong>Буцаасан</div>
        <div class="stat"><strong>{{ $s['rate'] }}%</strong>Хаалтын хувь</div>
    </div>

    {{-- Гүйцэтгэгчийн гүйцэтгэл --}}
    <div class="section">
        <h2>Гүйцэтгэгчийн гүйцэтгэл</h2>
        <div class="table-wrap">
            <table class="rep">
                <thead>
                    <tr>
                        <th>Гүйцэтгэгч</th><th class="n">Ирсэн</th><th class="n">Хаасан</th><th class="n">Шийдвэрлэж байгаа</th>
                        <th class="n">Хойшлуулсан</th><th class="n">Буцаасан</th>
                        <th class="n">Хаалтын хувь</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignees as $a)
                        <tr>
                            <td>{{ $a['name'] }}</td>
                            <td class="n">{{ $a['total'] }}</td>
                            <td class="n">{{ $a['closed'] }}</td>
                            <td class="n">{{ $a['open'] }}</td>
                            <td class="n">{{ $a['postponed'] }}</td>
                            <td class="n">{{ $a['returned'] }}</td>
                            <td class="n">{{ $a['rate'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Энэ хугацаанд хүсэлт алга.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="field-hint">Хамтран гүйцэтгэгчтэй хүсэлт хоёр гүйцэтгэгчид хоёуланд нь тоологдоно.</p>
    </div>

    {{-- Нэгтгэл: ангилал, систем, алба хэлтэс, төрөл, яаралтай байдал --}}
    <div class="groups">
        @foreach ($groups as $group)
            <div class="section">
                <h2>{{ $group['heading'] }}</h2>
                <div class="table-wrap">
                    <table class="rep">
                        <thead>
                            <tr><th>{{ $group['title'] }}</th><th class="n">Нийт</th><th class="n">Хаасан</th><th class="n">Нээлттэй</th><th class="n">Хувь</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($group['rows'] as $r)
                                <tr>
                                    <td>{{ $r['label'] }}<div class="bar" style="width: {{ $r['share'] }}%"></div></td>
                                    <td class="n">{{ $r['total'] }}</td>
                                    <td class="n">{{ $r['closed'] }}</td>
                                    <td class="n">{{ $r['open'] }}</td>
                                    <td class="n">{{ $r['share'] }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty">Мэдээлэл алга.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($group['rows'])
                            <tfoot><tr><td>Нийт</td><td class="n">{{ $s['total'] }}</td><td class="n">{{ $s['closed'] }}</td><td class="n">{{ $s['total'] - $s['closed'] }}</td><td class="n">100%</td></tr></tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Дэлгэрэнгүй жагсаалт --}}
    <div class="section list">
        <h2>Дэлгэрэнгүй жагсаалт ({{ $tickets->count() }})</h2>
        <div class="table-wrap">
            <table class="rep">
                <thead>
                    <tr>
                        <th>Дугаар</th><th>Ирсэн</th><th>Хүсэгч</th><th>Ангилал / систем</th><th>Яаралтай</th>
                        <th>Тайлбар</th><th>Гүйцэтгэгч</th><th>Төлөв</th><th>Хаасан</th><th class="n">Хугацаа</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $t)
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}" class="num">{{ $t->number }}</a></td>
                            <td class="nowrap">{{ $t->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $t->user?->name }}<div class="field-hint" style="margin:0">{{ $departments[$t->user?->department_id] ?? '' }}</div></td>
                            <td>{{ $t->repairType?->name }}@if ($t->repairCategory)<div class="field-hint" style="margin:0">{{ $t->repairCategory->name }}</div>@endif</td>
                            <td class="nowrap">{{ $t->urgencyLabel() }}</td>
                            <td class="clip">{{ \Illuminate\Support\Str::limit($t->description, 160) }}</td>
                            <td>{{ $t->assigneeDisplay() ?: '—' }}</td>
                            <td class="nowrap">{{ $t->statusLabel() }}</td>
                            <td class="nowrap">{{ $t->closed_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="n">{{ $t->closed_at ? TicketReportController::duration($t->created_at->diffInMinutes($t->closed_at) / 60) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty">Энэ хугацаанд хүсэлт алга.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
