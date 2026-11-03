<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\RepairCategory;
use App\Models\RepairType;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class TicketReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $bat;

    private User $dorj;

    private RepairType $software;

    private RepairType $scada;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 10, 14)->setTime(12, 0)); // Лхагва

        $this->admin = User::factory()->admin()->create();
        $this->bat = User::factory()->assignee()->create(['name' => 'Бат']);
        $this->dorj = User::factory()->assignee()->create(['name' => 'Дорж']);
        $this->software = RepairType::create(['name' => 'Програм хангамж']);
        $this->scada = RepairType::create(['name' => 'Скада']);
    }

    private function ticket(array $attrs, string $createdAt): Ticket
    {
        $reporter = User::factory()->create(['department_id' => Department::firstOrCreate(['name' => 'Горимын алба'])->id]);
        $t = new Ticket;
        $t->forceFill($attrs + [
            'number' => 'IT-'.str_pad((string) ++$this->seq, 4, '0', STR_PAD_LEFT),
            'user_id' => $reporter->id,
            'type' => 'repair',
            'repair_type_id' => $this->software->id,
            'description' => 'Тайлбар '.$this->seq,
            'urgency' => 'normal',
            'status' => 'assigned',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $t;
    }

    private function seedTickets(): void
    {
        $dis = RepairCategory::create(['repair_type_id' => $this->software->id, 'name' => 'dis.energy.mn']);
        // Энэ 7 хоног (10.12–10.18)
        $this->ticket(['assignee_id' => $this->bat->id, 'repair_category_id' => $dis->id, 'status' => 'closed', 'closed_at' => '2026-10-12 14:00'], '2026-10-12 10:00');
        $this->ticket(['assignee_id' => $this->bat->id, 'co_assignee_id' => $this->dorj->id, 'due_at' => '2026-10-13 10:00', 'urgency' => 'critical'], '2026-10-12 09:00');
        $this->ticket(['assignee_id' => $this->dorj->id, 'repair_type_id' => $this->scada->id, 'status' => 'closed', 'closed_at' => '2026-10-15 12:00'], '2026-10-13 12:00');
        $this->ticket(['status' => 'new'], '2026-10-14 08:00');
        // Өмнөх сар
        $this->ticket(['assignee_id' => $this->bat->id], '2026-09-20 10:00');
    }

    public function test_default_report_is_this_week_with_summary_groups_and_assignees(): void
    {
        $this->seedTickets();

        $response = $this->actingAs($this->admin)->get('/reports/tickets')->assertOk();

        $s = $response->viewData('summary');
        $this->assertSame(4, $s['total']);
        $this->assertSame(2, $s['closed']);
        $this->assertSame(1, $s['new']);
        $this->assertSame(50.0, $s['rate']);
        $this->assertArrayNotHasKey('overdue', $s);
        $this->assertArrayNotHasKey('avg_hours', $s);

        $byType = collect($response->viewData('groups')[0]['rows'])->keyBy('label');
        $this->assertSame(3, $byType['Програм хангамж']['total']);
        $this->assertSame(1, $byType['Скада']['closed']);

        // Хамтран гүйцэтгэгч хоёуланд тоологдож, хуваарилаагүй нь сүүлд
        $assignees = collect($response->viewData('assignees'));
        $this->assertSame(['Бат', 'Дорж', 'Хуваарилаагүй'], $assignees->pluck('name')->all());
        $this->assertSame([2, 1], [$assignees[0]['total'], $assignees[0]['closed']]);
        $this->assertSame(2, $assignees[1]['total']);

        $response->assertSee('Гүйцэтгэгчийн гүйцэтгэл')->assertSee('Системээр')->assertSee('dis.energy.mn')
            ->assertSee('IT-0001')->assertDontSee('IT-0005')->assertSee('4 цаг')->assertSee('2 өдөр');
    }

    public function test_filters_and_ranges(): void
    {
        $this->seedTickets();

        $month = $this->actingAs($this->admin)->get('/reports/tickets?from=2026-09-01&to=2026-09-30');
        $this->assertSame(1, $month->viewData('summary')['total']);

        $this->assertSame(1, $this->actingAs($this->admin)->get('/reports/tickets?repair_type_id='.$this->scada->id)->viewData('summary')['total']);
        $this->assertSame(2, $this->actingAs($this->admin)->get('/reports/tickets?assignee_id='.$this->dorj->id)->viewData('summary')['total']);
        $this->assertSame(2, $this->actingAs($this->admin)->get('/reports/tickets?status=closed')->viewData('summary')['total']);
    }

    public function test_assignee_sees_only_own_and_regular_user_is_forbidden(): void
    {
        $this->seedTickets();

        $response = $this->actingAs($this->dorj)->get('/reports/tickets?assignee_id='.$this->bat->id)->assertOk();
        $this->assertSame(2, $response->viewData('summary')['total']);
        $response->assertDontSee('IT-0001');

        $this->actingAs(User::factory()->create())->get('/reports/tickets')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/reports/tickets/export')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin')->assertSee('href="'.route('reports.tickets').'"', false);
    }

    public function test_excel_export(): void
    {
        $this->seedTickets();

        $response = $this->actingAs($this->admin)->get('/reports/tickets/export?from=2026-10-12&to=2026-10-18')->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));

        $path = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        foreach (['Нэгтгэл', 'Ангилал', 'Систем', 'Гүйцэтгэгч', 'Жагсаалт'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $workbook);
        }
        $list = $zip->getFromName('xl/worksheets/sheet8.xml');
        $this->assertStringContainsString('IT-0001', $list);
        $this->assertStringNotContainsString('IT-0005', $list);
        $zip->close();
    }
}
