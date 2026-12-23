@extends('layouts.app')

@section('title', 'Хандах эрх хүсэх')

@section('page-styles')
    .form-card { max-width: 860px; }
    .req { color: var(--danger); font-weight: 700; }
    .annex { text-align: right; font-size: 12px; color: var(--muted); margin: 0 0 4px; }
    .form-head { text-align: center; margin: 0 0 6px; }
    .form-head h1 { margin: 0; font-size: 20px; }
    .form-head p { margin: 4px 0 0; font-size: 13px; }
    .flow { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; align-items: center; margin: 12px 0 20px; font-size: 13px; color: var(--muted); }
    .flow span { background: #eef2f7; color: var(--navy); padding: 4px 10px; border-radius: 999px; font-weight: 600; }
    .sec { border: 1px solid var(--card-border); border-radius: 12px; padding: 18px 18px 2px; margin-bottom: 18px; }
    .sec-title { margin: 0 0 14px; font-size: 14px; font-weight: 800; color: var(--card-title); }
    .sec-hint { margin: -8px 0 14px; font-size: 12px; color: var(--muted); }
    .choices { display: grid; gap: 8px; padding: 4px 0; }
    .choices label { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; }
    .choices input[type=radio] { width: 16px; height: 16px; margin: 0; accent-color: var(--primary); }
    .other-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .other-row .input { flex: 1; min-width: 220px; }
    .info { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; margin-bottom: 16px; font-size: 14px; }
    .info > div > span { display: block; font-size: 12px; color: var(--muted); margin-bottom: 2px; }
    .info strong { font-weight: 600; color: var(--navy); }
    .confirm { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 10px; background: #f6f8fb; font-size: 14px; line-height: 1.5; cursor: pointer; }
    .confirm input { margin-top: 3px; width: 16px; height: 16px; accent-color: var(--primary); flex-shrink: 0; }
    .note { font-size: 13px; color: var(--muted); font-style: italic; margin: 0 0 16px; }
    .modules { display: grid; gap: 12px; padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; background: #fbfcfe; max-height: 420px; overflow-y: auto; }
    .mod-group legend, .mod-group > label.group { display: flex; align-items: center; gap: 8px; font-weight: 700; color: var(--navy); font-size: 14px; cursor: pointer; }
    .mod-group { border: 0; margin: 0; padding: 0; }
    .mod-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 4px 16px; margin: 6px 0 0 24px; }
    .mod-list label { display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; padding: 2px 0; }
    .modules input[type=checkbox] { width: 15px; height: 15px; margin: 0; accent-color: var(--primary); }
    @media (max-width: 760px) { .info { grid-template-columns: 1fr; } }
@endsection

@section('page')
<div class="panel form-card">
    <p class="annex">«Мэдээллийн аюулгүй байдлын хандах эрхийн журам»-ын Хавсралт 1</p>
    <div class="form-head">
        <h1>Мэдээллийн системд хандах эрхийн маягт</h1>
        <p>Хүсэлтийн дугаар илгээх үед автоматаар олгогдоно.</p>
    </div>
    <div class="flow" aria-label="Баталгаажуулах дараалал">
        <span>Нэгжийн удирдлага</span> → <span>МАБ-ын инженер</span> → <span>МАБ хариуцсан нэгжийн удирдлага</span> → <span>Ерөнхий диспетчер</span> → <span>Систем хариуцсан ажилтан</span>
    </div>

    <form method="POST" action="{{ route('access-requests.store') }}" novalidate>
        @csrf

        {{-- Хүсэлтийн төрөл --}}
        <div class="sec">
            <h2 class="sec-title">Хүсэлтийн төрөл <span class="req">*</span></h2>
            <div class="field">
                <div class="choices">
                    @foreach ($requestTypes as $id => $name)
                        <label><input type="radio" name="request_type_id" value="{{ $id }}" @checked((int) old('request_type_id') === $id) required> {{ $name }}</label>
                    @endforeach
                </div>
                @error('request_type_id') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- 1. Ерөнхий мэдээлэл --}}
        <div class="sec">
            <h2 class="sec-title">1. Ерөнхий мэдээлэл</h2>
            <div class="info">
                <div><span>Овог, нэр</span><strong>{{ $me->name }}</strong></div>
                <div><span>Алба нэгж</span><strong>{{ $me->department?->name ?? '—' }}</strong></div>
                <div><span>Албан тушаал</span><strong>{{ $me->position?->name ?? '—' }}</strong></div>
            </div>
            <div class="info" style="align-items: start">
                <div class="field" style="margin: 0">
                    <label for="phone">Утас <span class="req">*</span></label>
                    <input id="phone" name="phone" class="input" value="{{ old('phone', $phone) }}" maxlength="50" inputmode="tel" required>
                    @error('phone') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div><span>И-мэйл</span><strong>{{ $me->email ?? '—' }}</strong></div>
            </div>
        </div>

        {{-- 2. Хандах эрхийн мэдээлэл --}}
        <div class="sec">
            <h2 class="sec-title">2. Хандах эрхийн мэдээлэл</h2>

            <div class="field">
                <label for="repair_category_id">Хандах системийн нэр <span class="req">*</span></label>
                <select id="repair_category_id" name="repair_category_id" class="input" required>
                    <option value="">— Систем сонгох —</option>
                    @foreach ($systems as $type => $items)
                        <optgroup label="{{ $type }}">
                            @foreach ($items as $s)
                                <option value="{{ $s->id }}" @selected((int) old('repair_category_id') === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('repair_category_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            {{-- Сонгосон системийн модулиуд (JS-ээр бөглөнө) --}}
            <div class="field" id="modulesField" hidden>
                <label>Модулиуд <span class="req">*</span></label>
                <div class="field-hint" style="margin: 0 0 8px">Хандах эрх хүсэж буй модулиудаа сонгоно уу. Бүлгийн нэр дээр дарж бүгдийг сонгоно.</div>
                <div class="modules" id="modulesBox"></div>
                @error('modules') <div class="error">{{ $message }}</div> @enderror
                @error('modules.*') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label>Хандах эрхийн түвшин (сонгох) <span class="req">*</span></label>
                <div class="choices">
                    @foreach ($accessTypes as $t)
                        <label><input type="radio" name="access_type_id" value="{{ $t->id }}" @checked((string) old('access_type_id') === (string) $t->id) required> {{ $t->name }}</label>
                    @endforeach
                    <div class="other-row">
                        <label><input type="radio" name="access_type_id" value="other" @checked(old('access_type_id') === 'other')> Бусад (тайлбар):</label>
                        <input id="access_other" name="access_other" class="input" value="{{ old('access_other') }}" maxlength="255" aria-label="Бусад түвшний тайлбар">
                    </div>
                </div>
                @error('access_type_id') <div class="error">{{ $message }}</div> @enderror
                @error('access_other') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- 3. Хандах эх үүсвэр болон орон зай, хугацаа --}}
        <div class="sec">
            <h2 class="sec-title">3. Хандах эх үүсвэр болон орон зай, хугацаа <span class="req">*</span></h2>
            <div class="field">
                <textarea id="scope" name="scope" class="input" rows="2" maxlength="5000" required aria-label="Хандах эх үүсвэр болон орон зай, хугацаа"
                          placeholder="Жишээ: Гадаад болон дотоод сүлжээнээс, түр хугацаанд">{{ old('scope') }}</textarea>
                @error('scope') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field" style="max-width: 280px">
                <label for="ends_on">Эрх дуусах хугацаа</label>
                <input id="ends_on" name="ends_on" type="datetime-local" class="input" value="{{ old('ends_on') }}" min="{{ now()->format('Y-m-d\TH:i') }}">
                <div class="field-hint">Түр хугацааны эрхэд заана. Хоосон бол байнгын эрх.</div>
                @error('ends_on') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- 4. Зорилго --}}
        <div class="sec">
            <h2 class="sec-title">4. Зорилго</h2>
            <div class="field">
                <label for="reason">Хандах эрх авах зорилго <span class="req">*</span></label>
                <textarea id="reason" name="reason" class="input" rows="3" maxlength="5000" required>{{ old('reason') }}</textarea>
                @error('reason') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Ажилтны үүрэг --}}
        <div class="field">
            <label class="confirm">
                <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>
                <span>Танилт, нэвтрэлтийн эрхийн мэдээллийг бусдад дамжуулахгүй, тараахгүй байх үүргээ хүлээн зөвшөөрч байна.</span>
            </label>
            @error('confirm') <div class="error">{{ $message }}</div> @enderror
        </div>
        <p class="note">Тайлбар: Маягтыг бүрэн бөглөсөн байх шаардлагатай. Эрх олголтын хүсэлтийг зөвшөөрсний дараа системд хандах эрх нээгдэнэ.</p>

        <div class="form-actions">
            <button type="submit" class="btn">Илгээх</button>
            <a href="{{ route('access-requests.index') }}" class="btn btn-ghost">Болих</a>
        </div>
    </form>
