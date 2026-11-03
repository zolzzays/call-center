<?php

namespace App\Http\Controllers;

use App\Models\CameraRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** МАБ · Хяналтын камерын бичлэг шүүх хүсэлт: илгээх, шийдвэрлэх, гүйцэтгэх, тайлан */
class CameraRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $awaitingCount = CameraRequest::awaiting($user)->count();

        $tab = (string) $request->query('tab', $awaitingCount > 0 ? 'awaiting' : 'mine');
        $tab = in_array($tab, ['mine', 'awaiting', 'all'], true) ? $tab : 'mine';

        $query = match ($tab) {
            'awaiting' => CameraRequest::awaiting($user),
            'all' => CameraRequest::visibleTo($user),
            default => CameraRequest::where('user_id', $user->id),
        };

        return view('camera-requests.index', [
            'requests' => $query->with('user')->latest('id')->paginate(20)->withQueryString(),
            'tab' => $tab,
            'awaitingCount' => $awaitingCount,
            'mineCount' => CameraRequest::where('user_id', $user->id)->count(),
            'allCount' => CameraRequest::visibleTo($user)->count(),
        ]);
    }

    public function create(): View
    {
        return view('camera-requests.create', [
            'placements' => config('cameras.placements'),
            'cameras' => config('cameras.cameras'),
            'plans' => collect(config('cameras.plans'))->map(fn ($p) => ['src' => asset($p['src']), 'alt' => $p['alt']]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'placement' => ['required', Rule::in(array_keys(config('cameras.placements')))],
            // Сонгосон байрлалын камер байна
            'camera_no' => ['required', 'string', Rule::in(array_keys(CameraRequest::cameras((string) $request->input('placement'))))],
            'footage_date' => ['required', 'date', 'before_or_equal:today'],
            'time_from' => ['required', 'date_format:H:i'],
            'time_to' => ['required', 'date_format:H:i', 'after:time_from'],
            'purpose' => ['required', 'string', 'max:5000'],
            'wants' => ['required', 'array'],
            'wants.*' => [Rule::in(['copy', 'review'])],
        ], [
            'required' => ':attribute талбарыг бөглөнө үү.',
            'date' => ':attribute буруу огноо байна.',
            'date_format' => ':attribute цагийг ЦЦ:ММ хэлбэрээр оруулна уу.',
            'footage_date.before_or_equal' => 'Бичлэгийн огноо өнөөдрөөс хойш байж болохгүй.',
            'time_to.after' => 'Дуусах цаг эхлэх цагаас хойш байна.',
            'wants.required' => 'Хүсэж буй мэдээллээ сонгоно уу.',
            'max' => ':attribute хэт урт байна.',
            'placement.required' => 'Барилгын гадна эсвэл дотор гэдгийг сонгоно уу.',
            'camera_no.required' => 'Камерын дугаараа сонгоно уу.',
            'camera_no.in' => 'Сонгосон камер энэ байрлалд байхгүй байна.',
        ], [
            'placement' => 'Байрлал',
            'camera_no' => 'Камерын дугаар',
            'footage_date' => 'Бичлэгийн огноо',
            'time_from' => 'Эхлэх',
            'time_to' => 'Дуусах',
            'purpose' => 'Үндэслэл, зорилго',
        ]);

        $cameraRequest = CameraRequest::submit($request->user(), [
            // Давхар, камерын нэрийг дугаараас автоматаар
            'placement' => $data['placement'],
            'floor' => CameraRequest::cameras($data['placement'])[$data['camera_no']]['floor'],
            'location' => CameraRequest::cameras($data['placement'])[$data['camera_no']]['name'],
            'camera_no' => $data['camera_no'],
            'footage_from' => $data['footage_date'].' '.$data['time_from'],
            'footage_to' => $data['footage_date'].' '.$data['time_to'],
            'purpose' => $data['purpose'],
            'wants_copy' => in_array('copy', $data['wants'], true),
            'wants_review' => in_array('review', $data['wants'], true),
        ]);

        return redirect()->route('camera-requests.show', $cameraRequest)
            ->with('status', "Бичлэг шүүх хүсэлт {$cameraRequest->number} дугаартай илгээгдлээ.");
    }

    public function show(Request $request, CameraRequest $cameraRequest): View
    {
        abort_unless($cameraRequest->isVisibleTo($request->user()), 403);

        return view('camera-requests.show', [
            'r' => $cameraRequest->load(['user.position', 'decider.position', 'executor.position']),
            'deciders' => CameraRequest::deciders(),
            'executors' => CameraRequest::executors(),
        ]);
    }

    /** 7–8. Зөвшөөрөх эсвэл татгалзах */
    public function decide(Request $request, CameraRequest $cameraRequest): RedirectResponse
    {
        abort_unless($cameraRequest->canBeDecidedBy($request->user()), 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:2000'],
        ], [
            'decision_note.required_if' => 'Татгалзах шалтгаанаа бичнэ үү.',
        ]);

        $approved = $data['decision'] === 'approved';
        $cameraRequest->decide($request->user(), $approved, $data['decision_note'] ?? null);

        return redirect()->route('camera-requests.show', $cameraRequest)
            ->with('status', $approved ? 'Зөвшөөрлөө. Системийн админ инженер, хүсэгчид мэдэгдлээ.' : 'Татгалзлаа. Системийн админ инженер, хүсэгчид мэдэгдлээ.');
    }

    /** 9–10. Бичлэг шүүж мэдээлэл олгосныг тэмдэглэнэ */
    public function complete(Request $request, CameraRequest $cameraRequest): RedirectResponse
    {
        abort_unless($cameraRequest->canBeExecutedBy($request->user()), 403);

        $data = $request->validate([
            'execution_note' => ['required', 'string', 'max:5000'],
            'executed_on' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'execution_note.required' => 'Гүйцэтгэлийн тэмдэглэлээ бичнэ үү.',
            'executed_on.required' => 'Гүйцэтгэсэн огноог оруулна уу.',
            'executed_on.before_or_equal' => 'Гүйцэтгэсэн огноо өнөөдрөөс хойш байж болохгүй.',
        ]);

        $cameraRequest->complete($request->user(), $data['execution_note'], $data['executed_on']);

        return redirect()->route('camera-requests.show', $cameraRequest)->with('status', 'Гүйцэтгэлийг тэмдэглэж, хүсэгчид мэдэгдлээ.');
    }

    /** Тайлан: маягтын 10 мөрөөр, хугацаа, төлөвөөр шүүнэ */
    public function report(Request $request): View
    {
        abort_unless(CameraRequest::isOfficer($request->user()), 403);

        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();
        $status = array_key_exists((string) $request->query('status'), CameraRequest::STATUSES) ? $request->query('status') : null;

        $rows = CameraRequest::with(['user', 'decider.position', 'executor'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();

        return view('camera-requests.report', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'status' => $status,
            'counts' => collect(CameraRequest::STATUSES)->map(fn ($label, $key) => $rows->where('status', $key)->count()),
        ]);
    }
}
