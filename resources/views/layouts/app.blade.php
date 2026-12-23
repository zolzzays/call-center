@extends('layouts.base')

@section('styles')
    .shell { display: flex; min-height: 100vh; }
    .sidebar {
        width: 248px; flex-shrink: 0; background: #EAF2FF; border-right: 1px solid #D6E2F5;
        display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh;
    }
    /* Лого, байгууллагын нэр: цэсний дэвсгэртэй ижил, лого ба нэрийн хооронд босоо зураас */
    .sidebar .brand { padding: 0 18px; height: 64px; gap: 12px; border-bottom: 1px solid #D6E2F5; }
    .sidebar .brand-divider { width: 1px; align-self: stretch; margin: 13px 0; background: #b9cbe8; flex-shrink: 0; }
    .nav { padding: 16px 12px; display: flex; flex-direction: column; gap: 4px; flex: 1; overflow-y: auto; }
    .nav-item {
        display: flex; align-items: center; gap: 12px; width: 100%; padding: 10px 12px; border-radius: 6px;
        font: inherit; font-size: 14px; font-weight: 500; color: var(--text); text-decoration: none; text-align: left;
        background: transparent; border: 0; cursor: pointer; transition: background .15s, color .15s;
    }
    .nav-item svg { flex-shrink: 0; color: #5f7396; }
    .nav-item:hover { background: #dce8fc; }
    .nav-item.active { background: #fff; color: var(--primary); font-weight: 600; box-shadow: 0 1px 2px rgba(15, 42, 85, .08); }
    .nav-item.active svg { color: var(--primary); }
    .nav-item.parent-active { color: var(--primary); font-weight: 600; }
    .nav-item.parent-active svg { color: var(--primary); }
    .nav-item .chevron { margin-left: auto; transition: transform .2s; }
    .nav-group.open .chevron { transform: rotate(180deg); }
    .submenu { display: none; flex-direction: column; gap: 2px; margin: 2px 0 4px 21px; padding-left: 12px; border-left: 1px solid #c9d9f2; }
    .nav-group.open .submenu { display: flex; }
    .submenu a {
        padding: 8px 12px; border-radius: 6px; font-size: 14px; color: var(--muted); text-decoration: none;
        transition: background .15s, color .15s;
    }
    .submenu a:hover { background: #dce8fc; color: var(--text); }
    .nav-count { margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--danger); color: #fff; font-size: 11px; font-weight: 700; text-align: center; }
    .submenu a.active { background: #fff; color: var(--primary); font-weight: 600; }

    /* Дээд мөрний баруун тал: хэрэглэгч, гарах */
    .topbar-user { margin-left: auto; display: flex; align-items: center; gap: 8px; min-width: 0; }
    .topbar-user .who {
        display: flex; align-items: center; gap: 8px; min-width: 0; padding: 6px 10px; border-radius: 8px;
        font-size: 13px; text-decoration: none; color: var(--text);
    }
    .topbar-user .who:hover, .topbar-user .who.active { background: #f1f5fa; }
    .topbar-user .who-text { display: flex; flex-direction: column; min-width: 0; line-height: 1.3; text-align: right; }
    .topbar-user .who strong, .topbar-user .who small { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .topbar-user .who strong { color: var(--navy); }
    .topbar-user .who small { font-size: 12px; color: var(--muted); max-width: 260px; }
    .topbar-user form { margin: 0; }
    .topbar-user .btn { height: 36px; padding: 0 14px; }

    .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .topbar {
        height: 64px; background: #fff; border-bottom: 1px solid #dfe6ef;
        display: flex; align-items: center; gap: 12px; padding: 0 24px;
    }
    .topbar h2 { margin: 0; font-size: 17px; font-weight: 800; color: var(--navy); }
    .menu-toggle { display: none; border: 0; background: transparent; cursor: pointer; padding: 6px; color: var(--navy); }
    .backdrop { display: none; }

    .badge {
        display: inline-block; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 999px;
        text-transform: uppercase; letter-spacing: .04em;
    }
    .badge-admin { background: #e8f0fe; color: var(--primary); }
    .badge-user { background: #eef1f4; color: var(--muted); }
    .badge-on { background: #e7f5ec; color: var(--excel); }
    .badge-off { background: #fdecea; color: var(--danger); }
    /* Төлөв, яаралтай байдлын тэмдэг: цагаан дэвсгэр, өнгөт хүрээ */
    .badge-normal, .badge-urgent, .badge-critical, .badge-new, .badge-assigned, .badge-postponed, .badge-returned, .badge-closed {
        background: #fff; border: 1px solid currentColor; text-transform: none; letter-spacing: 0; font-size: 11px; padding: 2px 8px;
    }
    .badge-normal { color: #2563eb; }
    .badge-urgent { color: #c2650a; }
    .badge-critical { color: #d93a3f; }
    .badge-new { color: #2f6fb0; }
    .badge-assigned { color: #6d5bd0; }
    .badge-postponed { color: #b7791f; }
    .badge-returned { color: #c2410c; }
    .badge-closed { color: var(--excel); }

    .container { width: 100%; max-width: 1100px; padding: 32px 24px; }
    /* Олон баганатай хүснэгттэй хуудсанд: @section('container', 'wide') */
    .container.wide { max-width: 1600px; }
    .panel { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: var(--card-radius); padding: 20px; box-shadow: var(--card-shadow); }
    .panel + .panel { margin-top: 20px; }
    .panel h1 { margin: 0 0 6px; font-size: 22px; font-weight: 800; color: var(--navy); }
    .panel h3 { margin: 0 0 6px; font-size: 16px; font-weight: 700; color: var(--card-title); }
    .panel p { margin: 0; color: var(--muted); font-size: 13px; }
    .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .toolbar { display: flex; gap: 8px; flex-wrap: wrap; }
    .toolbar .input { width: 240px; }

    .table-wrap { overflow-x: auto; margin-top: 20px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e8edf3; }
    td { vertical-align: middle; }
    th { color: var(--table-head); font-weight: 700; font-size: 12px; white-space: nowrap; background: var(--th-bg); border-bottom-color: #e2e9eb; }
    th:first-child { border-top-left-radius: 8px; }
    th:last-child { border-top-right-radius: 8px; }
    tbody tr { transition: background .12s; }
    tbody tr:hover { background: #f7faff; }
    td.actions { text-align: right; white-space: nowrap; }
    td.actions form { display: inline; }
    .empty { text-align: center; color: var(--muted); padding: 32px 12px; }
    .link-btn { background: none; border: 0; padding: 4px 8px; font: inherit; font-size: 13px; font-weight: 600; color: var(--primary); cursor: pointer; text-decoration: none; }
    .link-btn.danger { color: var(--danger); }
    .link-btn:hover { text-decoration: underline; }

    .form { margin-top: 20px; max-width: 520px; }
    .form.form-wide { max-width: 760px; }
    .form-section { border: 1px solid var(--card-border); border-radius: var(--card-radius); padding: 20px 20px 4px; margin-bottom: 18px; background: #fff; box-shadow: var(--card-shadow); }
    .panel .form-section-title { margin: 0 0 16px; font-size: 13px; font-weight: 800; color: var(--card-title); text-transform: uppercase; letter-spacing: .02em; }
    /* Хянах самбарын картын гарчиг: том үсэг, тод, доор нь цэнхэр тайлбар */
    .tile-title { margin: 0; font-size: 13px; font-weight: 800; color: var(--card-title); text-transform: uppercase; letter-spacing: .02em; line-height: 1.3; }
    .tile-sub { display: block; margin-top: 3px; font-size: 11px; font-weight: 600; color: var(--primary); text-transform: none; letter-spacing: 0; }
    /* Хүрээтэй тоон хайрцаг */
    .sbox { display: block; border: 1px solid var(--card-border); border-radius: 12px; padding: 10px 14px; background: #fff; text-decoration: none; color: inherit; text-align: center; transition: border-color .15s, background .15s; }
    a.sbox:hover { border-color: #c9d6e6; background: #fafcff; }
    .sbox.active { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
    .sbox-label { display: block; font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sbox-value { display: block; font-size: 20px; font-weight: 800; color: var(--navy); margin-top: 2px; font-variant-numeric: tabular-nums; }
    .req { color: var(--danger); font-weight: 700; }
    .field { margin-bottom: 18px; }
    .field > label { display: block; font-size: 13px; font-weight: 600; color: var(--label); margin-bottom: 8px; }
    .input {
        width: 100%; height: 40px; padding: 0 12px; font: inherit; font-size: 14px; color: var(--text);
        background: var(--input-bg); border: 1px solid var(--border); border-radius: 8px; outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .input:hover:not(:disabled):not([readonly]) { border-color: #a9bdd6; }
    select.input {
        appearance: none; -webkit-appearance: none; padding-right: 36px; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%235b6676' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center;
    }
    input[type=file].input { height: auto; padding: 8px; cursor: pointer; }
    input[type=file].input::file-selector-button { font: inherit; font-size: 13px; font-weight: 600; margin-right: 12px; padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; background: #fff; color: var(--primary); cursor: pointer; }
    textarea.input { height: auto; min-height: 90px; padding: 10px 12px; resize: vertical; }
    .input:focus { border-color: var(--primary); background-color: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .15); }
    .input[readonly], .input:disabled { color: var(--muted); background-color: #eceff3; cursor: not-allowed; }
    .switch { display: inline-flex; align-items: center; gap: 10px; height: 42px; font-size: 14px; cursor: pointer; user-select: none; }
    .switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .switch-track { position: relative; width: 40px; height: 22px; border-radius: 999px; background: #c5cfdb; transition: background .15s; flex-shrink: 0; }
    .switch-track::after { content: ''; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); transition: transform .15s; }
    .switch input:checked + .switch-track { background: var(--primary); }
    .switch input:checked + .switch-track::after { transform: translateX(18px); }
    .switch input:focus-visible + .switch-track { box-shadow: 0 0 0 3px rgba(37, 99, 235, .25); }
    .switch input:disabled + .switch-track { opacity: .5; cursor: not-allowed; }
    .field-hint { font-size: 12px; color: var(--muted); margin-top: 6px; }
    .error { color: var(--danger); font-size: 12px; margin-top: 6px; }
    .check { display: inline-flex; align-items: center; gap: 10px; font-size: 14px; cursor: pointer; }
    .check input { width: 15px; height: 15px; margin: 0; accent-color: var(--primary); }
    .form-actions { display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }

    .flash { font-size: 14px; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border: 1px solid; }
    .flash-success { background: #e7f5ec; color: var(--excel); border-color: #bfe3cd; }
    .flash-error { background: var(--danger-bg); color: var(--danger); border-color: #f3c4bd; }
    .pagination { margin-top: 16px; font-size: 14px; }
    .pagination ul { display: flex; gap: 8px; list-style: none; margin: 0; padding: 0; justify-content: flex-end; }
    .pagination li > a, .pagination li > span {
        display: inline-flex; align-items: center; height: 36px; padding: 0 14px; border-radius: 8px;
        border: 1px solid var(--border); background: #fff; color: var(--primary); font-weight: 600; text-decoration: none;
    }
    .pagination li > a:hover { background: #eef4ff; }
    .pagination li.disabled > span { color: #9aa4b2; background: #f5f7fa; cursor: not-allowed; }
    .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

    /* Мэдэгдлийн хонх */
    .ntf { position: relative; }
    .ntf-btn {
        position: relative; display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px;
        border-radius: 10px; border: 0; background: transparent; color: var(--navy); cursor: pointer;
    }
    .ntf-btn:hover, .ntf.open .ntf-btn { background: #f1f5fa; }
    .ntf-count {
        position: absolute; top: 3px; right: 2px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px;
        background: var(--danger); color: #fff; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center;
        box-shadow: 0 0 0 2px #fff;
    }
    .ntf-count[hidden] { display: none; }
    .ntf-panel {
        display: none; position: absolute; right: 0; top: calc(100% + 8px); z-index: 30; width: 380px; max-width: calc(100vw - 32px);
        background: #fff; border: 1px solid var(--card-border); border-radius: 12px; box-shadow: 0 12px 32px rgba(15, 42, 51, .16);
        overflow: hidden;
    }
    .ntf.open .ntf-panel { display: block; }
    .ntf-head { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #e8edf3; }
    .ntf-head strong { color: var(--navy); font-size: 15px; }
    .ntf-head button { border: 0; background: none; color: var(--primary); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; padding: 0; }
    .ntf-list { max-height: 420px; overflow-y: auto; }
    .ntf-item { display: flex; gap: 10px; padding: 12px 16px; text-decoration: none; color: var(--text); border-bottom: 1px solid #f0f3f7; }
    .ntf-item:hover { background: #f8fafc; }
    .ntf-item.unread { background: #f2f7ff; }
    .ntf-item.unread:hover { background: #e9f1ff; }
    .ntf-dot { flex-shrink: 0; width: 9px; height: 9px; margin-top: 6px; border-radius: 50%; background: #c3ccd6; }
    .ntf-item.unread .ntf-dot { background: var(--primary); }
    .ntf-item.unread .ntf-dot.ntf-camera { background: var(--chart-2); }
    .ntf-item.unread .ntf-dot.ntf-ticket { background: var(--chart-1); }
    .ntf-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .ntf-text strong { font-size: 14px; font-weight: 600; color: var(--navy); }
    .ntf-item.unread .ntf-text strong { font-weight: 800; }
    .ntf-body { font-size: 13px; color: var(--muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .ntf-text small { font-size: 12px; color: #8a96a0; }
    .ntf-empty { padding: 28px 16px; text-align: center; color: var(--muted); font-size: 14px; }
    .ntf-foot { display: block; padding: 11px 16px; text-align: center; font-size: 13px; font-weight: 600; text-decoration: none; border-top: 1px solid #e8edf3; }
    .ntf-toast {
        position: fixed; right: 20px; bottom: 20px; z-index: 40; max-width: 360px; padding: 14px 16px; border-radius: 12px;
        background: var(--navy); color: #fff; box-shadow: 0 12px 32px rgba(15, 42, 51, .28); text-decoration: none;
        font-size: 14px; line-height: 1.4; transform: translateY(16px); opacity: 0; transition: opacity .2s, transform .2s;
    }
    .ntf-toast.show { transform: none; opacity: 1; }
    .ntf-toast small { display: block; color: #b9c7cf; font-size: 12px; margin-bottom: 2px; }

    @media (max-width: 900px) {
        .sidebar { position: fixed; left: 0; top: 0; z-index: 20; transform: translateX(-100%); transition: transform .2s; }
        .shell.nav-open .sidebar { transform: none; }
        .shell.nav-open .backdrop { display: block; position: fixed; inset: 0; background: rgba(15, 30, 50, .35); z-index: 10; }
        .menu-toggle { display: inline-flex; }
        .topbar { padding: 0 16px; }
        .topbar h2 { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
        .topbar-user .badge { display: none; }
        .ntf-panel { position: fixed; left: 16px; right: 16px; top: 64px; width: auto; max-width: none; }
        .container { padding: 20px 16px; }
        .toolbar .input { width: 100%; }
        .grid-2 { grid-template-columns: 1fr; }
        .panel { padding: 20px 16px; }
        .form-section { padding: 16px 14px 2px; }
    }
    @yield('page-styles')
@endsection

@php
    $user = auth()->user();
    $dashboardRoute = $user->isAdmin() ? 'admin.dashboard' : 'dashboard';
    $settingsMenu = [
        'settings.users' => 'Хэрэглэгч',
        'settings.roles' => 'Эрхийн түвшин',
        'settings.positions' => 'Албан тушаал',
        'settings.departments' => 'Алба, хэлтэс',
        'settings.repair-types' => 'Засвар төрөл',
        'settings.repair-categories' => 'Засвар ангилал',
        'settings.system-modules' => 'Системийн модуль',
        'settings.access-types' => 'Хандах эрхийн түвшин',
        'settings.access-request-types' => 'Хүсэлтийн төрөл',
    ];
    $settingsOpen = request()->routeIs('settings.*');
    // МАБ-ын хандах эрхийн хүсэлтээс энэ хэрэглэгчийн батлах ёстой нь
    $mabAwaiting = \App\Models\AccessRequest::awaiting($user)->count() + \App\Models\CameraRequest::awaiting($user)->count();
    $mabMenu = ['access-requests' => 'Хандах эрхийн хүсэлт', 'camera-requests' => 'Камерын бичлэг'];
    if (\App\Models\Asset::canView($user)) {
        $mabMenu['assets'] = 'Хөрөнгийн бүртгэл';
    }
    if (\App\Models\SystemAccount::canView($user)) {
        $mabMenu['system-accounts'] = 'Хэрэглэгчийн бүртгэл';
    }
    $mabOpen = request()->routeIs('access-requests.*', 'camera-requests.*', 'assets.*', 'system-accounts.*');
    // «Хэрэглэгч» эрхтэй хүнд МАБ цэс харагдахгүй; албан тушаалаар МАБ-ын үүрэгтэй эсвэл батлах хүсэлттэй бол харагдана
    $showMab = ! $user->hasRole(\App\Models\Role::USER) || $user->position?->access_role || $mabAwaiting > 0;
@endphp

@section('content')
<div class="shell" id="shell">
    <aside class="sidebar">
        <a href="{{ url('/') }}" class="brand">
            @include('partials.brand-logo')
            <span class="brand-divider" aria-hidden="true"></span>
            <span class="brand-name">Диспетчерийн үндэсний төв</span>
        </a>

        <nav class="nav">
            <a href="{{ route($dashboardRoute) }}" class="nav-item {{ request()->routeIs($dashboardRoute) ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Хянах самбар
            </a>
            {{-- Хүсэлт илгээх маягт «Миний хүсэлтүүд» хуудасны баруун дээд товчоор нээгдэнэ --}}
            <a href="{{ route('tickets.index') }}" class="nav-item {{ request()->routeIs('tickets.index', 'tickets.show', 'tickets.create') ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                {{ $user->isAdmin() ? 'Хүсэлт илгээх' : ($user->isAssignee() ? 'Ирсэн хүсэлт' : 'Миний хүсэлтүүд') }}
            </a>
            @if ($user->isAdmin() || $user->isAssignee())
                <a href="{{ route('reports.tickets') }}" class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v2M11 11v6M15 7v10M19 12v5"/></svg>
                    Тайлан
                </a>
            @endif
            @if ($showMab)
            <div class="nav-group {{ $mabOpen ? 'open' : '' }}">
                <button type="button" class="nav-item {{ $mabOpen ? 'parent-active' : '' }}" data-nav-toggle aria-expanded="{{ $mabOpen ? 'true' : 'false' }}" aria-controls="mabMenu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    МАБ
                    @if ($mabAwaiting > 0) <span class="nav-count" title="Батлах хүсэлт">{{ $mabAwaiting }}</span> @endif
                    <svg class="chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" @if ($mabAwaiting > 0) style="margin-left:6px" @endif><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="submenu" id="mabMenu">
                    @foreach ($mabMenu as $route => $label)
                        <a href="{{ route($route.'.index') }}" class="{{ request()->routeIs($route.'.*') ? 'active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            @endif

            @if ($user->isAdmin())
                <div class="nav-group {{ $settingsOpen ? 'open' : '' }}">
                    <button type="button" class="nav-item {{ $settingsOpen ? 'parent-active' : '' }}" data-nav-toggle aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}" aria-controls="settingsMenu">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        Тохиргоо
                        <svg class="chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="submenu" id="settingsMenu">
                        @foreach ($settingsMenu as $route => $label)
                            <a href="{{ route($route.'.index') }}" class="{{ request()->routeIs($route.'.*') ? 'active' : '' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </nav>
    </aside>
    <div class="backdrop" id="backdrop"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Цэс нээх">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <h2>@yield('title')</h2>

            <div class="topbar-user">
                @php
                    $unreadCount = $user->unreadNotifications()->count();
                    $latestNotifications = $user->notifications()->limit(8)->get();
                @endphp
                <div class="ntf" id="ntf" data-feed="{{ route('notifications.feed') }}" data-latest="{{ $latestNotifications->first()?->id }}">
                    <button type="button" class="ntf-btn" id="ntfBtn" aria-haspopup="true" aria-expanded="false" aria-label="Мэдэгдэл">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <span class="ntf-count" id="ntfCount" @if (! $unreadCount) hidden @endif>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    </button>
                    <div class="ntf-panel" role="menu">
                        <div class="ntf-head">
                            <strong>Мэдэгдэл</strong>
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <button type="submit">Бүгдийг уншсан</button>
                            </form>
                        </div>
                        <div class="ntf-list" id="ntfList">
                            @include('notifications._list', ['items' => $latestNotifications])
                        </div>
                        <a href="{{ route('notifications.index') }}" class="ntf-foot">Бүх мэдэгдлийг харах</a>
                    </div>
                </div>
                <a href="{{ route('profile') }}" class="who {{ request()->routeIs('profile*') ? 'active' : '' }}" title="Миний профайл">
                    <span class="who-text">
                        <strong>{{ $user->name }}</strong>
                        @if ($user->department) <small>{{ $user->department->name }}</small> @endif
                    </span>
                    <span class="badge {{ $user->isAdmin() ? 'badge-admin' : 'badge-user' }}">{{ $user->role?->name ?? '—' }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Гарах</button>
                </form>
            </div>
        </header>

        <div class="container @yield('container')">
            @if (session('status'))
                <div class="flash flash-success" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="flash flash-error" role="alert">{{ session('error') }}</div>
            @endif

            @yield('page')
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const shell = document.getElementById('shell');
        document.getElementById('menuToggle').addEventListener('click', () => shell.classList.add('nav-open'));
        document.getElementById('backdrop').addEventListener('click', () => shell.classList.remove('nav-open'));

        document.querySelectorAll('[data-nav-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const open = toggle.closest('.nav-group').classList.toggle('open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        // Мэдэгдлийн хонх: нээх/хаах, 30 сек тутам шинэ мэдэгдэл шалгах
        const ntf = document.getElementById('ntf');
        if (ntf) {
            const btn = document.getElementById('ntfBtn');
            const count = document.getElementById('ntfCount');
            const list = document.getElementById('ntfList');
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = ntf.classList.toggle('open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', (e) => {
                if (!ntf.contains(e.target)) { ntf.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') ntf.classList.remove('open'); });

            const toast = (item) => {
                if (!item) return;
                const el = document.createElement('a');
                el.className = 'ntf-toast';
                el.href = item.getAttribute('href');
                el.innerHTML = '<small>Шинэ мэдэгдэл</small>';
                el.appendChild(document.createTextNode(item.querySelector('strong').textContent));
                document.body.appendChild(el);
                requestAnimationFrame(() => el.classList.add('show'));
                setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 300); }, 8000);
            };

            const poll = () => {
                if (document.hidden) return;
                fetch(ntf.dataset.feed, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => r.ok ? r.json() : null)
                    .then((d) => {
                        if (!d) return;
                        count.hidden = d.count === 0;
                        count.textContent = d.count > 99 ? '99+' : d.count;
                        list.innerHTML = d.html;
                        if (d.latest && d.latest !== ntf.dataset.latest) {
                            ntf.dataset.latest = d.latest;
                            toast(list.querySelector('.ntf-item.unread'));
                        }
                        document.title = (d.count ? '(' + d.count + ') ' : '') + document.title.replace(/^\(\d+\+?\) /, '');
                    })
                    .catch(() => {});
            };
            setInterval(poll, 30000);
            document.addEventListener('visibilitychange', poll);
        }

        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (!confirm(form.dataset.confirm)) e.preventDefault();
            });
        });
    })();
</script>
@endsection