</div>

<script>
    (function () {
        // Систем бүрийн модулиуд: [{id, name, children: [{id, name}]}]
        const modules = @json($modules, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        const oldSelected = new Set(@json(array_map('intval', (array) old('modules', []))));
        const select = document.getElementById('repair_category_id');
        const field = document.getElementById('modulesField');
        const box = document.getElementById('modulesBox');

        const checkbox = (id, name) => {
            const label = document.createElement('label');
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.name = 'modules[]';
            input.value = id;
            input.checked = oldSelected.has(id);
            label.append(input, document.createTextNode(name));
            return label;
        };

        function render() {
            const groups = modules[select.value] || [];
            box.replaceChildren();
            field.hidden = groups.length === 0;

            groups.forEach((group) => {
                const wrap = document.createElement('fieldset');
                wrap.className = 'mod-group';

                if (group.children.length === 0) {
                    // Дэд модульгүй бүлэг өөрөө сонгогдоно
                    wrap.append(checkbox(group.id, group.name));
                    wrap.firstChild.classList.add('group');
                    box.append(wrap);
                    return;
                }

                // Бүлгийн сонголт: дэд модулиудыг бүгдийг сонгох / болиулах
                const legend = document.createElement('legend');
                const all = document.createElement('input');
                all.type = 'checkbox';
                legend.append(all, document.createTextNode(group.name));

                const list = document.createElement('div');
                list.className = 'mod-list';
                group.children.forEach((m) => list.append(checkbox(m.id, m.name)));

                const items = () => [...list.querySelectorAll('input')];
                const sync = () => {
                    const checked = items().filter((i) => i.checked).length;
                    all.checked = checked === items().length;
                    all.indeterminate = checked > 0 && checked < items().length;
                };
                all.addEventListener('change', () => { items().forEach((i) => { i.checked = all.checked; }); sync(); });
                list.addEventListener('change', sync);
                legend.addEventListener('click', (e) => { if (e.target !== all) { all.click(); } });

                wrap.append(legend, list);
                box.append(wrap);
                sync();
            });
        }

        select.addEventListener('change', () => { oldSelected.clear(); render(); });
        render();

        // «Бусад» түвшин: тайлбар бичиж эхлэхэд автоматаар сонгоно
        const otherText = document.getElementById('access_other');
        const otherRadio = document.querySelector('input[name=access_type_id][value=other]');
        otherText.addEventListener('input', () => { if (otherText.value) { otherRadio.checked = true; } });
    })();
</script>
@endsection
