@extends('layouts.app')

@section('title', 'Бичлэг шүүх хүсэлт')

@section('page-styles')
    .form-card { max-width: 1040px; }
    .req { color: var(--danger); font-weight: 700; }
    .grid-3 { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 0 16px; }
    .checks { display: flex; gap: 24px; flex-wrap: wrap; padding: 4px 0; }
    .checks label { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; cursor: pointer; }
    .checks input { width: 16px; height: 16px; margin: 0; accent-color: var(--primary); }
    .who { padding: 10px 14px; border-radius: 10px; background: #f6f8fb; font-size: 14px; margin-bottom: 18px; }
    .who span { color: var(--muted); }
    .seg { display: inline-flex; gap: 4px; padding: 4px; background: #eef2f7; border-radius: 10px; flex-wrap: wrap; }
    .seg label { display: flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 8px; font-size: 14px; font-weight: 600; color: var(--muted); cursor: pointer; }
    .seg label:has(input:checked) { background: #fff; color: var(--primary); box-shadow: 0 1px 3px rgba(15, 42, 51, .12); }
    .seg input { margin: 0; accent-color: var(--primary); }
    .camera-pick { display: grid; grid-template-columns: minmax(0, 1fr) 260px; gap: 18px; align-items: start; margin-bottom: 18px; }
    .camera-pick.no-plan { grid-template-columns: minmax(0, 320px); }
    .camera-pick.no-plan .plan { display: none; }
    .plan { position: relative; display: block; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: #fff; }
    .plan img { display: block; width: 100%; height: auto; }
    .plan span { position: absolute; right: 8px; bottom: 8px; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 999px; background: rgba(255, 255, 255, .92); color: var(--primary); box-shadow: 0 1px 3px rgba(0, 0, 0, .15); }
    .camera-fields .input[readonly] { background: #f6f8fb; color: var(--navy); font-weight: 600; }
    @media (max-width: 720px) { .grid-3, .camera-pick { grid-template-columns: 1fr; } }
@endsection

@section('page')
@php $me = auth()->user(); @endphp

<div class="panel form-card">
    <h1>Хяналтын камерын бичлэг шүүх хүсэлт</h1>
    <p>Гүйцэтгэх захирал зөвшөөрсний дараа МТТ-ийн системийн админ инженер бичлэгийг шүүж, мэдээлэл олгоно.</p>

    <div class="who">
        <span>Хүсэлт гаргасан нэгж, ажилтан:</span> <strong>{{ $me->department?->name ? $me->department->name.', ' : '' }}{{ $me->name }}</strong><br>
        <span>Хүсэлт гаргасан огноо:</span> <strong>{{ now()->format('Y-m-d') }}</strong>
    </div>

    <form method="POST" action="{{ route('camera-requests.store') }}" novalidate>
        @csrf

        {{-- 3. Бичлэг шаардлагатай байршил, камерын дугаар --}}
        <div class="field">
            <label>Бичлэг шаардлагатай байршил <span class="req">*</span></label>
            <div class="seg" role="radiogroup" aria-label="Байрлал">
                @foreach ($placements as $key => $label)
                    <label><input type="radio" name="placement" value="{{ $key }}" @checked(old('placement') === $key) required> {{ $label }}</label>
                @endforeach
            </div>
            @error('placement') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="camera-pick" id="cameraPick" hidden>
            <a href="#" target="_blank" class="plan" id="planBox" title="Томоор харах">
                <img id="planImg" src="" alt="">
                <span>Томоор харах ↗</span>
            </a>
            <div class="camera-fields">
                <div class="field">
                    <label for="camera_no">Камерын дугаар <span class="req">*</span></label>
                    <select id="camera_no" name="camera_no" class="input" required>
                        <option value="">— Зураг дээрээс хараад сонгох —</option>
                    </select>
                    @error('camera_no') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="cam_floor">Давхар</label>
                    <input id="cam_floor" class="input" readonly tabindex="-1" placeholder="Автоматаар">
                </div>
                <div class="field">
                    <label for="cam_name">Камерын нэр</label>
                    <input id="cam_name" class="input" readonly tabindex="-1" placeholder="Автоматаар">
                </div>
            </div>
        </div>

        <div class="grid-3">
            <div class="field">
                <label for="footage_date">Бичлэгийн огноо <span class="req">*</span></label>
                <input id="footage_date" name="footage_date" type="date" class="input" value="{{ old('footage_date') }}" max="{{ now()->format('Y-m-d') }}" required>
                @error('footage_date') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="time_from">Эхлэх цаг <span class="req">*</span></label>
                <input id="time_from" name="time_from" type="time" class="input" value="{{ old('time_from') }}" required>
                @error('time_from') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="time_to">Дуусах цаг <span class="req">*</span></label>
                <input id="time_to" name="time_to" type="time" class="input" value="{{ old('time_to') }}" required>
                @error('time_to') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label for="purpose">Хүсэлтийн үндэслэл, зорилго <span class="req">*</span></label>
            <textarea id="purpose" name="purpose" class="input" rows="4" maxlength="5000" required>{{ old('purpose') }}</textarea>
            @error('purpose') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label>Хүсэж буй мэдээлэл <span class="req">*</span></label>
            <div class="checks">
                <label><input type="checkbox" name="wants[]" value="copy" @checked(in_array('copy', (array) old('wants', [])))> Хуулбар авах</label>
                <label><input type="checkbox" name="wants[]" value="review" @checked(in_array('review', (array) old('wants', [])))> Шалгуулах</label>
            </div>
            @error('wants') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="form-actions">
            <a href="{{ route('camera-requests.index') }}" class="btn btn-ghost">Болих</a>
            <button type="submit" class="btn">Хүсэлт илгээх</button>
        </div>
    </form>
</div>
<script>
    (function () {
        // Байрлал → камерууд: {"CCTV-1": {floor, name}, ...}
        const cameras = @json($cameras, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        const oldCamera = @json(old('camera_no'));
        // Байрлал → байршлын зураг {src, alt}
        const plans = @json($plans, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        const pick = document.getElementById('cameraPick');
        const planBox = document.getElementById('planBox');
        const planImg = document.getElementById('planImg');
        const select = document.getElementById('camera_no');
        const floor = document.getElementById('cam_floor');
        const name = document.getElementById('cam_name');

        function fill() {
            const placement = document.querySelector('input[name=placement]:checked')?.value;
            const cam = (cameras[placement] || {})[select.value];
            floor.value = cam ? cam.floor : '';
            name.value = cam ? cam.name : '';
        }

        function render(keep) {
            const placement = document.querySelector('input[name=placement]:checked')?.value;
            pick.hidden = !placement;
            // Сонгосон байрлалын зураг (гадна эсвэл дотор)
            const plan = plans[placement];
            pick.classList.toggle('no-plan', !plan);
            if (plan && planImg.getAttribute('src') !== plan.src) {
                planBox.href = plan.src;
                planImg.src = plan.src;
                planImg.alt = plan.alt;
            }
            const current = keep ? oldCamera : null;
            // Өмнөх сонголт, давхрын бүлгүүдийг бүгдийг арилгаж «— сонгох —»-г үлдээнэ
            select.replaceChildren(select.options[0]);

            // Барилгын дотор: 4-р давхар, 5-р давхрын CCTV дугаарууд бүлгээрээ; гадна: гарчиггүй.
            // Сонголт нь «CCTV-1 — Серверийн өрөө»; давхар, нэр доорх талбарт автоматаар гарна.
            Object.entries(cameras[placement] || {}).forEach(([no, cam]) => {
                let parent = select;
                if (placement === 'inside') {
                    parent = [...select.querySelectorAll('optgroup')].find((g) => g.label === cam.floor);
                    if (!parent) {
                        parent = document.createElement('optgroup');
                        parent.label = cam.floor;
                        select.append(parent);
                    }
                }
                parent.append(new Option(no + ' — ' + cam.name, no, false, no === current));
            });
            fill();
        }

        document.querySelectorAll('input[name=placement]').forEach((r) => r.addEventListener('change', () => render(false)));
        select.addEventListener('change', fill);
        render(true);
    })();
</script>
@endsection
