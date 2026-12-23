@extends('layouts.app')

@section('title', 'МАБ · Хөрөнгийн бүртгэл')

@section('page-styles')
    .filters { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
    .filters .input { width: auto; min-width: 150px; }
    .filters .input[type=search] { min-width: 240px; flex: 1; }
    .table-wrap { overflow-x: auto; margin-top: 16px; border: 1px solid #e3e9f1; border-radius: 10px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e8edf3; border-right: 1px solid #eef2f6; vertical-align: middle; }
    th:last-child, td:last-child { border-right: 0; }
    th { color: var(--table-head); font-weight: 700; font-size: 12px; background: var(--th-bg); white-space: nowrap; position: sticky; top: 0; }
    th.siem { background: #e7f5ec; }
    tr[data-href] { cursor: pointer; }
    tr[data-href]:hover td { background: #f8fafc; }
    td.no { color: var(--muted); text-align: center; width: 40px; }
    td.type { font-weight: 700; color: var(--navy); white-space: nowrap; }
    td.mono { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; white-space: nowrap; }
    .yn { display: inline-block; font-size: 12px; font-weight: 700; padding: 2px 10px; border-radius: 999px; }
    .yn-yes { background: #e7f5ec; color: var(--excel); }
    .yn-no { background: var(--danger-bg); color: var(--danger); }
    .muted { color: #a3adb6; }
    .summary { margin-top: 12px; font-size: 13px; color: var(--muted); }
    .empty { text-align: center; padding: 40px 16px; color: var(--muted); }
    .pager { margin-top: 16px; }
@endsection

@section('page')
<a href="{{ route('access-requests.index') }}" class="back" style="display:inline-block;font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px">← МАБ</a>

<div class="panel">
    <div class="panel-head">
        <div>
            <h1>МАБ · Хөрөнгийн бүртгэл</h1>
        </div>
        <div class="toolbar">
            <a href="{{ route('assets.export', request()->query()) }}" class="btn btn-ghost">Excel татах</a>
            @if ($canEdit)
                <a href="{{ route('assets.create') }}" class="btn">+ Хөрөнгө бүртгэх</a>
            @endif
        </div>
    </div>

    <form method="GET" class="filters" role="search">
        <input type="search" name="q" class="input" value="{{ $filters['q'] ?? '' }}" placeholder="Нэр, IP, үйлдвэрлэгч, загвараар хайх">
        <select name="type" class="input" onchange="this.form.submit()">
            <option value="">Бүх төрөл</option>
            @foreach ($types as $t) <option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ $t }}</option> @endforeach
        </select>
        <select name="location" class="input" onchange="this.form.submit()">
            <option value="">Бүх байршил</option>
            @foreach ($locations as $l) <option value="{{ $l }}" @selected(($filters['location'] ?? '') === $l)>{{ $l }}</option> @endforeach
        </select>
        <select name="owner" class="input" onchange="this.form.submit()">
            <option value="">Бүх эзэмшигч</option>
            @foreach ($owners as $o) <option value="{{ $o }}" @selected(($filters['owner'] ?? '') === $o)>{{ $o }}</option> @endforeach
        </select>
        <select name="siem" class="input" onchange="this.form.submit()">
            <option value="">SIEM: бүгд</option>
            <option value="1" @selected(($filters['siem'] ?? '') === '1')>SIEM: Yes</option>
            <option value="0" @selected(($filters['siem'] ?? '') === '0')>SIEM: No</option>
            <option value="none" @selected(($filters['siem'] ?? '') === 'none')>SIEM: тодорхойгүй</option>
        </select>
        <button type="submit" class="btn btn-ghost">Хайх</button>
        @if (array_filter($filters))
            <a href="{{ route('assets.index') }}" class="btn btn-ghost">Цэвэрлэх</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    @foreach (\App\Models\Asset::COLUMNS as $field => $label)
                        <th class="{{ $field === 'siem' ? 'siem' : '' }}">{{ $field === 'siem' ? 'SIEM' : $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($assets as $a)
                    <tr @if ($canEdit) data-href="{{ route('assets.edit', $a) }}" title="Засах" @endif>
                        <td class="no">{{ $assets->firstItem() + $loop->index }}</td>
                        <td class="type">{{ $a->asset_type }}</td>
                        <td>{{ $a->vendor }}</td>
                        <td>{{ $a->purpose }}</td>
                        <td>{{ $a->model }}</td>
                        <td>{{ $a->software }}</td>
                        <td>{{ $a->version }}</td>
                        <td>
                            @if ($canEdit)
                                <a href="{{ route('assets.edit', $a) }}" style="font-weight:600;text-decoration:none">{{ $a->hostname ?: '—' }}</a>
                            @else
                                <strong>{{ $a->hostname ?: '—' }}</strong>
                            @endif
                        </td>
                        <td>{{ $a->location }}</td>
                        <td class="mono">{!! $a->public_ip ? e($a->public_ip) : '<span class="muted">—</span>' !!}</td>
                        <td class="mono">{!! $a->private_ip ? e($a->private_ip) : '<span class="muted">—</span>' !!}</td>
                        <td>{{ $a->owner }}</td>
                        <td>
                            @if ($a->siem === true) <span class="yn yn-yes">Yes</span>
                            @elseif ($a->siem === false) <span class="yn yn-no">No</span>
                            @else <span class="muted">—</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="empty">
                        {{ $total ? 'Шүүлтүүрт тохирох хөрөнгө алга.' : 'Хөрөнгө бүртгэгдээгүй байна.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="summary">Нийт {{ $total }} хөрөнгө{{ array_filter($filters) ? ', шүүлтүүрээр '.$assets->total() : '' }}.</div>
    <div class="pager">{{ $assets->links() }}</div>
</div>

<script>
    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.addEventListener('click', (e) => { if (!e.target.closest('a')) location.href = row.dataset.href; });
    });
</script>
@endsection
