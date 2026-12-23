@extends('layouts.app')

@section('title', $asset->exists ? 'Хөрөнгө засах' : 'Хөрөнгө бүртгэх')

@section('page-styles')
    .form-card { max-width: 1040px; }
    .req { color: var(--danger); font-weight: 700; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 16px; }
    .group-title { margin: 20px 0 10px; font-size: 13px; font-weight: 800; color: var(--table-head); text-transform: uppercase; letter-spacing: .03em; }
    .seg { display: inline-flex; gap: 4px; padding: 4px; background: #eef2f7; border-radius: 10px; flex-wrap: wrap; }
    .seg label { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; color: var(--muted); cursor: pointer; }
    .seg label:has(input:checked) { background: #fff; color: var(--primary); box-shadow: 0 1px 3px rgba(15, 42, 51, .12); }
    .seg input { margin: 0; accent-color: var(--primary); }
    .meta { margin-top: 16px; font-size: 12px; color: var(--muted); }
    .danger-zone { margin-top: 24px; padding-top: 16px; border-top: 1px solid #e8edf3; }
    .btn-danger { background: var(--danger); }
    @media (max-width: 720px) { .grid-3 { grid-template-columns: 1fr; } }
@endsection

@section('page')
<a href="{{ route('assets.index') }}" class="back" style="display:inline-block;font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px">← Хөрөнгийн бүртгэл</a>

<div class="panel form-card">
    <h1>{{ $asset->exists ? 'Хөрөнгө засах' : 'Хөрөнгө бүртгэх' }}</h1>

    <form method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" novalidate>
        @csrf
        @if ($asset->exists) @method('PUT') @endif

        @php
            $text = function (string $name, string $label, ?string $list = null, bool $required = false, string $placeholder = '') use ($asset, $errors) {
                return view('assets._field', compact('name', 'label', 'list', 'required', 'placeholder') + ['value' => old($name, $asset->{$name})]);
            };
        @endphp

        <div class="group-title">Хөрөнгө</div>
        <div class="grid-3">
            {!! $text('asset_type', 'Asset Type — Хөрөнгийн төрөл', 'types', true, 'Firewall, Server, Application…') !!}
            {!! $text('vendor', 'Vendor — Үйлдвэрлэгч', null, false, 'Palo Alto Networks') !!}
            {!! $text('purpose', 'Role / Purpose — Үүрэг, зориулалт', null, false, 'Internet, VPN, Core…') !!}
            {!! $text('model', 'Model — Загвар', null, false, 'PL500') !!}
            {!! $text('software', 'Software / Application', null, false, 'FirewareOS') !!}
            {!! $text('version', 'Version — Хувилбар', null, false, 'v12.0.13') !!}
        </div>

        <div class="group-title">Байршил, сүлжээ</div>
        <div class="grid-3">
            {!! $text('hostname', 'Asset Name / Hostname', null, false, 'FW1') !!}
            {!! $text('location', 'Location — Байршил', 'locations', false, 'Datacenter') !!}
            {!! $text('owner', 'Owner of Asset — Эзэмшигч', 'owners', false, 'IT team') !!}
            {!! $text('public_ip', 'Public IP Address', null, false, '202.131.17.10') !!}
            {!! $text('private_ip', 'Private IP Address', null, false, '192.168.2.1') !!}
            <div class="field">
                <label>Log File Location (SIEM)</label>
                @php $siem = old('siem', $asset->siem === null ? '' : ($asset->siem ? '1' : '0')); @endphp
                <div class="seg" role="radiogroup" aria-label="SIEM">
                    <label><input type="radio" name="siem" value="1" @checked($siem === '1')> Yes</label>
                    <label><input type="radio" name="siem" value="0" @checked($siem === '0')> No</label>
                </div>
                @error('siem') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label for="note">Тайлбар</label>
            <textarea id="note" name="note" class="input" rows="2" maxlength="2000">{{ old('note', $asset->note) }}</textarea>
            @error('note') <div class="error">{{ $message }}</div> @enderror
        </div>

        <datalist id="types">@foreach ($types as $o)<option value="{{ $o }}">@endforeach</datalist>
        <datalist id="locations">@foreach ($locations as $o)<option value="{{ $o }}">@endforeach</datalist>
        <datalist id="owners">@foreach ($owners as $o)<option value="{{ $o }}">@endforeach</datalist>

        <div class="form-actions">
            <button type="submit" class="btn">{{ $asset->exists ? 'Хадгалах' : 'Бүртгэх' }}</button>
            @unless ($asset->exists)
                <button type="submit" name="another" value="1" class="btn btn-ghost">Бүртгээд дараагийнхыг оруулах</button>
            @endunless
            <a href="{{ route('assets.index') }}" class="btn btn-ghost">Болих</a>
        </div>
    </form>

    @if ($asset->exists)
        <div class="meta">
            Бүртгэсэн: {{ $asset->creator?->name ?? '—' }}, {{ $asset->created_at?->format('Y-m-d H:i') }}
            · Сүүлд засварласан: {{ $asset->editor?->name ?? '—' }}, {{ $asset->updated_at?->format('Y-m-d H:i') }}
        </div>
        <form method="POST" action="{{ route('assets.destroy', $asset) }}" class="danger-zone" data-confirm="{{ $asset->hostname ?: $asset->asset_type }}-г бүртгэлээс хасах уу?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Бүртгэлээс хасах</button>
        </form>
    @endif
</div>
@endsection
