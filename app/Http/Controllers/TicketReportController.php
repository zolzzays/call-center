<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\RepairType;
use App\Models\Ticket;
use App\Models\User;
use App\Support\XlsxWriter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Хүсэлтийн тайлан: нэгтгэл, гүйцэтгэгчийн гүйцэтгэл, дэлгэрэнгүй жагсаалт. Excel татах, хэвлэх.
 * Админ бүх хүсэлтийг, гүйцэтгэгч өөрт ирснийг (Ticket::visibleTo) харна.
 */
class TicketReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.tickets', $this->build($request));
    }

    public function export(Request $request): BinaryFileResponse
    {
        $data = $this->build($request);
        $s = $data['summary'];
        $range = $data['from']->format('Y-m-d').' — '.$data['to']->format('Y-m-d');

        $xlsx = new XlsxWriter;

        $xlsx->addSheet('Нэгтгэл', [
            ['Үзүүлэлт', 'Утга'],
            ['Хугацаа', $range],
            ['Нийт ирсэн', $s['total']],
            ['Хаасан', $s['closed']],
            ['Шийдвэрлэж байгаа', $s['open']],
            ['Хойшлуулсан', $s['postponed']],
            ['Буцаасан', $s['returned']],
            ['Хуваарилаагүй', $s['new']],
            ['Хаалтын хувь, %', $s['rate']],
        ], [34, 26]);

        foreach ($data['groups'] as $group) {
            $xlsx->addSheet($group['title'], array_merge(
                [[$group['title'], 'Нийт', 'Хаасан', 'Нээлттэй', 'Хувь, %', 'Хаалтын хувь, %']],
                array_map(fn ($r) => [$r['label'], $r['total'], $r['closed'], $r['open'], $r['share'], $r['rate']], $group['rows']),
            ), [36, 10, 10, 10, 10, 16]);
        }

        $xlsx->addSheet('Гүйцэтгэгч', array_merge(
            [['Гүйцэтгэгч', 'Ирсэн', 'Хаасан', 'Шийдвэрлэж байгаа', 'Хойшлуулсан', 'Буцаасан', 'Хаалтын хувь, %']],
            array_map(fn ($r) => [$r['name'], $r['total'], $r['closed'], $r['open'], $r['postponed'], $r['returned'], $r['rate']], $data['assignees']),
        ), [28, 10, 10, 14, 12, 10, 14]);

        $xlsx->addSheet('Жагсаалт', array_merge(
            [['Дугаар', 'Ирсэн огноо', 'Хүсэгч', 'Алба, хэлтэс', 'Төрөл', 'Ангилал', 'Систем', 'Яаралтай байдал', 'Тайлбар', 'Гүйцэтгэгч', 'Төлөв', 'Хаасан огноо', 'Шийдвэрлэсэн хугацаа', 'Шийдвэр']],
            $data['tickets']->map(fn (Ticket $t) => [
                $t->number,
                $t->created_at->format('Y-m-d H:i'),
                $t->user?->name,
                $data['departments'][$t->user?->department_id] ?? '',
                $t->typeLabel(),
                $t->repairType?->name,
                $t->repairCategory?->name,
                $t->urgencyLabel(),
                $t->description,
                $t->assigneeDisplay(),
                $t->statusLabel(),
                $t->closed_at?->format('Y-m-d H:i'),
                $t->closed_at ? $this->duration($this->hours($t)) : '',
                $t->resolution,
            ])->all(),
        ), [14, 17, 20, 26, 22, 20, 20, 14, 50, 22, 14, 17, 18, 50]);

        $name = 'Хүсэлтийн тайлан '.$data['from']->format('Y-m-d').'_'.$data['to']->format('Y-m-d').'.xlsx';

        return response()->download($xlsx->save(), $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Шүүлтүүр уншиж тайлангийн бүх өгөгдлийг бэлтгэнэ */
    private function build(Request $request): array
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isAssignee(), 403);

        $now = CarbonImmutable::now();
        $from = $this->date($request, 'from') ?? $now->startOfWeek(CarbonImmutable::MONDAY);
        $to = $this->date($request, 'to') ?? $now->endOfWeek(CarbonImmutable::SUNDAY);
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        $from = $from->startOfDay();
        $to = $to->endOfDay();

        $typeId = $request->integer('repair_type_id') ?: null;
        $assigneeId = $user->isAdmin() ? ($request->integer('assignee_id') ?: null) : null;
        $status = array_key_exists((string) $request->query('status'), Ticket::STATUSES) ? $request->query('status') : null;

        $tickets = Ticket::visibleTo($user)
            ->whereBetween('created_at', [$from, $to])
            ->when($typeId, fn ($q) => $q->where('repair_type_id', $typeId))
            ->when($assigneeId, fn ($q) => $q->where(fn ($q) => $q->where('assignee_id', $assigneeId)->orWhere('co_assignee_id', $assigneeId)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with(['user', 'assignee', 'coAssignee', 'handler', 'repairType', 'repairCategory'])
            ->orderBy('id')
            ->get();

        $departments = Department::pluck('name', 'id');

        return [
            'from' => $from,
            'to' => $to,
            'filters' => ['repair_type_id' => $typeId, 'assignee_id' => $assigneeId, 'status' => $status],
            'quick' => $this->quickRanges($now),
            'isAdmin' => $user->isAdmin(),
            'repairTypes' => RepairType::orderBy('name')->pluck('name', 'id'),
            'assigneeOptions' => $user->isAdmin() ? User::assignees()->orderBy('name')->pluck('name', 'id') : collect(),
            'summary' => $this->summary($tickets),
            'groups' => [
                $this->group('Ангилал', 'Ангиллаар', $tickets, fn (Ticket $t) => $t->repairType?->name ?? 'Тодорхойгүй'),
                $this->group('Систем', 'Системээр', $tickets, fn (Ticket $t) => $t->repairCategory?->name ?? 'Систем заагаагүй'),
                $this->group('Алба, хэлтэс', 'Алба, хэлтсээр', $tickets, fn (Ticket $t) => $departments[$t->user?->department_id] ?? 'Тодорхойгүй'),
                $this->group('Төрөл', 'Төрлөөр', $tickets, fn (Ticket $t) => $t->typeLabel()),
                $this->group('Яаралтай байдал', 'Яаралтай байдлаар', $tickets, fn (Ticket $t) => $t->urgencyLabel()),
            ],
            'assignees' => $this->assignees($tickets),
            'tickets' => $tickets,
            'departments' => $departments,
        ];
    }

    private function summary(Collection $tickets): array
    {
        $total = $tickets->count();
        $closed = $tickets->where('status', 'closed');

        return [
            'total' => $total,
            'closed' => $closed->count(),
            'open' => $tickets->whereIn('status', Ticket::OPEN_STATUSES)->count(),
            'new' => $tickets->where('status', 'new')->count(),
            'postponed' => $tickets->where('status', 'postponed')->count(),
            'returned' => $tickets->where('status', 'returned')->count(),
            'rate' => $this->percent($closed->count(), $total),
        ];
    }

    /** Нэг шинжээр бүлэглэсэн мөрүүд, ихээс бага руу */
    private function group(string $title, string $heading, Collection $tickets, callable $key): array
    {
        $total = $tickets->count();

        $rows = $tickets->groupBy($key)->map(function (BaseCollection $items, $label) use ($total) {
            $closed = $items->where('status', 'closed');

            return [
                'label' => (string) $label,
                'total' => $items->count(),
                'closed' => $closed->count(),
                'open' => $items->count() - $closed->count(),
                'share' => $this->percent($items->count(), $total),
                'rate' => $this->percent($closed->count(), $items->count()),
            ];
        })->sortByDesc('total')->values()->all();

        return ['title' => $title, 'heading' => $heading, 'rows' => $rows];
    }

    /** Гүйцэтгэгч бүрийн гүйцэтгэл: үндсэн болон хамтран гүйцэтгэгчээр хуваарилагдсан хүсэлтүүд */
    private function assignees(Collection $tickets): array
    {
        $byUser = [];
        foreach ($tickets as $t) {
            $people = collect([$t->assignee, $t->coAssignee])->filter()->unique('id');
            if ($people->isEmpty()) {
                $byUser['none']['name'] = 'Хуваарилаагүй';
                $byUser['none']['items'][] = $t;
            }
            foreach ($people as $p) {
                $byUser[$p->id]['name'] = $p->name;
                $byUser[$p->id]['items'][] = $t;
            }
        }

        $rows = collect($byUser)->map(function (array $row) {
            $items = collect($row['items']);
            $closed = $items->where('status', 'closed');

            return [
                'name' => $row['name'],
                'total' => $items->count(),
                'closed' => $closed->count(),
                'open' => $items->whereIn('status', Ticket::OPEN_STATUSES)->count(),
                'postponed' => $items->where('status', 'postponed')->count(),
                'returned' => $items->where('status', 'returned')->count(),
                'rate' => $this->percent($closed->count(), $items->count()),
            ];
        })->sortByDesc('total');

        // «Хуваарилаагүй» мөрийг хамгийн доор
        return $rows->except('none')->values()->concat($rows->only('none')->values())->all();
    }

    private function hours(Ticket $t): float
    {
        return $t->created_at->diffInMinutes($t->closed_at) / 60;
    }

    private function percent(int $part, int $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
    }

    /** 5.5 цаг → «5.5 цаг», 50 цаг → «2 өдөр 2 цаг» */
    public static function duration(?float $hours): string
    {
        if ($hours === null) {
            return '—';
        }
        if ($hours < 24) {
            return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.').' цаг';
        }
        $days = intdiv((int) round($hours), 24);
        $rest = (int) round($hours) % 24;

        return $days.' өдөр'.($rest ? ' '.$rest.' цаг' : '');
    }

    private function quickRanges(CarbonImmutable $now): array
    {
        $week = $now->startOfWeek(CarbonImmutable::MONDAY);
        $month = $now->startOfMonth();
        $prevMonth = $month->subMonthNoOverflow();

        return [
            'Энэ 7 хоног' => [$week, $week->endOfWeek(CarbonImmutable::SUNDAY)],
            'Өмнөх 7 хоног' => [$week->subWeek(), $week->subDay()],
            'Энэ сар' => [$month, $month->endOfMonth()],
            'Өмнөх сар' => [$prevMonth, $prevMonth->endOfMonth()],
            'Энэ он' => [$now->startOfYear(), $now->endOfYear()],
        ];
    }

    private function date(Request $request, string $key): ?CarbonImmutable
    {
        $value = (string) $request->query($key);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
