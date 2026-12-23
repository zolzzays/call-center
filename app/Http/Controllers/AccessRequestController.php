<?php

namespace App\Http\Controllers;

use App\Models\AccessRequest;
use App\Models\AccessRequestStep;
use App\Models\AccessRequestType;
use App\Models\AccessType;
use App\Models\RepairCategory;
use App\Models\SystemAccount;
use App\Models\SystemModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** МАБ-ын хандах эрхийн хүсэлт (журмын Хавсралт 1): илгээх, шатлан батлах, гүйцэтгэх, тогтмол хяналт & аудит */
class AccessRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $awaitingCount = AccessRequest::awaiting($user)->count();

        // Батлах ёстой зүйлтэй бол «Батлах» таб, эс бөгөөс өөрийн хүсэлтүүд анхдагч
        $tab = (string) $request->query('tab', $awaitingCount > 0 ? 'awaiting' : 'mine');
        $tab = in_array($tab, ['mine', 'awaiting', 'all'], true) ? $tab : 'mine';

        $query = match ($tab) {
            'awaiting' => AccessRequest::awaiting($user),
            'all' => AccessRequest::visibleTo($user),
            default => AccessRequest::where('user_id', $user->id),
        };

        return view('access-requests.index', [
            'requests' => $query->with(['user.department', 'accessType', 'requestType'])->withCount('modules')->latest('id')->paginate(20)->withQueryString(),
            'tab' => $tab,
            'awaitingCount' => $awaitingCount,
            'mineCount' => AccessRequest::where('user_id', $user->id)->count(),
            'allCount' => AccessRequest::visibleTo($user)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $systems = RepairCategory::where('is_active', true)
            ->with(['repairType', 'modules' => fn ($q) => $q->where('is_active', true)->orderBy('id')])
            ->orderBy('name')
            ->get();

        return view('access-requests.create', [
            'me' => $request->user()->load(['department', 'position']),
            // Утсыг өмнөх хүсэлтээс бөглөнө
            'phone' => AccessRequest::where('user_id', $request->user()->id)->whereNotNull('phone')->latest('id')->value('phone'),
            // Засварын төрлөөр бүлэглэсэн системүүд
            'systems' => $systems->groupBy(fn (RepairCategory $c) => $c->repairType?->name ?? 'Бусад'),
            // Систем бүрийн модулиуд: бүлэг → модулиуд (маягтын JS ашиглана)
            'modules' => $systems->mapWithKeys(fn (RepairCategory $c) => [$c->id => $c->modules
                ->whereNull('parent_id')
                ->map(fn (SystemModule $g) => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'children' => $c->modules->where('parent_id', $g->id)->map(fn (SystemModule $m) => ['id' => $m->id, 'name' => $m->name])->values(),
                ])->values()]),
            // Маягтын дарааллаар: Ерөнхий, Админ, Хязгаарлагдмал (+ «Бусад» маягтад)
            'accessTypes' => AccessType::where('is_active', true)->orderBy('id')->get(['id', 'name'])
                ->sortBy(fn (AccessType $t) => match (true) {
                    str_starts_with($t->name, 'Ерөнхий') => 0,
                    str_starts_with($t->name, 'Админ') => 1,
                    str_starts_with($t->name, 'Хязгаарлагдмал') => 2,
                    default => 3,
                }, SORT_NUMERIC)->values(),
            // Маягтын дарааллаар: Шинэ хэрэглэгч үүсгэх, Хандах эрхийг өөрчлөх, Хэрэглэгчийг, хандах эрхийг устгах
            'requestTypes' => AccessRequestType::where('is_active', true)->orderBy('id')->get()
                ->sortBy(fn (AccessRequestType $t) => array_search($t->action, array_keys(AccessRequestType::ACTIONS), true) ?? 99, SORT_NUMERIC)
                ->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $systemId = $request->integer('repair_category_id');
        $hasModules = SystemModule::where('repair_category_id', $systemId)->where('is_active', true)->exists();
        // Хандах эрхийн түвшин «Бусад (тайлбар)»
        $other = $request->input('access_type_id') === 'other';

        $data = $request->validate([
            'request_type_id' => ['required', 'integer', Rule::exists('access_request_types', 'id')->where('is_active', true)],
            'phone' => ['required', 'string', 'max:50'],
            'repair_category_id' => ['required', 'integer', Rule::exists('repair_categories', 'id')->where('is_active', true)],
            // Модуль бүртгэлтэй системд дор хаяж нэг модуль сонгоно
            'modules' => [Rule::requiredIf($hasModules), 'array'],
            'modules.*' => ['integer', Rule::exists('system_modules', 'id')->where('repair_category_id', $systemId)->where('is_active', true)],
            'access_type_id' => $other
                ? ['required']
                : ['required', 'integer', Rule::exists('access_types', 'id')->where('is_active', true)],
            'access_other' => [Rule::requiredIf($other), 'nullable', 'string', 'max:255'],
            // 3. Хандах эх үүсвэр болон орон зай, хугацаа
            'scope' => ['required', 'string', 'max:5000'],
            'ends_on' => ['nullable', 'date', 'after:now'],
            // 4. Зорилго
            'reason' => ['required', 'string', 'max:5000'],
            'confirm' => ['accepted'],
        ], [
            'required' => ':attribute талбарыг бөглөнө үү.',
            'exists' => 'Сонгосон :attribute олдсонгүй.',
            'date' => ':attribute буруу огноо байна.',
            'ends_on.after' => 'Эрх дуусах хугацаа одоогоос хойш байна.',
            'access_other.required' => '«Бусад» түвшний тайлбарыг бичнэ үү.',
            'max' => ':attribute хэт урт байна.',
            'modules.required' => 'Хандах эрх хүсэх модулиа сонгоно уу.',
            'modules.*.exists' => 'Сонгосон модуль энэ системийнх биш байна.',
            'confirm.accepted' => 'Танилт, нэвтрэлтийн мэдээллийг бусдад дамжуулахгүй байх үүргээ хүлээн зөвшөөрнө үү.',
        ], [
            'request_type_id' => 'Хүсэлтийн төрөл',
            'phone' => 'Утас',
            'repair_category_id' => 'Хандах системийн нэр',
            'access_type_id' => 'Хандах эрхийн түвшин',
            'scope' => 'Хандах эх үүсвэр болон орон зай, хугацаа',
            'ends_on' => 'Эрх дуусах хугацаа',
            'reason' => 'Хандах эрх авах зорилго',
        ]);

        $moduleIds = array_map('intval', $data['modules'] ?? []);
        unset($data['modules'], $data['confirm']);
        $data['system'] = RepairCategory::find($data['repair_category_id'])->name;
        if ($other) {
            $data['access_type_id'] = null;
        } else {
            $data['access_other'] = null;
        }
        // Эрх ашиглах хугацаа: илгээснээс; дуусах хугацаа заасан бол түр эрх (хугацаа дуусахад автоматаар цуцлагдана)
        $data['starts_on'] = now();
        $data['term'] = filled($data['ends_on'] ?? null) ? 'temporary' : 'permanent';

        $accessRequest = AccessRequest::submit($request->user(), $data, $moduleIds);

        return redirect()->route('access-requests.show', $accessRequest)
            ->with('status', "Хандах эрхийн хүсэлт {$accessRequest->number} дугаартай илгээгдлээ. Одоо: {$accessRequest->statusLabel()}.");
    }

    public function show(Request $request, AccessRequest $accessRequest): View
    {
        abort_unless($accessRequest->isVisibleTo($request->user()), 403);

        $accessRequest->load([
            'user.department', 'user.position', 'executor.position', 'postReviewer',
            'steps.user.position', 'accessType', 'requestType', 'modules.parent',
        ]);

        // Системийн хариуцагч (гүйцэтгэгч), хянагчид: хүсэгчийн тухайн системд одоо байгаа данс
        $me = $request->user();
        $showAccounts = $accessRequest->repair_category_id && $accessRequest->user
            && ($accessRequest->executors()->contains('id', $me->id)
                || SystemAccount::canEditSystem($me, $accessRequest->repair_category_id)
                || SystemAccount::isReviewer($me));

        return view('access-requests.show', [
            'r' => $accessRequest,
            'systemAccounts' => $showAccounts ? SystemAccount::forRequester($accessRequest->repair_category_id, $accessRequest->user) : null,
            'approvers' => $accessRequest->approvers(),
            // Маягтын сонголтууд: идэвхтэй эсвэл энэ хүсэлтэд сонгогдсон
            'requestTypes' => AccessRequestType::where('is_active', true)->orWhere('id', $accessRequest->request_type_id)->orderBy('id')->get()
                ->sortBy(fn (AccessRequestType $t) => array_search($t->action, array_keys(AccessRequestType::ACTIONS), true) ?? 99, SORT_NUMERIC)
                ->pluck('name', 'id'),
            'accessTypes' => AccessType::where('is_active', true)->orWhere('id', $accessRequest->access_type_id)->orderBy('id')->pluck('name', 'id')
                ->sortBy(fn (string $name) => match (true) {
                    str_starts_with($name, 'Ерөнхий') => 0,
                    str_starts_with($name, 'Админ') => 1,
                    str_starts_with($name, 'Хязгаарлагдмал') => 2,
                    default => 3,
                }, SORT_NUMERIC),
        ]);
    }

    public function approve(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBeApprovedBy($request->user()), 403);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $stage = $accessRequest->stage();
        $accessRequest->approve($request->user(), $data['note'] ?? null);

        return redirect()->route('access-requests.show', $accessRequest)
            ->with('status', AccessRequest::STAGES[$stage].': '.mb_strtolower(AccessRequest::DECISIONS[$stage][0]).'. Одоо: '.$accessRequest->statusLabel().'.');
    }

    /** 3.5 Буцаах / нийцээгүй / татгалзах — үндэслэлийг заавал бичнэ */
    public function reject(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBeApprovedBy($request->user()), 403);

        $data = $request->validate(
            ['reject_reason' => ['required', 'string', 'max:2000']],
            ['reject_reason.required' => 'Буцаах / татгалзах үндэслэлээ бичнэ үү.'],
        );
        $label = AccessRequest::DECISIONS[$accessRequest->stage()][1];
        $accessRequest->reject($request->user(), $data['reject_reason']);

        return redirect()->route('access-requests.show', $accessRequest)->with('status', "Хүсэлтийг {$label} гэж шийдвэрлэлээ. Хүсэгчид мэдэгдлээ.");
    }

    /** 3.3.6–3.3.7 Систем хариуцсан ажилтан гүйцэтгээд бүртгэнэ (маягтын 6-р хэсэг) */
    public function execute(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBeExecutedBy($request->user()), 403);

        $data = $request->validate([
            'exec_action' => ['required', Rule::in(array_keys(AccessRequest::EXEC_ACTIONS))],
            'exec_result' => ['required', Rule::in(array_keys(AccessRequest::EXEC_RESULTS))],
            'exec_rights' => ['nullable', 'required_unless:exec_result,impossible', 'string', 'max:5000'],
            'account_id' => ['nullable', 'required_unless:exec_result,impossible', 'string', 'max:255'],
            'executed_at' => ['required', 'date', 'before_or_equal:now'],
            'exec_note' => ['nullable', 'required_if:exec_result,partial,impossible', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
        ], [
            'exec_rights.required_unless' => 'Бодитоор олгосон эрхийг бичнэ үү.',
            'account_id.required_unless' => 'Хэрэглэгчийн ID-г бичнэ үү.',
            'exec_note.required_if' => 'Хэсэгчлэн эсвэл боломжгүй бол шалтгааныг бичнэ үү.',
            'executed_at.before_or_equal' => 'Гүйцэтгэсэн огноо ирээдүйд байж болохгүй.',
        ]);

        // Гүйцэтгэгч зөвхөн хэрэглэгч үүсгэсэн/өөрчилсөн мэдээллийг бүртгэнэ; нууц үг системээр дамжихгүй
        $accessRequest->execute($request->user(), $data);

        return redirect()->route('access-requests.show', $accessRequest)
            ->with('status', 'Гүйцэтгэлийг бүртгэж, хэрэглэгчид мэдэгдлээ. Одоо: '.$accessRequest->statusLabel().'.');
    }

    /** 7. МАБ-ын инженер эрх идэвхтэй, зохистой ашиглагдаж байгааг шалгасан гэж тэмдэглэнэ */
    public function review(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBeAuditedBy($request->user()), 403);

        $accessRequest->markReviewed($request->user());

        return back()->with('status', "{$accessRequest->number} эрхийг хянасан гэж тэмдэглэлээ.");
    }

    /** 8. МАБ-ын инженер эрхийг түдгэлзүүлэх эсвэл цуцлах; систем хариуцсан ажилтанд хаахаар мэдэгдэнэ */
    public function revoke(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBeAuditedBy($request->user()), 403);

        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['revoked', 'suspended'])],
            'revoke_reason' => ['required', Rule::in(array_keys(AccessRequest::REVOKE_REASONS))],
            'revoke_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'revoke_reason.required' => 'Шалтгааныг сонгоно уу.',
        ]);

        $mode = $data['mode'] ?? 'revoked';
        $reason = AccessRequest::REVOKE_REASONS[$data['revoke_reason']]
            .(filled($data['revoke_note'] ?? null) ? ': '.$data['revoke_note'] : '');
        $accessRequest->revoke($request->user(), $reason, $mode);

        return back()->with('status', "{$accessRequest->number} эрхийг ".($mode === 'suspended' ? 'түдгэлзүүллээ' : 'цуцаллаа').'. Хэрэглэгч, систем хариуцсан ажилтанд мэдэгдлээ.');
    }

    /** 7. Яаралтай эрхийн МАБ-ын дараах хяналт (маягтын 7-р хэсэг) */
    public function postReview(Request $request, AccessRequest $accessRequest): RedirectResponse
    {
        abort_unless($accessRequest->canBePostReviewedBy($request->user()), 403);

        $data = $request->validate([
            'post_used' => ['required', 'boolean'],
            'post_from' => ['nullable', 'required_if:post_used,1', 'date'],
            'post_to' => ['nullable', 'required_if:post_used,1', 'date', 'after_or_equal:post_from'],
            'post_result' => ['required', Rule::in(array_keys(AccessRequest::POST_RESULTS))],
        ], [
            'post_from.required_if' => 'Ашигласан хугацааны эхлэлийг оруулна уу.',
            'post_to.required_if' => 'Ашигласан хугацааны төгсгөлийг оруулна уу.',
            'post_result.required' => 'Хяналтын дүнг сонгоно уу.',
        ]);
        $data['post_used'] = (bool) $data['post_used'];

        $accessRequest->postReview($request->user(), $data);

        return back()->with('status', "{$accessRequest->number} яаралтай эрхийн дараах хяналтыг бүртгэлээ.");
    }

    /** 7. Тогтмол хяналт & аудит: идэвхтэй эрхүүд, аудит лог */
    public function audit(Request $request): View
    {
        abort_unless(AccessRequest::isAuditor($request->user()), 403);

        $active = AccessRequest::where('status', 'granted')->with(['user.department', 'accessType', 'requestType'])->orderBy('granted_at')->get();

        return view('access-requests.audit', [
            'active' => $active,
            'needsReview' => $active->filter->needsReview()->count(),
            // Дараах хяналт хийгээгүй яаралтай эрх
            'emergencyPending' => AccessRequest::where('term', 'emergency')->whereNotNull('executed_at')->whereNull('post_reviewed_at')->count(),
            'log' => AccessRequestStep::with(['user', 'accessRequest.user'])->latest('id')->paginate(30),
        ]);
    }
}
