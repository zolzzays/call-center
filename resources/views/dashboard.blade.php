@extends('layouts.app')

@section('title', 'Хянах самбар')

@section('container', 'wide')

@section('page-styles')
    .dash {
        /* Категорийн өнгө (тогтмол дараалал, өнгөний харалган хүнд шалгасан) */
        --c-blue: #2563eb; --c-blue-soft: #93c5fd;
        --c-red: #ef4444; --c-orange: #f59e0b; --c-teal: #14b8a6;
        --c-purple: #8b5cf6; --c-pink: #ec4899; --c-sky: #0ea5e9; --c-lime: #84cc16;
        --c-gray: #94a3b8;
        --ink: var(--navy); --ink-2: var(--card-title); --ink-3: var(--muted);
        --hair: #edf1f5;
        --prev-mark: #334155;   /* өмнөх хугацааны цэг */
    }

    /* Толгой ба хугацааны сонголт */
    .dash-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
    .dash-head h1 { margin: 0; font-size: 22px; font-weight: 800; color: var(--navy); }
    .dash-head p { margin: 4px 0 0; color: var(--muted); font-size: 13px; }
    .period-label { color: var(--card-title); font-weight: 700; }
    .period-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-left: auto; }
    .seg-tabs { display: inline-flex; padding: 4px; background: #e8edf2; border-radius: 12px; gap: 2px; }
    .seg-tabs a { padding: 7px 14px; border-radius: 9px; font-size: 13px; font-weight: 700; color: var(--muted); text-decoration: none; }
    .seg-tabs a:hover { color: var(--card-title); }
    .seg-tabs a.active { background: #fff; color: var(--c-blue); box-shadow: 0 1px 3px rgba(15, 42, 51, .12); }
    .stepper { display: inline-flex; align-items: center; gap: 6px; padding: 4px; background: #fff; border: 1px solid var(--card-border); border-radius: 12px; }
    .step-btn { width: 32px; height: 32px; border-radius: 8px; display: grid; place-items: center; color: var(--card-title); text-decoration: none; }
    .step-btn:hover { background: #eef3f8; }
    .step-btn.disabled { color: #c3cbd0; }
    .step-label { min-width: 150px; text-align: center; font-size: 13px; font-weight: 700; color: var(--card-title); padding: 0 4px; }
    .step-today { font-size: 12px; font-weight: 700; color: var(--c-blue); text-decoration: none; padding: 6px 10px; border-radius: 8px; background: #eaf1fe; }

    /* Гол үзүүлэлтийн картууд */
    .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 14px; }
    .kpi {
        display: flex; align-items: center; gap: 14px; padding: 16px 18px; text-decoration: none;
        background: var(--card-bg); border: 1px solid var(--card-border); border-radius: var(--card-radius);
        box-shadow: var(--card-shadow); border-left: 4px solid var(--kpi);
    }
    .kpi:hover { background: #fafcff; }
    .kpi-icon { width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; color: var(--kpi); background: color-mix(in srgb, var(--kpi) 12%, #fff); }
    .kpi-label { display: block; font-size: 12px; font-weight: 700; color: var(--ink-2); text-transform: uppercase; letter-spacing: .02em; }
    .kpi-value { display: block; font-size: 28px; font-weight: 800; color: var(--ink); line-height: 1.15; font-variant-numeric: tabular-nums; }
    .kpi-pct { display: block; font-size: 12px; color: var(--ink-3); }

    /* Картын сүлжээ */
    .row { display: grid; gap: 14px; margin-bottom: 14px; }
    .row-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .tile {
        background: var(--card-bg); border: 1px solid var(--card-border); border-radius: var(--card-radius);
        box-shadow: var(--card-shadow); padding: 16px 16px 14px; min-width: 0; display: flex; flex-direction: column;
    }
    .tile-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; margin-bottom: 12px; }
    .tile-title { margin: 0; font-size: 13px; font-weight: 800; color: var(--ink-2); text-transform: uppercase; letter-spacing: .02em; line-height: 1.3; }
    .tile-sub { display: block; margin-top: 3px; font-size: 11px; font-weight: 600; color: var(--c-blue); text-transform: none; letter-spacing: 0; }
    .tile-link { margin-top: auto; padding-top: 10px; text-align: right; font-size: 12px; font-weight: 700; color: var(--c-blue); text-decoration: none; }
    .tile-link:hover { text-decoration: underline; }
    .tile-body { flex: 1; display: flex; flex-direction: column; justify-content: center; min-width: 0; }
    .empty-chart { padding: 18px 0; text-align: center; color: var(--muted); font-size: 13px; }

    /* Хэвтээ баганууд */
    .hbars { display: grid; gap: 9px; }
    .hbar { display: grid; grid-template-columns: minmax(70px, 34%) minmax(0, 1fr); align-items: center; gap: 10px; outline: none; border-radius: 4px; }
    .hbar:focus-visible { box-shadow: 0 0 0 2px var(--ink); }
    .hbar-label { font-size: 12.5px; color: var(--ink-2); text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .hbar-track { position: relative; display: flex; align-items: center; height: 16px; min-width: 0; }
    .hbar-fill { height: 100%; border-radius: 0 3px 3px 0; min-width: 2px; flex-shrink: 0; max-width: calc(100% - 40px); }
    .hbar-val { margin-left: 6px; font-size: 11.5px; color: var(--ink-3); font-variant-numeric: tabular-nums; white-space: nowrap; }
    .hbar:hover .hbar-fill { filter: brightness(1.1); }
    .hbars.thin { gap: 6px; }
    .hbars.thin .hbar-track { height: 11px; }

    /* Дугуй график */
    .donut { position: relative; flex-shrink: 0; }
    .donut svg { width: 100%; height: 100%; transform: rotate(-90deg); display: block; }
    .donut-seg { cursor: default; transition: stroke-width .12s; }
    .donut-seg:hover { stroke-width: 20; }
    .donut-center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
    .donut-center b { font-size: 20px; font-weight: 800; color: var(--ink); line-height: 1; }
    .donut-center span { font-size: 11px; color: var(--ink-3); margin-top: 3px; }
    .donut-row { display: flex; align-items: center; gap: 18px; min-width: 0; }
    .donut-col { display: flex; flex-direction: column; align-items: center; gap: 14px; }

    /* Тайлбар: цэг + нэр (+ утга, хувь) */
    .legend { display: grid; gap: 7px; min-width: 0; flex: 1; }
    .lg { display: grid; grid-template-columns: 10px minmax(0, 1fr) auto; align-items: center; gap: 8px; font-size: 12px; color: var(--ink-2); }
    .lg.with-pct { grid-template-columns: 10px minmax(0, 1fr) auto 44px; }
    .lg i { width: 9px; height: 9px; border-radius: 50%; }
    .lg span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lg b { font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums; }
    .lg em { font-style: normal; color: var(--ink-3); text-align: right; font-variant-numeric: tabular-nums; }
    .legend-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 22px; width: 100%; }
    .lp-name { display: flex; align-items: flex-start; gap: 6px; font-size: 12px; color: var(--ink-2); line-height: 1.3; }
    .lp-name i { margin-top: 3px; }
    .lp-name i { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
    .lp-val { font-size: 17px; font-weight: 800; color: var(--ink); margin-top: 2px; }
    .lp-pct { font-size: 13px; font-weight: 700; }
    .type-icons { display: flex; gap: 2px; }
    .type-icons svg { width: 22px; height: 22px; }

    /* Босоо баганууд */
    .cols-chart { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px; height: calc(var(--h) + 22px); }
    .cols-axis { display: flex; flex-direction: column; justify-content: space-between; height: var(--h); font-size: 11px; color: var(--ink-3); text-align: right; font-variant-numeric: tabular-nums; }
    .cols-axis span { line-height: 0; }
    .cols-plot { position: relative; display: flex; align-items: flex-end; gap: 8px; height: var(--h); border-bottom: 1px solid #cbd5e1; }
    .cols-grid { position: absolute; left: 0; right: 0; height: 1px; background: var(--hair); }
    .col { position: relative; flex: 1; height: 100%; display: flex; align-items: flex-end; justify-content: center; outline: none; }
    .col:focus-visible { box-shadow: inset 0 0 0 2px var(--ink); border-radius: 4px; }
    .col-bar { position: relative; width: 100%; max-width: 34px; border-radius: 3px 3px 0 0; }
    .col:hover .col-bar { filter: brightness(1.08); }
    .col-val { position: absolute; font-size: 11px; font-weight: 600; color: var(--ink-2); font-variant-numeric: tabular-nums; }
    .col-label { position: absolute; top: calc(100% + 5px); font-size: 11px; color: var(--ink-3); white-space: nowrap; }


    .mini-title { font-size: 11px; font-weight: 700; color: var(--ink-2); text-transform: uppercase; letter-spacing: .03em; text-align: center; margin: 0 0 12px; }

    /* Өмнөх үетэй харьцуулалт (багана + цэг) */
    .cmp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 24px; }
    .cmp-legend { display: flex; gap: 14px; justify-content: flex-end; font-size: 11.5px; color: var(--ink-3); }
    .cmp-legend span { display: inline-flex; align-items: center; gap: 5px; }
    .cmp-legend i { width: 18px; height: 8px; border-radius: 2px; background: linear-gradient(90deg, var(--c-teal) 0 25%, var(--c-blue) 25% 50%, var(--c-orange) 50% 75%, #60a5fa 75%); }
    .cmp-legend i.dot { width: 9px; height: 9px; border-radius: 50%; background: var(--prev-mark); }
    .hb { display: grid; grid-template-columns: minmax(70px, 36%) minmax(0, 1fr); align-items: center; gap: 10px; outline: none; }
    .hb:focus-visible { box-shadow: 0 0 0 2px var(--ink); border-radius: 4px; }
    .hb-label { font-size: 12.5px; color: var(--ink-2); text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .hb-track { position: relative; height: 14px; margin-right: 30px; }
    .hb-bar { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 0 3px 3px 0; background: var(--bar, var(--c-teal)); min-width: 2px; }
    .hb-num { position: absolute; top: 50%; transform: translateY(-50%); margin-left: 6px; font-size: 11.5px; color: var(--ink-3); font-variant-numeric: tabular-nums; }
    .hb-mark { position: absolute; top: 50%; width: 9px; height: 9px; margin-left: -4.5px; transform: translateY(-50%); border-radius: 50%; background: var(--prev-mark); box-shadow: 0 0 0 2px #fff; pointer-events: none; }
    .hbs { display: grid; gap: 9px; }

    /* Сүүлийн хүсэлтүүд */
    .table-tile { padding: 0; overflow: hidden; }
    .table-tile .tile-head { padding: 16px 16px 0; }
    .table-tile .table-wrap { margin-top: 0; }
    .table-tile th:first-child, .table-tile td:first-child { padding-left: 16px; }
    .table-tile th { border-radius: 0 !important; }
    .num { font-weight: 700; color: var(--ink); text-decoration: none; white-space: nowrap; }
    tr:hover .num { color: var(--c-blue); }
    .sub { display: block; font-size: 12px; color: var(--muted); margin-top: 2px; }
    tbody tr[data-href] { cursor: pointer; }

    .tip {
        position: fixed; z-index: 50; pointer-events: none; padding: 8px 11px; border-radius: 8px; min-width: 130px;
        background: #0f172a; color: #fff; font-size: 12px; line-height: 1.5; box-shadow: 0 8px 24px rgba(0, 0, 0, .2);
        opacity: 0; transition: opacity .1s;
    }
    .tip.show { opacity: 1; }
    .tip strong { display: block; font-size: 13px; }
    .tip span { display: block; color: rgba(255, 255, 255, .78); }

    @media (max-width: 760px) {
        .row-3, .cmp-grid { grid-template-columns: 1fr; }
        .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .period-bar { margin-left: 0; width: 100%; }
        .step-label { min-width: 0; flex: 1; }
    }
@endsection

@section('page')
@php
    $me = auth()->user();
    $isAdmin = $me->isAdmin();
    $isAssignee = $me->isAssignee();
    $scopeText = $isAdmin ? 'Бүх хүсэлтийн нэгдсэн үзүүлэлт'
        : ($isAssignee ? 'Танд ирсэн хүсэлтийн үзүүлэлт' : 'Таны илгээсэн хүсэлтийн үзүүлэлт');
    $showSender = ! $me->canSubmitTickets();
    $showAssignee = ! $isAssignee;
    $total = $stats['total'];

    $range = $period['from'] ? ['from' => $period['from']->format('Y-m-d'), 'to' => $period['to']->format('Y-m-d')] : [];
    $list = fn (array $q = []) => route('tickets.index', $q + $range + ['status' => 'all']);
    $openList = fn (array $q = []) => route('tickets.index', $q + $range);
    $periodUrl = fn (string $mode, ?string $date = null) => route(request()->route()->getName(), array_filter(['period' => $mode === 'week' ? null : $mode, 'date' => $date]));
    [$curLabel, $prevLabel] = $period['compare_labels'];

    $palette = ['var(--c-blue)', 'var(--c-red)', 'var(--c-orange)', 'var(--c-teal)', 'var(--c-purple)', 'var(--c-pink)', 'var(--c-sky)', 'var(--c-lime)'];
    $colorize = fn (array $rows) => array_map(fn ($r, $i) => $r + ['color' => $r['label'] === 'Бусад' ? 'var(--c-gray)' : $palette[$i % count($palette)]], $rows, array_keys($rows));

    $systemItems = $colorize($systems);
@endphp

<div class="dash">
    <div class="dash-head">
        <div>
            <h1>Хянах самбар</h1>
            <p>{{ $scopeText }} · <b class="period-label">{{ $period['label'] }}</b></p>
        </div>
        <div class="period-bar">
            <nav class="seg-tabs" aria-label="Хугацаа сонгох">
                @foreach (['week' => '7 хоног', 'month' => 'Сар'] as $mode => $text)
                    <a href="{{ $periodUrl($mode) }}" class="{{ $period['mode'] === $mode ? 'active' : '' }}" @if ($period['mode'] === $mode) aria-current="true" @endif>{{ $text }}</a>
                @endforeach
            </nav>
            <div class="stepper">
                    <a href="{{ $periodUrl($period['mode'], $period['prev']) }}" class="step-btn" aria-label="Өмнөх {{ $period['mode'] === 'month' ? 'сар' : 'долоо хоног' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                    <span class="step-label">{{ $period['label'] }}</span>
                    @if ($period['next'])
                        <a href="{{ $periodUrl($period['mode'], $period['next']) }}" class="step-btn" aria-label="Дараах {{ $period['mode'] === 'month' ? 'сар' : 'долоо хоног' }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    @else
                        <span class="step-btn disabled" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>
                    @endif
                    @unless ($period['is_current'])
                        <a href="{{ $periodUrl($period['mode']) }}" class="step-today">{{ $period['mode'] === 'month' ? 'Энэ сар' : 'Энэ долоо хоног' }}</a>
                    @endunless
                </div>
        </div>
        <div class="form-actions" style="margin:0">
            <a href="{{ $list() }}" class="btn btn-ghost">{{ $isAdmin ? 'Бүх хүсэлт' : ($isAssignee ? 'Ирсэн хүсэлт' : 'Миний хүсэлтүүд') }}</a>
            @if ($me->canSubmitTickets())
                <a href="{{ route('tickets.create') }}" class="btn">+ Хүсэлт илгээх</a>
            @endif
        </div>
    </div>

    {{-- Сонгосон хугацааны гол үзүүлэлтүүд --}}
    <div class="kpis">
        @foreach ([
            ['label' => 'Нийт хүсэлт', 'value' => $stats['total'], 'color' => 'var(--c-blue)', 'url' => $list(), 'icon' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>'],
            ['label' => 'Хаасан', 'value' => $stats['closed'], 'color' => 'var(--c-teal)', 'url' => $openList(['status' => 'closed']), 'icon' => '<path d="M20 6 9 17l-5-5"/>'],
            ['label' => 'Хойшлуулсан', 'value' => $stats['postponed'], 'color' => 'var(--c-orange)', 'url' => $openList(['status' => 'postponed']), 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
            ['label' => 'Буцаасан', 'value' => $stats['returned'], 'color' => 'var(--c-red)', 'url' => $openList(['status' => 'returned']), 'icon' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>'],
        ] as $kpi)
            <a href="{{ $kpi['url'] }}" class="kpi" style="--kpi: {{ $kpi['color'] }}">
                <span class="kpi-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $kpi['icon'] !!}</svg></span>
                <span>
                    <span class="kpi-label">{{ $kpi['label'] }}</span>
                    <span class="kpi-value">{{ number_format($kpi['value']) }}</span>
                    <span class="kpi-pct">{{ $kpi['label'] === 'Нийт хүсэлт' ? $period['label'] : ($stats['total'] > 0 ? round($kpi['value'] / $stats['total'] * 100, 1) : 0).'%' }}</span>
                </span>
            </a>
        @endforeach
    </div>

    {{-- Өмнөх хугацаатай харьцуулалт --}}
    <div class="row">
        <section class="tile">
            <div class="tile-head">
                <h3 class="tile-title"><span class="tile-sub" style="margin-top: 0">{{ $curLabel }} · {{ mb_strtolower($prevLabel) }}</span></h3>
                <div class="cmp-legend" aria-hidden="true"><span><i></i>{{ $curLabel }}</span><span><i class="dot"></i>{{ $prevLabel }}</span></div>
            </div>
            <div class="cmp-grid">
                @php $barColors = ['category' => 'var(--c-teal)', 'assignee' => 'var(--c-blue)', 'urgency' => 'var(--c-orange)', 'department' => '#60a5fa']; @endphp
                @foreach ($compare as $key => $chart)
                    @php $max = max(array_merge([1], array_column($chart['rows'], 'value'), array_column($chart['rows'], 'prev'))); @endphp
                    <div style="--bar: {{ $barColors[$key] ?? 'var(--c-teal)' }}">
                        <p class="mini-title" style="text-align:left">{{ $chart['title'] }}</p>
                        @if (empty($chart['rows']))
                            <div class="empty-chart">Энэ хоёр хугацаанд дуудлага алга.</div>
                        @else
                            <div class="hbs" role="list" aria-label="{{ $chart['title'] }}">
                                @foreach ($chart['rows'] as $row)
                                    @php $w = $row['value'] / $max * 100; $diff = $row['value'] - $row['prev']; @endphp
                                    <div class="hb" role="listitem" tabindex="0"
                                         data-tip="{{ $row['label'] }}|{{ $curLabel }}: {{ $row['value'] }}|{{ $prevLabel }}: {{ $row['prev'] }} ({{ $diff >= 0 ? '+' : '' }}{{ $diff }})">
                                        <span class="hb-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                                        <span class="hb-track">
                                            <span class="hb-bar" style="width: {{ $w }}%"></span>
                                            <span class="hb-num" style="left: {{ $w }}%">{{ $row['value'] }}</span>
                                            <span class="hb-mark" style="left: {{ $row['prev'] / $max * 100 }}%" aria-hidden="true"></span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Засвар ангилал, төрлийн бүтэц --}}
    <div class="row row-3">
        <section class="tile">
            <div class="tile-head"><h3 class="tile-title">Засвар ангилал</h3></div>
            <div class="tile-body">
                @if ($total === 0)
                    <div class="empty-chart">Өгөгдөл алга.</div>
                @else
                    <div class="donut-row">
                        <x-dash.donut :items="$systemItems" :size="128" :stroke="18" :center="number_format($total)" sub="нийт" label="Засвар ангилал" />
                        <div class="legend">
                            @foreach ($systemItems as $it)
                                <div class="lg with-pct"><i style="background: {{ $it['color'] }}"></i><span title="{{ $it['label'] }}">{{ $it['label'] }}</span><b>{{ number_format($it['value']) }}</b><em>{{ $it['percent'] }}%</em></div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="tile">
            <div class="tile-head"><h3 class="tile-title">Төрлийн бүтэц</h3></div>
            <div class="tile-body">
                <div class="donut-col">
                    <x-dash.donut :items="[
                        ['label' => $types['repair']['label'], 'value' => $types['repair']['total'], 'color' => 'var(--c-blue)'],
                        ['label' => $types['change']['label'], 'value' => $types['change']['total'], 'color' => 'var(--c-red)'],
                    ]" :size="120" :stroke="16" label="Төрлийн бүтэц">
                        <span class="type-icons" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="var(--c-blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <svg viewBox="0 0 24 24" fill="none" stroke="var(--c-red)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </span>
                    </x-dash.donut>
                    <div class="legend-pair">
                        @foreach (['repair' => 'var(--c-blue)', 'change' => 'var(--c-red)'] as $key => $color)
                            <div>
                                <div class="lp-name"><i style="background: {{ $color }}"></i>{{ $types[$key]['label'] }}</div>
                                <div class="lp-val">{{ number_format($types[$key]['total']) }}</div>
                                <div class="lp-pct" style="color: {{ $color }}">{{ round($types[$key]['percent']) }}%</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Сүүлийн хүсэлтүүд --}}
    <section class="tile table-tile">
        <div class="tile-head">
            <h3 class="tile-title">Сүүлийн хүсэлтүүд</h3>
            <a href="{{ $list() }}" class="tile-link" style="margin:0;padding:0">Бүгдийг харах →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Дугаар</th>
                        <th>Ангилал / Систем</th>
                        <th>Төрөл</th>
                        @if ($showSender) <th>Илгээгч</th> @endif
                        @if ($showAssignee) <th>Гүйцэтгэгч</th> @endif
                        <th>Төлөв</th>
                        <th>Илгээсэн</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recent as $ticket)
                        <tr data-href="{{ route('tickets.show', $ticket) }}">
                            <td>
                                <a href="{{ route('tickets.show', $ticket) }}" class="num">№{{ $ticket->number }}</a>
                                <span class="sub">{{ $ticket->typeLabel() }}</span>
                            </td>
                            <td>{{ $ticket->repairType?->name ?? '—' }}@if ($ticket->repairCategory) <span class="sub">{{ $ticket->repairCategory->name }}</span>@endif</td>
                            <td><span class="badge badge-{{ $ticket->urgency }}">{{ $ticket->urgencyLabel() }}</span></td>
                            @if ($showSender) <td>{{ $ticket->user?->name ?? '—' }}</td> @endif
                            @if ($showAssignee)
                                <td>
                                    @if ($ticket->assignee)
                                        {{ $ticket->assigneeDisplay() }}
                                    @else
                                        <span class="sub" style="margin:0">Хуваарилаагүй</span>
                                    @endif
                                </td>
                            @endif
                            <td><span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                            <td style="white-space:nowrap">{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 5 + (int) $showSender + (int) $showAssignee }}" class="empty">
                            @if ($me->canSubmitTickets())
                                Та дуудлага илгээгээгүй байна. <a href="{{ route('tickets.create') }}">Хүсэлт илгээх</a>
                            @else
                                Дуудлага бүртгэгдээгүй байна.
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="tip" id="tip" role="tooltip"></div>

<script>
    (function () {
        // data-tip="Гарчиг|мөр|мөр"
        const tip = document.getElementById('tip');
        function show(el, x, y) {
            const [title, ...lines] = el.dataset.tip.split('|');
            tip.replaceChildren();
            const strong = document.createElement('strong');
            strong.textContent = title;
            tip.appendChild(strong);
            lines.forEach((l) => {
                const span = document.createElement('span');
                span.textContent = l;
                tip.appendChild(span);
            });
            tip.style.left = Math.min(x + 14, window.innerWidth - tip.offsetWidth - 8) + 'px';
            tip.style.top = Math.max(8, y - tip.offsetHeight - 12) + 'px';
            tip.classList.add('show');
        }
        const hide = () => tip.classList.remove('show');

        document.querySelectorAll('[data-tip]').forEach((el) => {
            el.addEventListener('mousemove', (e) => show(el, e.clientX, e.clientY));
            el.addEventListener('mouseleave', hide);
            el.addEventListener('focus', () => { const r = el.getBoundingClientRect(); show(el, r.left + r.width / 2, r.top); });
            el.addEventListener('blur', hide);
        });

        document.querySelectorAll('tbody tr[data-href]').forEach((row) => {
            row.addEventListener('click', (e) => {
                if (!e.target.closest('a, button')) window.location = row.dataset.href;
            });
        });
    })();
</script>
@endsection
