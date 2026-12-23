@extends('layouts.app')

@section('title', $account->exists ? 'Хэрэглэгч засах' : 'Хэрэглэгч нэмэх')

@section('page-styles')
    .form-card { max-width: 900px; }
    .req { color: var(--danger); font-weight: 700; }
    .meta { margin-top: 16px; font-size: 12px; color: var(--muted); }
    .danger-zone { margin-top: 24px; padding-top: 16px; border-top: 1px solid #e8edf3; }
    .btn-danger { background: var(--danger); }
@endsection

@section('page')
<a href="{{ route('system-accounts.index', ['system' => $account->repair_category_id]) }}" class="back" style="display:inline-block;font-size:13px;font-weight:600;text-decoration:none;margin-bottom:14px">← Хэрэглэгчийн бүртгэл</a>

<div class="panel form-card">
    <h1>{{ $account->exists ? 'Хэрэглэгч засах' : 'Хэрэглэгч нэмэх' }}</h1>

    <form method="POST" action="{{ $account->exists ? route('system-accounts.update', $account) : route('system-accounts.store') }}" novalidate>
        @csrf
        @if ($account->exists) @method('PUT') @endif

        <div class="grid-2">
            <div class="field">
                <label for="repair_category_id">Систем <span class="req">*</span></label>
                <select id="repair_category_id" name="repair_category_id" class="input" required>
                    <option value="">— Сонгох —</option>
                    @foreach ($editable as $s)
                        <option value="{{ $s->id }}" @selected((int) old('repair_category_id', $account->repair_category_id) === $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
                @error('repair_category_id') <div class="error">{{ $message }}</div> @enderror
            </div>
            @foreach (\App\Models\SystemAccount::COLUMNS as $field => $label)
                <div class="field">
                    <label for="{{ $field }}">{{ $label }} @if ($field === 'username') <span class="req">*</span> @endif</label>
                    <input id="{{ $field }}" name="{{ $field }}" class="input" maxlength="255" value="{{ old($field, $account->{$field}) }}"
                        @if ($field === 'email') type="email" @endif @if ($field === 'username') required autocomplete="off" @endif>
                    @error($field) <div class="error">{{ $message }}</div> @enderror
                </div>
            @endforeach
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">{{ $account->exists ? 'Хадгалах' : 'Нэмэх' }}</button>
            <a href="{{ route('system-accounts.index', ['system' => $account->repair_category_id]) }}" class="btn btn-ghost">Болих</a>
        </div>
    </form>

    @if ($account->exists)
        <div class="meta">Сүүлд засварласан: {{ $account->editor?->name ?? '—' }}, {{ $account->updated_at?->format('Y-m-d H:i') }}</div>
        <form method="POST" action="{{ route('system-accounts.destroy', $account) }}" class="danger-zone" data-confirm="{{ $account->username }}-г бүртгэлээс хасах уу?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Бүртгэлээс хасах</button>
        </form>
    @endif
</div>
@endsection
