@extends('layouts.app')

@section('title', 'МАБ · Хэрэглэгчийн бүртгэл')

@section('page-styles')
    .filters { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
    .filters .input { width: auto; min-width: 200px; }
    .filters .input[type=search] { min-width: 260px; flex: 1; }
    .import { margin-top: 16px; padding: 16px; border: 1px dashed #b9cbe8; border-radius: 12px; background: #f6f9ff; }
    .import h3 { margin: 0 0 4px; font-size: 15px; color: var(--navy); }
    .import p { margin: 0 0 12px; font-size: 13px; color: var(--muted); }
    .import-row { display: grid; grid-template-columns: minmax(180px, 260px) minmax(220px, 1fr) auto; gap: 10px; align-items: start; }
    .import-row .field { margin: 0; }
    .table-wrap { overflow-x: auto; margin-top: 16px; border: 1px solid #e3e9f1; border-radius: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e8edf3; vertical-align: middle; }
    th { color: var(--table-head); font-weight: 700; font-size: 12px; background: var(--th-bg); white-space: nowrap; }
    tr[data-href] { cursor: pointer; }
    tr[data-href]:hover td { background: #f8fafc; }
    td.no { color: var(--muted); text-align: center; width: 40px; }
    td.sys { font-weight: 700; color: var(--navy); white-space: nowrap; }
    td.mono { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; white-space: nowrap; }
    .empty { text-align: center; padding: 40px 16px; color: var(--muted); }
    .summary { margin-top: 12px; font-size: 13px; color: var(--muted); }
    .pager { margin-top: 16px; }
    @media (max-width: 720px) { .import-row { grid-template-columns: 1fr; } }
@endsection

@section('page')
<div class="panel">
    <div class="panel-head">
        <div>
            <h1>МАБ · Хэрэглэгчийн бүртгэл</h1>
        </div>
        <div class="toolbar">
            <a href="{{ route('system-accounts.template') }}" class="btn btn-ghost">Excel загвар татах</a>
            @if ($editable->isNotEmpty())
                <a href="{{ route('system-accounts.create', ['system' => $systemId]) }}" class="btn">+ Хэрэглэгч нэмэх</a>
            @endif
        </div>
    </div>

    @if ($editable->isNotEmpty())
        <form method="POST" action="{{ route('system-accounts.import') }}" enctype="multipart/form-data" class="import" novalidate>
            @csrf
            <h3>Excel-ээс оруулах</h3>
            <p>Баганууд: Байгууллага, Алба нэгж, Хэрэглэгчийн нэр, Эрхийн зохицуулалт, Нэр, Имэйл. Нууц үгийн багана байвал хадгалахгүй. Ижил хэрэглэгчийн нэртэй мөрийг шинэчилнэ.</p>
            <div class="import-row">
                <div class="field">
                    <select name="repair_category_id" class="input" required aria-label="Систем">
                        <option value="">— Систем сонгох —</option>
                        @foreach ($editable as $s)
                            <option value="{{ $s->id }}" @selected((int) old('repair_category_id', $systemId) === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                    @error('repair_category_id') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <input type="file" name="file" class="input" accept=".xlsx,.csv" required aria-label="Excel файл">
                    @error('file') <div class="error">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn">Оруулах</button>
            </div>
        </form>
    @endif

    <form method="GET" class="filters" role="search">
        <input type="search" name="q" class="input" value="{{ $q }}" placeholder="Хэрэглэгчийн нэр, нэр, имэйл, алба нэгжээр хайх">
        <select name="system" class="input" onchange="this.form.submit()">
            <option value="">Бүх систем</option>
            @foreach ($systems as $s)
                <option value="{{ $s->id }}" @selected($systemId === $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-ghost">Хайх</button>
        @if ($q !== '' || $systemId)
            <a href="{{ route('system-accounts.index') }}" class="btn btn-ghost">Цэвэрлэх</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Систем</th>
                    @foreach (\App\Models\SystemAccount::COLUMNS as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $a)
                    @php $canEdit = $editable->contains('id', $a->repair_category_id); @endphp
                    <tr @if ($canEdit) data-href="{{ route('system-accounts.edit', $a) }}" title="Засах" @endif>
                        <td class="no">{{ $accounts->firstItem() + $loop->index }}</td>
                        <td class="sys">{{ $a->system?->name }}</td>
                        <td>{{ $a->organization }}</td>
                        <td>{{ $a->department }}</td>
                        <td class="mono">
                            @if ($canEdit)
                                <a href="{{ route('system-accounts.edit', $a) }}" style="font-weight:600;text-decoration:none">{{ $a->username }}</a>
                            @else
                                {{ $a->username }}
                            @endif
                        </td>
                        <td>{{ $a->role }}</td>
                        <td>{{ $a->full_name }}</td>
                        <td>{{ $a->email }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">{{ $total ? 'Хайлтад тохирох хэрэглэгч алга.' : 'Хэрэглэгч бүртгэгдээгүй байна.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="summary">Нийт {{ $total }} хэрэглэгч{{ ($q !== '' || $systemId) ? ', шүүлтүүрээр '.$accounts->total() : '' }}.</div>
    <div class="pager">{{ $accounts->links() }}</div>
</div>

<script>
    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.addEventListener('click', (e) => { if (!e.target.closest('a')) location.href = row.dataset.href; });
    });
</script>
@endsection
