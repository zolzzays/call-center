<?php

namespace Tests\Feature;

use App\Models\CameraRequest;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Notifications\CameraRequestUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CameraRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $security;

    private User $chief;

    private User $director;

    private User $sysadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $person = function (string $name, string $dept, string $position, ?string $role = null) {
            $d = Department::firstOrCreate(['name' => $dept]);

            return User::factory()->create([
                'name' => $name,
                'email' => str()->slug($name).'@example.mn',
                'department_id' => $d->id,
                'position_id' => Position::create(['department_id' => $d->id, 'name' => $position, 'access_role' => $role])->id,
            ]);
        };

        $this->requester = $person('Эрдэнэчимэг', 'Горим төлөвлөлтийн алба', 'Ахлах инженер');
        $this->security = $person('Мөнхбат', 'Мэдээллийн технологийн төв', 'Мэдээллийн аюулгүй байдлын инженер', 'security');
        $this->sysadmin = $person('Баттулга', 'Мэдээллийн технологийн төв', 'Системийн админ', 'system');
        $this->chief = $person('Ерөнхий Дорж', 'Удирдлага', 'Ерөнхий диспетчер', 'chief');
        $this->director = $person('Захирал Ганбат', 'Удирдлага', 'Гүйцэтгэх захирал', 'director');
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'placement' => 'inside',
            'camera_no' => 'CCTV-1',
            'footage_date' => now()->subDay()->format('Y-m-d'),
            'time_from' => '14:00',
            'time_to' => '14:30',
            'purpose' => 'Серверийн өрөөнд зөвшөөрөлгүй нэвтэрсэн эсэхийг шалгах',
            'wants' => ['copy', 'review'],
        ];
    }

    public function test_full_flow_request_decision_execution_and_report(): void
    {
        Notification::fake();

        $this->actingAs($this->requester)->get('/camera-requests/create')->assertOk()
            ->assertSee('Горим төлөвлөлтийн алба, Эрдэнэчимэг');

        // 1–6. Хүсэлт гаргах → Гүйцэтгэх захиралд очно
        $this->actingAs($this->requester)->post('/camera-requests', $this->payload())->assertSessionHasNoErrors();
        $r = CameraRequest::firstOrFail();
        $this->assertSame('КБ-'.now()->format('Y').'-0001', $r->number);
        $this->assertSame('pending', $r->status);
        $this->assertSame('Горим төлөвлөлтийн алба', $r->department);
        $this->assertSame('Хуулбар авах, Шалгуулах', $r->wantsLabel());
        Notification::assertSentTo($this->director, CameraRequestUpdated::class, fn ($n) => $n->event === 'pending');
        Notification::assertNotSentTo([$this->chief, $this->security, $this->sysadmin], CameraRequestUpdated::class);

        // Зөвхөн Гүйцэтгэх захирал шийдвэрлэнэ: хүсэгч, Ерөнхий диспетчер, МАБ инженер, системийн админ, админ ч болохгүй
        foreach ([$this->requester, $this->chief, $this->security, $this->sysadmin, User::factory()->admin()->create()] as $other) {
            $this->actingAs($other)->put("/camera-requests/{$r->id}/decide", ['decision' => 'approved'])->assertForbidden();
        }

        // 7–8. Гүйцэтгэх захирал зөвшөөрнө → системийн админ инженерт «зөвшөөрсөн» мэдэгдэл
        $this->actingAs($this->director)->get('/camera-requests')->assertSee($r->number);
        $this->actingAs($this->director)->put("/camera-requests/{$r->id}/decide", ['decision' => 'approved', 'decision_note' => 'Зөвшөөрөв'])
            ->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('approved', $r->status);
        $this->assertTrue($r->decider->is($this->director));
        Notification::assertSentTo($this->sysadmin, CameraRequestUpdated::class, fn ($n) => $n->event === 'execute'
            && collect($n->toMail($this->sysadmin)->introLines)->contains(fn ($l) => str_contains($l, 'ЗӨВШӨӨРЛӨӨ')));
        Notification::assertSentTo($this->requester, CameraRequestUpdated::class, fn ($n) => $n->event === 'approved');

        // 9–10. Зөвхөн системийн админ инженер гүйцэтгэнэ (МАБ инженер биш)
        $done = ['execution_note' => 'Бичлэгийг шүүж, хуулбарыг USB-ээр хүлээлгэн өглөө.', 'executed_on' => now()->format('Y-m-d')];
        $this->actingAs($this->security)->put("/camera-requests/{$r->id}/complete", $done)->assertForbidden();
        $this->actingAs($this->sysadmin)->get('/camera-requests')->assertSee($r->number);
        $this->actingAs($this->sysadmin)->put("/camera-requests/{$r->id}/complete", $done)->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('completed', $r->status);
        $this->assertTrue($r->executor->is($this->sysadmin));
        Notification::assertSentTo($this->requester, CameraRequestUpdated::class, fn ($n) => $n->event === 'completed');

        // Маягт хэлбэрээр харагдана
        $this->actingAs($this->requester)->get("/camera-requests/{$r->id}")->assertOk()
            ->assertSeeInOrder(['Хүсэлт гаргасан нэгж, ажилтан', '5-р давхар · Серверийн өрөө · камер CCTV-1', 'Гүйцэтгэх захирал, Захирал Ганбат', 'Баттулга', 'хуулбарыг USB-ээр']);

        // Тайлан
        $this->actingAs($this->director)->get('/camera-requests/report')->assertOk()
            ->assertSee($r->number)->assertSee('Зөвшөөрсөн')->assertSee('хуулбарыг USB-ээр');
        $this->actingAs($this->sysadmin)->get('/camera-requests/report?status=rejected')->assertOk()->assertDontSee($r->number);
        $this->actingAs($this->requester)->get('/camera-requests/report')->assertForbidden();
    }

    public function test_rejection_notifies_system_admin_and_no_execution(): void
    {
        Notification::fake();

        $this->actingAs($this->requester)->post('/camera-requests', $this->payload(['wants' => ['copy']]));
        $r = CameraRequest::firstOrFail();

        $this->actingAs($this->director)->put("/camera-requests/{$r->id}/decide", ['decision' => 'rejected'])
            ->assertSessionHasErrors('decision_note');
        $this->actingAs($this->director)->put("/camera-requests/{$r->id}/decide", ['decision' => 'rejected', 'decision_note' => 'Үндэслэл хангалтгүй'])
            ->assertSessionHasNoErrors();
        $this->assertSame('rejected', $r->fresh()->status);

        Notification::assertSentTo($this->requester, CameraRequestUpdated::class, fn ($n) => $n->event === 'rejected'
            && collect($n->toMail($this->requester)->introLines)->contains('**Шалтгаан:** Үндэслэл хангалтгүй'));
        Notification::assertSentTo($this->sysadmin, CameraRequestUpdated::class, fn ($n) => $n->event === 'rejected_info'
            && collect($n->toMail($this->sysadmin)->introLines)->contains(fn ($l) => str_contains($l, 'ТАТГАЛЗЛАА')));

        // Татгалзсан хүсэлтийг гүйцэтгэхгүй
        $this->actingAs($this->sysadmin)->put("/camera-requests/{$r->id}/complete", ['execution_note' => 'x', 'executed_on' => now()->format('Y-m-d')])
            ->assertForbidden();

        // Бусдын хүсэлтийг энгийн хэрэглэгч харахгүй
        $this->actingAs(User::factory()->create())->get("/camera-requests/{$r->id}")->assertForbidden();
    }

    public function test_director_role_is_selectable_in_position_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/settings/positions/create')
            ->assertSee('Гүйцэтгэх захирал (камерын бичлэг шүүх хүсэлтийг зөвшөөрнө)');
    }

    public function test_validation(): void
    {
        $this->actingAs($this->requester)->post('/camera-requests', [
            'footage_date' => now()->addDay()->format('Y-m-d'),
            'time_from' => '15:00',
            'time_to' => '14:00',
        ])->assertSessionHasErrors(['placement', 'camera_no', 'footage_date', 'time_to', 'purpose', 'wants']);
    }

    public function test_camera_is_picked_from_plan_and_floor_name_fill_automatically(): void
    {
        Notification::fake();

        // Маягт: гадна/дотор сонголт, байршлын зураг, камерын жагсаалт
        $this->actingAs($this->requester)->get('/camera-requests/create')->assertOk()
            ->assertSee('Барилгын гадна')->assertSee('Барилгын дотор')
            ->assertSee('images\/cctv-plan.jpg', false)->assertSee('images\/cctv-outside.png', false)->assertSee('CCTV-17')
            ->assertSee('CCTV-4.3')->assertSee('Удирдлагын өрөө');
        $this->assertFileExists(public_path('images/cctv-plan.jpg'));
        $this->assertFileExists(public_path('images/cctv-outside.png'));

        // Дотор: CCTV-4.2 → 4-р давхар, 1-р шатны хонгил
        $this->actingAs($this->requester)->post('/camera-requests', $this->payload(['camera_no' => 'CCTV-4.2']))->assertSessionHasNoErrors();
        $r = CameraRequest::latest('id')->firstOrFail();
        $this->assertSame(['inside', '4-р давхар', '1-р шатны хонгил', 'CCTV-4.2'], [$r->placement, $r->floor, $r->location, $r->camera_no]);
        $this->assertSame('4-р давхар · 1-р шатны хонгил · камер CCTV-4.2', $r->locationLabel());

        // Гадна: CCTV-14 → Гаражийн барилга
        $this->actingAs($this->requester)->post('/camera-requests', $this->payload(['placement' => 'outside', 'camera_no' => 'CCTV-14']))->assertSessionHasNoErrors();
        $this->assertSame('Барилгын гадна · Гаражийн барилга · камер CCTV-14', CameraRequest::latest('id')->first()->locationLabel());

        // Байрлалд байхгүй камер, гараар бичсэн нэр болохгүй
        $this->actingAs($this->requester)->post('/camera-requests', $this->payload(['placement' => 'outside', 'camera_no' => 'CCTV-1']))
            ->assertSessionHasErrors('camera_no');
        $this->actingAs($this->requester)->post('/camera-requests', $this->payload(['camera_no' => 'CAM-07']))
            ->assertSessionHasErrors('camera_no');
    }

    public function test_mab_page_links_to_camera_requests(): void
    {
        $this->actingAs($this->requester)->get('/access-requests')
            ->assertSee('href="'.route('camera-requests.index').'"', false);
    }
}
