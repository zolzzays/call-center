<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Support\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// МАБ · Хөрөнгийн бүртгэл
class AssetController extends Controller
{
    private const FILTERS = ['q', 'type', 'location', 'owner', 'siem'];

    public function index(Request $request): View
    {
        $this->authorizeView($request);
        $filters = $request->only(self::FILTERS);

        return view('assets.index', [
            'assets' => Asset::filter($filters)->orderBy('id')->paginate(50)->withQueryString(),
            'filters' => $filters,
            'total' => Asset::count(),
            'canEdit' => Asset::canEdit($request->user()),
            'types' => Asset::suggestions('asset_type', Asset::TYPES),
            'locations' => Asset::suggestions('location', Asset::LOCATIONS),
            'owners' => Asset::suggestions('owner', Asset::OWNERS),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorizeView($request);
        $assets = Asset::filter($request->only(self::FILTERS))->orderBy('id')->get();

        $xlsx = new XlsxWriter;
        $xlsx->addSheet('Хөрөнгийн бүртгэл', array_merge(
            [array_merge(['No.'], array_values(Asset::COLUMNS), ['Тайлбар'])],
            $assets->values()->map(fn (Asset $a, int $i) => array_merge(
                [$i + 1],
                array_map(fn ($field) => $field === 'siem' ? $a->siemLabel() : $a->{$field}, array_keys(Asset::COLUMNS)),
                [$a->note],
            ))->all(),
        ), [6, 16, 22, 22, 18, 20, 16, 20, 16, 16, 16, 16, 14, 30]);

        return response()->download($xlsx->save(), 'Хөрөнгийн бүртгэл '.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function create(Request $request): View
    {
        $this->authorizeEdit($request);

        return view('assets.form', ['asset' => new Asset] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);
        $asset = Asset::create($this->validated($request));
        $asset->forceFill(['created_by' => $request->user()->id, 'updated_by' => $request->user()->id])->save();

        return $request->boolean('another')
            ? redirect()->route('assets.create')->with('status', ($asset->hostname ?: $asset->asset_type).' бүртгэгдлээ. Дараагийн хөрөнгийг оруулна уу.')
            : redirect()->route('assets.index')->with('status', ($asset->hostname ?: $asset->asset_type).' бүртгэгдлээ.');
    }

    public function edit(Request $request, Asset $asset): View
    {
        $this->authorizeEdit($request);

        return view('assets.form', ['asset' => $asset] + $this->options());
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeEdit($request);
        $asset->fill($this->validated($request))->forceFill(['updated_by' => $request->user()->id])->save();

        return redirect()->route('assets.index')->with('status', ($asset->hostname ?: $asset->asset_type).' шинэчлэгдлээ.');
    }

    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorizeEdit($request);
        $asset->delete();

        return redirect()->route('assets.index')->with('status', ($asset->hostname ?: $asset->asset_type).' бүртгэлээс хасагдлаа.');
    }

    private function authorizeView(Request $request): void
    {
        abort_unless(Asset::canView($request->user()), 403);
    }

    private function authorizeEdit(Request $request): void
    {
        abort_unless(Asset::canEdit($request->user()), 403);
    }

    private function options(): array
    {
        return [
            'types' => Asset::suggestions('asset_type', Asset::TYPES),
            'locations' => Asset::suggestions('location', Asset::LOCATIONS),
            'owners' => Asset::suggestions('owner', array_merge(Asset::OWNERS, Department::orderBy('name')->pluck('name')->all())),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'asset_type' => ['required', 'string', 'max:100'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'software' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:255'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'public_ip' => ['nullable', 'ip'],
            'private_ip' => ['nullable', 'ip'],
            'owner' => ['nullable', 'string', 'max:255'],
            'siem' => ['nullable', 'in:1,0'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'asset_type.required' => 'Хөрөнгийн төрлийг оруулна уу.',
            'public_ip.ip' => 'IP хаяг буруу байна (жишээ: 202.131.17.10).',
            'private_ip.ip' => 'IP хаяг буруу байна (жишээ: 192.168.2.1).',
        ]);

        $data['siem'] = isset($data['siem']) ? $data['siem'] === '1' : null;

        return array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
    }
}
