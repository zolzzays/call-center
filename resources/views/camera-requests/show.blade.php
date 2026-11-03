@extends('layouts.app')

@section('title', $r->number)

@section('page-styles')
    .grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    .grid > div > .panel + .panel { margin-top: 20px; }
    .back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; text-decoration: none; margin-bottom: 14px; }
    .head-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; }
    .eyebrow { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
    .st { display: inline-block; font-size: 13px; font-weight: 700; padding: 5px 12px; border-radius: 999px; background: #eef2f7; color: var(--navy); }
    .st-pending { background: #fff7e6; color: #b45309; }
    .st-approved { background: #e8f0fe; color: var(--primary); }
    .st-completed { background: #e7f5ec; color: var(--excel); }
    .st-rejected { background: var(--danger-bg); color: var(--danger); }
    .card-title { margin: 0 0 12px; font-size: 13px; font-weight: 700; color: var(--navy); text-transform: uppercase; letter-spacing: .03em; }
    .action-card { border-color: #d6e1ef; background: linear-gradient(180deg, #f7faff, #fff 60%); }
    .btn-success { background: var(--excel); }
    .btn-success:hover { background: #0c6434; }
    .btn-danger { background: var(--danger); }
    .btn-danger:hover { background: #a02f23; }

    /* Маягт: № | Хүсэлт | Тайлбар */
    .form-title { text-align: center; font-weight: 700; color: var(--navy); line-height: 1.5; margin: 18px 0 12px; }
    table.cform { width: 100%; border-collapse: collapse; font-size: 14px; }
    table.cform th, table.cform td { border: 1px solid #d5dde8; padding: 9px 12px; vertical-align: top; text-align: left; }
    table.cform th { background: var(--th-bg); color: var(--table-head); font-size: 12px; }
    table.cform td:first-child { width: 36px; text-align: center; color: var(--muted); }
    table.cform td:nth-child(2) { width: 38%; font-weight: 600; color: var(--navy); }
    .pre { white-space: pre-wrap; word-break: break-word; }
    .box { display: inline-flex; align-items: center; gap: 6px; margin-right: 18px; }
    .box i { font-style: normal; font-size: 16px; }
    .muted { color: var(--muted); }

    @media (max-width: 960px) { .grid { grid-template-columns: 1fr; } }
    @media print {
        .sidebar, .topbar, .back, .no-print, aside.side { display: none !important; }
        .grid { grid-template-columns: 1fr; }
        .panel { box-shadow: none; border: 0; }
    }
@endsection

@section('page')
@php
    $me = auth()->user();
    $tick = fn (bool $on) => $on ? '☑' : '☐';
@endphp

<a href="{{ route('camera-requests.index') }}" class="back">← Камерын бичлэгийн хүсэлтүүд</a>

<div class="grid">
    <div>
        <div class="panel">
            <div class="head-row no-print">
                <div>
                    <div class="eyebrow">Камерын бичлэг шүүх хүсэлт</div>
                    <h1 style="margin: 4px 0 0">{{ $r->number }}</h1>
                </div>
                <div style="display:flex;gap:10px;align-items:center">
                    <span class="st st-{{ $r->status }}">{{ $r->statusLabel() }}</span>
                    <button type="button" class="btn btn-ghost" onclick="window.print()">Хэвлэх</button>
                </div>
            </div>

            <div class="form-title">ХЯНАЛТЫН КАМЕРЫН<br>БИЧЛЭГ ШҮҮХ ХҮСЭЛТИЙН МАЯГТ<br>№ {{ $r->number }}</div>

            <table class="cform">
                <thead><tr><th>№</th><th>Хүсэлт</th><th>Тайлбар</th></tr></thead>
                <tbody>
                    <tr><td>1</td><td>Хүсэлт гаргасан нэгж, ажилтан</td><td>{{ $r->requesterLabel() }}</td></tr>
                    <tr><td>2</td><td>Хүсэлт гаргасан огноо</td><td>{{ $r->created_at->format('Y-m-d H:i') }}</td></tr>
                    <tr><td>3</td><td>Бичлэг шаардлагатай байршил, камерын дугаар</td><td>{{ $r->locationLabel() }}</td></tr>
                    <tr><td>4</td><td>Бичлэгийн огноо, цагийн интервал</td><td>{{ $r->intervalLabel() }}</td></tr>
                    <tr><td>5</td><td>Хүсэлтийн үндэслэл, зорилго</td><td class="pre">{{ $r->purpose }}</td></tr>
                    <tr><td>6</td><td>Хүсэж буй мэдээлэл</td><td>
                        <span class="box"><i>{{ $tick($r->wants_copy) }}</i> Хуулбар авах</span>
                        <span class="box"><i>{{ $tick($r->wants_review) }}</i> Шалгуулах</span>
                    </td></tr>
                    <tr><td>7</td><td>Шийдвэр</td><td>
                        <span class="box"><i>{{ $tick($r->decisionLabel() === 'Зөвшөөрсөн') }}</i> Зөвшөөрсөн</span>
                        <span class="box"><i>{{ $tick($r->status === 'rejected') }}</i> Татгалзсан</span>
                        @if ($r->decision_note) <div class="pre muted" style="margin-top:6px">{{ $r->decision_note }}</div> @endif
                    </td></tr>
                    <tr><td>8</td><td>Зөвшөөрөл олгосон албан тушаалтан</td><td>
                        @if ($r->decider)
                            {{ $r->decider->position?->name ? $r->decider->position->name.', ' : '' }}{{ $r->decider->name }}
                            <div class="muted" style="font-size:12px">{{ $r->decided_at?->format('Y-m-d H:i') }}</div>
                        @else <span class="muted">—</span> @endif
                    </td></tr>
                    <tr><td>9</td><td>Бичлэг шүүсэн, мэдээлэл олгосон ажилтан</td><td>
                        @if ($r->executor) {{ $r->executor->position?->name ? $r->executor->position->name.', ' : '' }}{{ $r->executor->name }} @else <span class="muted">—</span> @endif
                    </td></tr>
                    <tr><td>10</td><td>Гүйцэтгэлийн тэмдэглэл, огноо</td><td>
                        @if ($r->executed_on)
                            <div class="pre">{{ $r->execution_note }}</div>
                            <div class="muted" style="font-size:12px;margin-top:4px">{{ $r->executed_on->format('Y-m-d') }}</div>
                        @else <span class="muted">—</span> @endif
                    </td></tr>
                </tbody>
            </table>
        </div>

        @if ($r->canBeDecidedBy($me))
            <form method="POST" action="{{ route('camera-requests.decide', $r) }}" class="panel action-card no-print">
                @csrf
                @method('PUT')
                <h3 class="card-title">7–8. Шийдвэр</h3>
                <div class="field">
                    <label for="decision_note">Тайлбар (татгалзвал шалтгаан заавал)</label>
                    <textarea id="decision_note" name="decision_note" class="input" rows="2" maxlength="2000">{{ old('decision_note') }}</textarea>
                    @error('decision_note') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-actions">
                    <button type="submit" name="decision" value="rejected" class="btn btn-danger">Татгалзах</button>
                    <button type="submit" name="decision" value="approved" class="btn btn-success">Зөвшөөрөх</button>
                </div>
            </form>
        @elseif ($r->canBeExecutedBy($me))
            <form method="POST" action="{{ route('camera-requests.complete', $r) }}" class="panel action-card no-print">
                @csrf
                @method('PUT')
                <h3 class="card-title">9–10. Бичлэг шүүж, мэдээлэл олгох</h3>
                <div class="field">
                    <label for="execution_note">Гүйцэтгэлийн тэмдэглэл <span style="color:var(--danger)">*</span></label>
                    <textarea id="execution_note" name="execution_note" class="input" rows="3" maxlength="5000" required placeholder="Жишээ: 14:00–14:30 бичлэгийг шүүж, хуулбарыг USB-ээр хүлээлгэн өглөө.">{{ old('execution_note') }}</textarea>
                    @error('execution_note') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="max-width: 220px">
                    <label for="executed_on">Огноо <span style="color:var(--danger)">*</span></label>
                    <input id="executed_on" name="executed_on" type="date" class="input" value="{{ old('executed_on', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                    @error('executed_on') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-success">Гүйцэтгэсэн</button></div>
            </form>
        @endif
    </div>

    <aside class="side">
        <div class="panel">
            <h3 class="card-title">Дараагийн алхам</h3>
            <p style="margin:0;font-size:14px">
                @switch($r->status)
                    @case('pending') Гүйцэтгэх захирал шийдвэрлэнэ: {{ $deciders->pluck('name')->implode(', ') ?: 'Гүйцэтгэх захирал албан тушаалтай хэрэглэгч бүртгэлгүй байна' }} @break
                    @case('approved') Системийн админ инженер бичлэгийг шүүж, мэдээлэл олгоно: {{ $executors->pluck('name')->implode(', ') ?: 'бүртгэлгүй — админ гүйцэтгэнэ' }} @break
                    @case('rejected') Хүсэлтийг татгалзсан. @break
                    @default Хүсэлт гүйцэтгэгдсэн.
                @endswitch
            </p>
        </div>
    </aside>
</div>
@endsection
