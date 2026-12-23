<?php

namespace App\Http\Controllers;

use App\Models\RepairCategory;
use App\Models\SystemAccount;
use App\Support\XlsxReader;
use App\Support\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// МАБ · Хэрэглэгчийн бүртгэл: систем бүрийн хэрэглэгчийн данс, Excel-ээр оруулах. Нууц үг хадгалахгүй.
class SystemAccountController extends Controller
{
    /** Excel-ийн гарчгийг талбартай тааруулах түлхүүр үгс (дарааллаар шалгана: «хэрэглэгчийн нэр» нь «нэр»-ээс өмнө) */
    private const HEADERS = [
        'password' => ['нууц', 'password', 'pass'],
        'username' => ['хэрэглэгчийн нэр', 'нэвтрэх нэр', 'username', 'user name', 'login', 'user id'],
        'organization' => ['байгууллага', 'organization', 'company'],
        'department' => ['алба', 'нэгж', 'хэлтэс', 'department'],
        'role' => ['эрх', 'зохицуулалт', 'role', 'permission'],
        'email' => ['имэйл', 'имайл', 'имал', 'и-мэйл', 'цахим шуудан', 'email', 'e-mail', 'mail'],
        'full_name' => ['нэр', 'овог', 'name'],
    ];

    /** Гарчиг танигдаагүй бол хэрэглэгчийн өгсөн дараалал */
    private const POSITIONAL = ['organization', 'department', 'username', 'password', 'role', 'full_name', 'email'];

    private const MAX_ROWS = 5000;

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(SystemAccount::canView($user), 403);

        $systems = SystemAccount::isReviewer($user)
            ? RepairCategory::whereIn('id', SystemAccount::distinct()->pluck('repair_category_id'))->orWhereIn('id', SystemAccount::editableSystems($user)->pluck('id'))->orderBy('name')->get()
            : SystemAccount::editableSystems($user);
        $systemId = $request->integer('system') ?: null;
        $q = trim((string) $request->query('q'));

