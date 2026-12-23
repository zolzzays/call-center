@extends('layouts.app')

@section('title', $r->number)

@section('page-styles')
    .grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    .grid > div > .panel + .panel, .grid > aside > .panel + .panel { margin-top: 20px; }
    .back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; text-decoration: none; margin-bottom: 14px; }
    .head-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; }
    .eyebrow { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
    .st { display: inline-block; font-size: 13px; font-weight: 700; padding: 5px 12px; border-radius: 999px; background: #eef2f7; color: var(--navy); }
    .st-pending_head, .st-pending_security, .st-pending_security_head, .st-pending_chief { background: #fff7e6; color: #b45309; }
    .st-approved { background: #e8f0fe; color: var(--primary); }
    .st-granted { background: #e7f5ec; color: var(--excel); }
    .st-suspended { background: #fff1e6; color: #c2410c; }
    .st-rejected, .st-returned, .st-revoked, .st-expired, .st-failed { background: var(--danger-bg); color: var(--danger); }
    .card-title { margin: 0 0 12px; font-size: 13px; font-weight: 700; color: var(--navy); text-transform: uppercase; letter-spacing: .03em; }
    .action-card { border-color: #d6e1ef; background: linear-gradient(180deg, #f7faff, #fff 60%); }
    .action-card .form-actions { margin-top: 8px; }
    .sa-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .sa-table th, .sa-table td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #e8edf3; }
    .sa-table th { font-size: 12px; color: var(--table-head); background: var(--th-bg); }
    .btn-success { background: var(--excel); }
    .btn-success:hover { background: #0c6434; }
    .btn-danger { background: var(--danger); }
    .btn-danger:hover { background: #a02f23; }
    .choices { display: flex; flex-wrap: wrap; gap: 6px 18px; padding: 6px 0; }
    .choices label { display: inline-flex; align-items: center; gap: 7px; font-size: 14px; cursor: pointer; }
    .choices input { width: 15px; height: 15px; margin: 0; accent-color: var(--primary); }

    /* Хавсралт 1 маягт */
    .annex { text-align: right; font-size: 12px; color: var(--muted); margin: 16px 0 4px; }
    .form-title { text-align: center; font-weight: 800; font-size: 17px; color: var(--navy); margin: 4px 0 4px; }
    .form-no { text-align: center; font-size: 13.5px; margin-bottom: 14px; }
    .sign-title { font-weight: 800; color: var(--navy); text-transform: uppercase; letter-spacing: .03em; margin: 18px 0 10px; }
    .signs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 28px; }
    .sign { font-size: 13.5px; }
    .sign-role { font-weight: 700; color: var(--navy); min-height: 2.8em; }
    .sign-line { margin-top: 6px; display: flex; flex-wrap: wrap; gap: 4px 8px; align-items: baseline; }
    .sign-name { margin-left: auto; }
    .sign-note { font-size: 12px; margin-top: 4px; }
    .note { font-size: 13px; color: var(--muted); font-style: italic; margin: 18px 0 14px; }
    table.af { width: 100%; border-collapse: collapse; font-size: 13.5px; margin-bottom: 14px; }
    table.af th, table.af td { border: 1px solid #d5dde8; padding: 7px 10px; vertical-align: top; text-align: left; }
    table.af th.sec { background: #e9eff6; color: var(--navy); font-size: 12.5px; text-transform: uppercase; letter-spacing: .02em; }
    table.af td.k { width: 22%; color: var(--muted); font-size: 12.5px; background: #fafbfd; }
    table.af thead th { background: var(--th-bg); color: var(--table-head); font-size: 12px; }
    .pre { white-space: pre-wrap; word-break: break-word; }
    .box { display: inline-flex; align-items: center; gap: 4px; margin-right: 12px; white-space: nowrap; }
    .box i { font-style: normal; font-size: 15px; line-height: 1; }
    .muted { color: var(--muted); }
    .dec-ok { color: var(--excel); font-weight: 700; }
    .dec-no { color: var(--danger); font-weight: 700; }

    .steps { list-style: none; margin: 0; padding: 0; }
    .steps li { position: relative; padding: 0 0 16px 28px; font-size: 13px; color: var(--muted); }
    .steps li:last-child { padding-bottom: 0; }
    .steps li::before { content: ''; position: absolute; left: 0; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: var(--dot, var(--primary)); box-shadow: inset 0 0 0 3px #fff; border: 2px solid var(--dot, var(--primary)); box-sizing: border-box; }
    .steps li.a-approved, .steps li.a-granted, .steps li.a-reviewed, .steps li.a-post_reviewed { --dot: var(--excel); }
    .steps li.a-rejected, .steps li.a-revoked, .steps li.a-expired, .steps li.a-suspended { --dot: var(--danger); }
    .steps li.a-reminded { --dot: #d97706; }
    .steps li.a-skipped { --dot: #a3adb6; }
    .steps li.pending { --dot: #cfd8e3; }
    .steps li.pending::before { background: #fff; }
    .steps strong { display: block; color: var(--navy); font-size: 14px; }
    .steps .note { margin-top: 4px; padding: 8px 10px; background: #f6f8fb; border-radius: 6px; color: var(--text); white-space: pre-wrap; }

    @media (max-width: 960px) { .grid { grid-template-columns: 1fr; } table.af td.k { width: 38%; } }
    @media (max-width: 640px) { .signs { grid-template-columns: 1fr; } }
    @media print {
        .sidebar, .topbar, .back, .no-print, aside.side { display: none !important; }
        .grid { grid-template-columns: 1fr; }
        .panel { box-shadow: none; border: 0; padding: 0; }
        table.af { font-size: 11px; }
    }
@endsection

@section('page')
@use('App\Models\AccessRequest')
@php
    $me = auth()->user();
    $tick = fn (bool $on) => $on ? '☑' : '☐';
    $dt = fn ($d) => $d?->format('Y-m-d H:i') ?? '—';
    // Шат бүрийн сүүлийн шийдвэр (5-р хэсэг)
    $decisions = $r->steps->whereNotNull('stage')->keyBy('stage');
    $ymd = fn ($d) => $d ? $d->format('Y').' он '.$d->format('m').' сар '.$d->format('d').' өдөр' : '20… он … сар … өдөр';
    // Баталгаажуулалтын гарын үсэг: шат бүрийн шийдвэр, нэр, огноо
    $stageSign = function (string $stage, string $role) use ($decisions, $r) {
        $step = $decisions->get($stage);
        $skipped = $step?->action === 'skipped';

        return [
            'role' => $role,
            'decision' => $skipped ? 'Алгассан' : ($step ? AccessRequest::DECISIONS[$stage][$step->action === 'approved' ? 0 : 1] : null),
            'cls' => $skipped ? 'muted' : ($step?->action === 'approved' ? 'dec-ok' : 'dec-no'),
            'waiting' => $r->stage() === $stage,
            'name' => $skipped ? null : $step?->user?->name,
            'note' => $step?->note,
            'at' => $skipped ? null : $step?->created_at,
        ];
    };
    $signs = [
        $stageSign('chief', 'Хүсэлтийг зөвшөөрч баталгаажуулсан Ерөнхий диспетчер'),
        $stageSign('head', 'Хүсэлт гаргасан нэгжийн удирдлага'),
        $stageSign('security_head', 'Хүсэлтийг хянасан МАБ хариуцсан нэгжийн удирдлага'),
        [
            'role' => 'Хүсэлтийг хянаж, гүйцэтгэсэн тус системийн хариуцсан ажилтан',
            'decision' => $r->executed_at ? (AccessRequest::EXEC_ACTIONS[$r->exec_action] ?? '').' · '.(AccessRequest::EXEC_RESULTS[$r->exec_result] ?? '') : null,
            'cls' => $r->exec_result === 'impossible' ? 'dec-no' : 'dec-ok',
            'waiting' => $r->status === 'approved',
            'name' => $r->executor?->name,
            'note' => null,
            'at' => $r->executed_at,
        ],
        $stageSign('security', 'МАБ-ын инженер'),
        [
            'role' => 'Танилт, нэвтрэлтийн эрхийн мэдээллийг бусдад дамжуулахгүй, тараахгүй байх үүргээ хүлээн зөвшөөрсөн ажилтан',
            'decision' => 'Хүлээн зөвшөөрсөн',
            'cls' => 'dec-ok',
            'waiting' => false,
            'name' => $r->user?->name,
            'note' => null,
            'at' => $r->confirmed_at ?? $r->created_at,
        ],
    ];
@endphp

<a href="{{ route('access-requests.index') }}" class="back">← МАБ хүсэлтүүд</a>

<div class="grid">
    <div>
        <div class="panel">
            <div class="head-row no-print">
                <div>
                    <div class="eyebrow">Хандах эрхийн хүсэлт</div>
                    <h1 style="margin: 4px 0 0">{{ $r->number }}</h1>
                </div>
                <div style="display:flex;gap:10px;align-items:center">
                    <span class="st st-{{ $r->status }}">{{ $r->statusLabel() }}</span>
                    <button type="button" class="btn btn-ghost" onclick="window.print()">Хэвлэх</button>
                </div>
            </div>

            <p class="annex">«Мэдээллийн аюулгүй байдлын хандах эрхийн журам»-ын Хавсралт 1</p>
            <div class="form-title">Мэдээллийн системд хандах эрхийн маягт</div>
            <div class="form-no">Хүсэлтийн дугаар № <strong>{{ $r->number }}</strong> · {{ $r->created_at->format('Y-m-d H:i') }}</div>

            <table class="af">
                <tr>
                    <td class="k">Хүсэлтийн төрөл</td>
                    <td>@foreach ($requestTypes as $id => $name) <div><span class="box"><i>{{ $tick($r->request_type_id === $id) }}</i>{{ $name }}</span></div> @endforeach</td>
                </tr>

                <tr><th class="sec" colspan="2">1. Ерөнхий мэдээлэл</th></tr>
                <tr><td class="k">Овог, нэр</td><td>{{ $r->user?->name }}</td></tr>
                <tr><td class="k">Алба нэгж</td><td>{{ $r->user?->department?->name ?? '—' }}</td></tr>
                <tr><td class="k">Албан тушаал</td><td>{{ $r->user?->position?->name ?? '—' }}</td></tr>
                <tr><td class="k">Утас</td><td>{{ $r->phone ?? '—' }}</td></tr>
                <tr><td class="k">И-мэйл</td><td>{{ $r->user?->email ?? '—' }}</td></tr>

                <tr><th class="sec" colspan="2">2. Хандах эрхийн мэдээлэл</th></tr>
                <tr>
                    <td class="k">Хандах системийн нэр</td>
                    <td><strong>{{ $r->system }}</strong>@if ($r->modules->isNotEmpty())<div class="muted" style="margin-top:2px">Модулиуд: {{ implode(', ', $r->moduleNames()) }}</div>@endif</td>
                </tr>
                <tr>
                    <td class="k">Хандах эрхийн түвшин</td>
                    <td>
                        @foreach ($accessTypes as $id => $name) <div><span class="box"><i>{{ $tick(! $r->access_other && $r->access_type_id === $id) }}</i>{{ $name }}</span></div> @endforeach
                        <div><span class="box"><i>{{ $tick(filled($r->access_other)) }}</i>Бусад (тайлбар): {{ $r->access_other }}</span></div>
                    </td>
                </tr>

                <tr><th class="sec" colspan="2">3. Хандах эх үүсвэр болон орон зай, хугацаа</th></tr>
                <tr><td colspan="2" class="pre">{{ $r->scope ?? '—' }}<div class="muted" style="margin-top:4px">Эрхийн хугацаа: {{ $r->periodLabel() }}</div></td></tr>

                <tr><th class="sec" colspan="2">4. Зорилго</th></tr>
                <tr><td class="k">Хандах эрх авах зорилго</td><td class="pre">{{ $r->reason }}</td></tr>
            </table>

            {{-- Баталгаажуулалт: маягтын гарын үсгийн хэсэг (цахимаар) --}}
            <div class="sign-title">Баталгаажуулалт</div>
            <div class="signs">
                @foreach ($signs as $sign)
                    <div class="sign">
                        <div class="sign-role">{{ $sign['role'] }}</div>
                        <div class="sign-line">
                            Гарын үсэг:
                            @if ($sign['decision'])
                                <span class="{{ $sign['cls'] }}">{{ $sign['decision'] }}</span>
                            @elseif ($sign['waiting'])
                                <span class="muted">Хүлээгдэж байна</span>
                            @endif
                            <span class="sign-name">/{{ $sign['name'] ?? '……………' }}/</span>
                        </div>
                        @if ($sign['note']) <div class="pre muted sign-note">{{ $sign['note'] }}</div> @endif
                        <div class="sign-line">Огноо: {{ $ymd($sign['at']) }}</div>
                    </div>
                @endforeach
            </div>
            <p class="note">Тайлбар: Маягтыг бүрэн бөглөж, гарын үсэг зурсан байх шаардлагатай. Эрх олголтын хүсэлтийг зөвшөөрсний дараа системд хандах эрх нээгдэнэ.</p>

            @if ($r->executed_at)
                <table class="af">
                    <tr><th class="sec" colspan="4">Гүйцэтгэл</th></tr>
                    <tr>
                        <td class="k">Гүйцэтгэсэн үйлдэл</td>
                        <td>{{ AccessRequest::EXEC_ACTIONS[$r->exec_action] ?? '—' }} · {{ AccessRequest::EXEC_RESULTS[$r->exec_result] ?? '' }}</td>
                        <td class="k">Гүйцэтгэсэн огноо</td><td>{{ $dt($r->executed_at) }}</td>
                    </tr>
                    <tr>
                        <td class="k">Бодитоор олгосон эрх</td><td class="pre">{{ $r->exec_rights ?? '—' }}</td>
                        <td class="k">Хэрэглэгчийн ID</td><td><strong>{{ $r->account_id ?? '—' }}</strong></td>
                    </tr>
                    @if ($r->exec_note)
                        <tr><td class="k">Тайлбар</td><td colspan="3" class="pre">{{ $r->exec_note }}</td></tr>
                    @endif
                    @if ($r->instructions && $r->user_id === $me->id)
                        <tr><td class="k">Хэрэглэгчид өгсөн заавар</td><td colspan="3" class="pre">{{ $r->instructions }}</td></tr>
                    @endif
                    @if ($r->revoked_at)
                        <tr>
                            <td class="k">{{ AccessRequest::STATUSES[$r->status] ?? 'Цуцалсан' }}</td>
                            <td colspan="3">{{ $dt($r->revoked_at) }} · {{ $r->revoke_reason ?? AccessRequest::EXEC_ACTIONS[$r->exec_action] ?? '' }}</td>
                        </tr>
                    @endif
                </table>
            @endif
        </div>

        {{-- 5. Шийдвэрлэх --}}
        @if ($systemAccounts !== null)
            <div class="panel no-print" id="system-accounts">
                <h3 class="card-title">Хэрэглэгчийн бүртгэл · {{ $r->system }}</h3>
                @if ($systemAccounts->isEmpty())
                    <p style="margin:0">{{ $r->user?->name }} энэ системд бүртгэлтэй данс олдсонгүй (имэйл, нэрээр хайв).</p>
                @else
                    <p style="margin:-4px 0 10px">{{ $r->user?->name }} энэ системд дараах данстай байна:</p>
                    <table class="sa-table">
                        <thead><tr>@foreach (\App\Models\SystemAccount::COLUMNS as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($systemAccounts as $acc)
                                <tr>@foreach (array_keys(\App\Models\SystemAccount::COLUMNS) as $field)<td>{{ $acc->{$field} }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                <a href="{{ route('system-accounts.index', ['system' => $r->repair_category_id]) }}" style="display:inline-block;margin-top:10px;font-size:13px;font-weight:600;text-decoration:none">Системийн бүх хэрэглэгчийг харах →</a>
            </div>
        @endif

        @if ($r->canBeApprovedBy($me))
            @php [$yes, $no] = AccessRequest::DECISIONS[$r->stage()]; @endphp
            <div class="panel action-card no-print">
                <h3 class="card-title">{{ AccessRequest::STAGES[$r->stage()] }} · шийдвэрлэх</h3>
                <form method="POST" action="{{ route('access-requests.approve', $r) }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="note">{{ $r->stage() === 'chief' ? 'Зөвшөөрлийн нөхцөл, хязгаарлалт (заавал биш)' : 'Тайлбар (заавал биш)' }}</label>
                        <textarea id="note" name="note" class="input" rows="2" maxlength="2000">{{ old('note') }}</textarea>
                    </div>
                    <div class="form-actions"><button type="submit" class="btn btn-success">{{ $r->stage() === 'chief' ? 'Батлах' : ($r->stage() === 'security' ? 'Нийцсэн' : 'Зөвшөөрөх') }}</button></div>
                </form>
                <form method="POST" action="{{ route('access-requests.reject', $r) }}" style="margin-top: 16px" data-confirm="Хүсэлтийг {{ mb_strtolower($no) }} гэж шийдвэрлэх үү?">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="reject_reason">{{ $no }} үндэслэл</label>
                        <textarea id="reject_reason" name="reject_reason" class="input" rows="2" maxlength="2000">{{ old('reject_reason') }}</textarea>
                        @error('reject_reason') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-actions"><button type="submit" class="btn btn-danger">{{ $r->stage() === 'chief' ? 'Татгалзах' : ($r->stage() === 'security' ? 'Нийцээгүй' : 'Буцаах') }}</button></div>
                </form>
            </div>
        @elseif ($r->canBeExecutedBy($me))
            {{-- 6. Гүйцэтгэл --}}
            <form method="POST" action="{{ route('access-requests.execute', $r) }}" class="panel action-card no-print">
                @csrf
                @method('PUT')
                <h3 class="card-title">Гүйцэтгэл бүртгэх</h3>
                <p style="margin: -4px 0 12px">Бүх шатанд батлагдсан. Хүсэлтэд заасан хүрээнээс хэтрүүлэхгүйгээр гүйцэтгэнэ (журмын 3.6).</p>
                <div class="field">
                    <label>Гүйцэтгэсэн үйлдэл <span style="color:var(--danger)">*</span></label>
                    <div class="choices">
                        @foreach (AccessRequest::EXEC_ACTIONS as $key => $label)
                            <label><input type="radio" name="exec_action" value="{{ $key }}" @checked(old('exec_action', $r->defaultExecAction()) === $key)> {{ $label }}</label>
                        @endforeach
                    </div>
                    @error('exec_action') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label>Хүсэлтийн төлөв <span style="color:var(--danger)">*</span></label>
                    <div class="choices">
                        @foreach (AccessRequest::EXEC_RESULTS as $key => $label)
                            <label><input type="radio" name="exec_result" value="{{ $key }}" @checked(old('exec_result', 'full') === $key)> {{ $label }}</label>
                        @endforeach
                    </div>
                    @error('exec_result') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="account_id">Хэрэглэгчийн ID</label>
                        <input id="account_id" name="account_id" class="input" value="{{ old('account_id', $r->account_id) }}" maxlength="255">
                        @error('account_id') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="executed_at">Гүйцэтгэсэн огноо <span style="color:var(--danger)">*</span></label>
                        <input id="executed_at" name="executed_at" type="datetime-local" class="input" value="{{ old('executed_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}">
                        @error('executed_at') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="field">
                    <label for="exec_rights">Бодитоор олгосон эрх</label>
                    <textarea id="exec_rights" name="exec_rights" class="input" rows="2" maxlength="5000">{{ old('exec_rights') }}</textarea>
                    @error('exec_rights') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="exec_note">Тайлбар (хэсэгчлэн эсвэл боломжгүй бол шалтгаан)</label>
                    <textarea id="exec_note" name="exec_note" class="input" rows="2" maxlength="5000">{{ old('exec_note') }}</textarea>
                    @error('exec_note') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="instructions">Хэрэглэгчид өгөх заавар</label>
                    <textarea id="instructions" name="instructions" class="input" rows="2" maxlength="5000" placeholder="Жишээ: VPN-ээр холбогдоод нэвтэрнэ.">{{ old('instructions') }}</textarea>
                    <div class="field-hint">Нууц үгийг энд бичихгүй — хэрэглэгчид системээс гадуур өгнө.</div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-success">Гүйцэтгэл бүртгэх</button></div>
            </form>
        @endif

        {{-- Тогтмол хяналт: хянасан, түдгэлзүүлэх, цуцлах --}}
        @if ($r->canBeAuditedBy($me))
            <div class="panel action-card no-print">
                <h3 class="card-title">Тогтмол хяналт</h3>
                <p style="margin: -4px 0 12px">
                    Сүүлд хянасан: {{ ($r->last_reviewed_at ?? $r->granted_at)?->format('Y-m-d') }} ·
                    {{ $r->isPrivileged() ? 'Админ / давуу эрх — улирал тутам' : 'Энгийн эрх — хагас жил тутам' }} хянана
                    @if ($r->needsReview()) · <strong style="color:var(--danger)">хянах хугацаа хэтэрсэн</strong> @endif
                </p>
                <form method="POST" action="{{ route('access-requests.review', $r) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-ghost">Зохистой ашиглаж байгааг шалгасан</button>
                </form>
                <form method="POST" action="{{ route('access-requests.revoke', $r) }}" style="margin-top: 16px" data-confirm="Эрхийг түдгэлзүүлэх / цуцлах уу? Систем хариуцсан ажилтанд хаахаар мэдэгдэнэ.">
                    @csrf
                    @method('PUT')
                    <div class="grid-2">
                        <div class="field">
                            <label for="revoke_reason">Шалтгаан</label>
                            <select id="revoke_reason" name="revoke_reason" class="input" required>
                                <option value="">— Сонгох —</option>
                                @foreach (AccessRequest::REVOKE_REASONS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('revoke_reason') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('revoke_reason') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="revoke_note">Тайлбар</label>
                            <input id="revoke_note" name="revoke_note" class="input" maxlength="2000" value="{{ old('revoke_note') }}">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="mode" value="suspended" class="btn btn-ghost">Түр түдгэлзүүлэх</button>
                        <button type="submit" name="mode" value="revoked" class="btn btn-danger">Эрх цуцлах</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <aside class="side">
        <div class="panel">
            <h3 class="card-title">Явц</h3>
            <ol class="steps">
                @foreach ($r->steps as $step)
                    <li class="a-{{ $step->action }}">
                        <strong>{{ $step->label() }}</strong>
                        {{ $step->created_at?->format('Y-m-d H:i') }}@if ($step->user) · {{ $step->user->name }}@endif
                        @if ($step->note) <div class="note">{{ $step->note }}</div> @endif
                    </li>
                @endforeach
                @if ($r->stage())
                    <li class="pending">
                        <strong>{{ AccessRequest::STAGES[$r->stage()] }} · хүлээгдэж байна</strong>
                        {{ $approvers->isEmpty() ? 'Энэ шатны батлагч бүртгэлгүй — админ шийдвэрлэнэ' : $approvers->pluck('name')->implode(', ') }}
                    </li>
                @elseif ($r->status === 'approved')
                    <li class="pending"><strong>Систем хариуцсан ажилтан · гүйцэтгэх</strong>{{ $r->executors()->pluck('name')->implode(', ') ?: 'Системийн хариуцагч бүртгэлгүй — админ гүйцэтгэнэ' }}</li>
                @elseif ($r->status === 'granted')
                    <li class="pending"><strong>МАБ-ын инженер · тогтмол хяналт</strong>{{ $r->isPrivileged() ? 'Улирал' : 'Хагас жил' }} тутам хянаж, {{ AccessRequest::PASSWORD_MONTHS }} сар тутам нууц үг солих сануулга очно</li>
                @endif
            </ol>
        </div>
    </aside>
</div>
@endsection