        $accounts = SystemAccount::visibleTo($user)
            ->with('system')
            ->when($systemId, fn ($query) => $query->where('repair_category_id', $systemId))
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('username', 'like', $term)->orWhere('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('department', 'like', $term)->orWhere('organization', 'like', $term)
                    ->orWhere('role', 'like', $term));
            })
            ->orderBy('repair_category_id')->orderBy('username')
            ->paginate(50)->withQueryString();

        return view('system-accounts.index', [
            'accounts' => $accounts,
            'systems' => $systems,
            'editable' => SystemAccount::editableSystems($user),
            'systemId' => $systemId,
            'q' => $q,
            'total' => SystemAccount::visibleTo($user)->count(),
        ]);
    }

    /** Excel загвар (нууц үгийн баганагүй) */
    public function template(Request $request): BinaryFileResponse
    {
        abort_unless(SystemAccount::canView($request->user()), 403);

        $xlsx = (new XlsxWriter)->addSheet('Хэрэглэгчийн бүртгэл', [
            array_values(SystemAccount::COLUMNS),
            ['Диспетчерийн үндэсний төв', 'Мэдээллийн технологийн төв', 'bat.b', 'Хэрэглэгч', 'Б.Бат', 'bat.b@example.mn'],
        ], [28, 30, 20, 22, 22, 28]);

        return response()->download($xlsx->save(), 'Хэрэглэгчийн бүртгэлийн загвар.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function import(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'repair_category_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'repair_category_id.required' => 'Системийг сонгоно уу.',
            'file.required' => 'Excel файлаа сонгоно уу.',
            'file.mimes' => 'Зөвхөн .xlsx эсвэл .csv файл оруулна.',
            'file.max' => 'Файл 5 MB-аас хэтрэхгүй.',
        ]);
        abort_unless(SystemAccount::canEditSystem($user, (int) $data['repair_category_id']), 403);

        $file = $request->file('file');
        try {
            $rows = XlsxReader::read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => 'Файлыг уншиж чадсангүй. Excel (.xlsx) эсвэл .csv файл эсэхийг шалгана уу.']);
        }

        [$map, $dataRows, $hadPassword] = $this->mapColumns($rows);
        if (count($dataRows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => 'Нэг удаад '.self::MAX_ROWS.'-аас ихгүй мөр оруулна.']);
        }

        $created = $updated = $skipped = 0;
        DB::transaction(function () use ($dataRows, $map, $data, $user, &$created, &$updated, &$skipped) {
            foreach ($dataRows as $row) {
                $values = [];
                foreach ($map as $index => $field) {
                    if ($field !== 'password') {
                        $values[$field] = mb_substr(trim((string) ($row[$index] ?? '')), 0, 255) ?: null;
                    }
                }
                if (blank($values['username'] ?? null)) {
                    $skipped += array_filter($values) ? 1 : 0;

                    continue;
                }
                if (isset($values['email']) && ! filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                    $values['email'] = null;
                }

                $account = SystemAccount::firstOrNew(['repair_category_id' => $data['repair_category_id'], 'username' => $values['username']]);
                $account->exists ? $updated++ : $created++;
                $account->fill($values)->forceFill(['updated_by' => $user->id])->save();
            }
        });

        $system = RepairCategory::find($data['repair_category_id'])->name;
        $message = "{$system}: {$created} хэрэглэгч нэмэгдэж, {$updated} шинэчлэгдлээ."
            .($skipped ? " Хэрэглэгчийн нэргүй {$skipped} мөрийг алгаслаа." : '')
            .($hadPassword ? ' Нууц үгийн баганыг хадгалаагүй.' : '');

        return redirect()->route('system-accounts.index', ['system' => $data['repair_category_id']])->with('status', $message);
    }

    public function create(Request $request): View
    {
        $editable = SystemAccount::editableSystems($request->user());
        abort_if($editable->isEmpty(), 403);

        return view('system-accounts.form', ['account' => new SystemAccount(['repair_category_id' => $request->integer('system') ?: null]), 'editable' => $editable]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $account = SystemAccount::create($data);
        $account->forceFill(['updated_by' => $request->user()->id])->save();

        return redirect()->route('system-accounts.index', ['system' => $account->repair_category_id])->with('status', "{$account->username} бүртгэгдлээ.");
    }

    public function edit(Request $request, SystemAccount $systemAccount): View
    {
        abort_unless(SystemAccount::canEditSystem($request->user(), $systemAccount->repair_category_id), 403);

        return view('system-accounts.form', ['account' => $systemAccount, 'editable' => SystemAccount::editableSystems($request->user())]);
    }

    public function update(Request $request, SystemAccount $systemAccount): RedirectResponse
    {
        abort_unless(SystemAccount::canEditSystem($request->user(), $systemAccount->repair_category_id), 403);
        $systemAccount->fill($this->validated($request, $systemAccount))->forceFill(['updated_by' => $request->user()->id])->save();

        return redirect()->route('system-accounts.index', ['system' => $systemAccount->repair_category_id])->with('status', "{$systemAccount->username} шинэчлэгдлээ.");
    }

    public function destroy(Request $request, SystemAccount $systemAccount): RedirectResponse
    {
        abort_unless(SystemAccount::canEditSystem($request->user(), $systemAccount->repair_category_id), 403);
        $systemAccount->delete();

        return redirect()->route('system-accounts.index', ['system' => $systemAccount->repair_category_id])->with('status', "{$systemAccount->username} бүртгэлээс хасагдлаа.");
    }

    private function validated(Request $request, ?SystemAccount $account = null): array
    {
        $data = $request->validate([
            'repair_category_id' => ['required', 'integer'],
            'organization' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [
            'repair_category_id.required' => 'Системийг сонгоно уу.',
            'username.required' => 'Хэрэглэгчийн нэрийг оруулна уу.',
            'email.email' => 'Имэйл хаяг буруу байна.',
        ]);
        abort_unless(SystemAccount::canEditSystem($request->user(), (int) $data['repair_category_id']), 403);

        $duplicate = SystemAccount::where('repair_category_id', $data['repair_category_id'])->where('username', $data['username'])
            ->when($account, fn ($q) => $q->whereKeyNot($account->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['username' => 'Энэ системд ийм хэрэглэгчийн нэр бүртгэлтэй байна.']);
        }

        return $data;
    }

    /**
     * Гарчгийн мөрийг олж багануудыг талбартай тааруулна. Гарчиг танигдахгүй бол хэрэглэгчийн өгсөн дарааллаар уншина.
     *
     * @param  list<list<string>>  $rows
     * @return array{0: array<int, string>, 1: list<list<string>>, 2: bool}
     */
    private function mapColumns(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($r) => array_filter($r, fn ($v) => $v !== '')));
        $header = $rows[0] ?? [];

        $map = [];
        foreach ($header as $index => $title) {
            $title = mb_strtolower(trim((string) $title));
            foreach (self::HEADERS as $field => $keywords) {
                if (in_array($field, $map, true)) {
                    continue;
                }
                foreach ($keywords as $keyword) {
                    if ($title !== '' && str_contains($title, $keyword)) {
                        $map[$index] = $field;
                        continue 3;
                    }
                }
            }
        }

        if (in_array('username', $map, true)) {
            return [$map, array_slice($rows, 1), in_array('password', $map, true)];
        }

        // Гарчиг байгаа ч «Хэрэглэгчийн нэр» багана алга: дараалал таамаглахгүй, оруулахгүй
        if ($map !== []) {
            $found = implode(', ', array_filter(array_map(fn ($t) => trim((string) $t), $header)));
            throw ValidationException::withMessages([
                'file' => "Файлд «Хэрэглэгчийн нэр» (нэвтрэх нэр) багана олдсонгүй. Олдсон баганууд: {$found}. Загвар файлын дагуу бэлтгэнэ үү.",
            ]);
        }

        // Гарчиггүй файл: Байгууллага, Алба нэгж, Хэрэглэгчийн нэр, Нууц үг, Эрхийн зохицуулалт, Нэр, Имэйл
        return [self::POSITIONAL, $rows, count($header) >= 4];
    }
}
