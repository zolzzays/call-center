<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\AccessRequestType;
use App\Models\AccessType;
use App\Models\Department;
use App\Models\Position;
use App\Models\RepairCategory;
use App\Models\RepairType;
use App\Models\SystemModule;
use App\Models\User;
use App\Notifications\AccessRequestUpdated;
use App\Notifications\AccessReviewDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** «Мэдээллийн системд хандах эрхийн маягт» (журмын Хавсралт 1)-ын дагуух хандах эрхийн хүсэлт */
class AccessRequestTest extends TestCase
{
    use RefreshDatabase;

    private Department $mode;

    private User $requester;

    private User $head;

    private User $security;

    private User $securityHead;

    private User $chief;

    private User $sysadmin;

    private RepairCategory $dis;

    private RepairCategory $vpn;

    private SystemModule $outage;

    private SystemModule $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mode = Department::create(['name' => 'Горим төлөвлөлт, тооцооны алба']);
        $it = Department::create(['name' => 'Мэдээллийн технологийн төв']);
        $board = Department::create(['name' => 'Удирдлага']);

        $person = fn (string $name, Department $d, string $position, ?string $role = null) => User::factory()->create([
            'name' => $name,
            'email' => str()->slug($name).'@example.mn',
            'department_id' => $d->id,
            'position_id' => Position::create(['department_id' => $d->id, 'name' => $position, 'access_role' => $role])->id,
        ]);

        $this->requester = $person('Эрдэнэчимэг', $this->mode, 'Төлөвлөлтийн ахлах инженер');
        $this->head = $person('Дарга Бат', $this->mode, 'Албаны дарга', 'head');
        $this->security = $person('Мөнхбат', $it, 'Мэдээллийн аюулгүй байдлын инженер', 'security');
        $this->securityHead = $person('МТТ Дарга', $it, 'Төвийн дарга', 'security_head');
        $this->chief = $person('Ерөнхий Дорж', $board, 'Ерөнхий диспетчер', 'chief');
        $this->sysadmin = $person('Баттулга', $it, 'Системийн админ', 'system');

        // Системүүд: dis.energy.mn модультай; VPN модульгүй
        $software = RepairType::create(['name' => 'Програм хангамж']);
        $this->dis = RepairCategory::create(['repair_type_id' => $software->id, 'name' => 'dis.energy.mn']);
        $this->vpn = RepairCategory::create(['repair_type_id' => RepairType::create(['name' => 'Сүлжээ'])->id, 'name' => 'VPN']);
        $group = SystemModule::create(['repair_category_id' => $this->dis->id, 'name' => 'Шуурхай ажиллагаа']);
        $this->outage = SystemModule::create(['repair_category_id' => $this->dis->id, 'parent_id' => $group->id, 'name' => 'Тасралтын мэдээ']);
        $this->source = SystemModule::create(['repair_category_id' => $this->dis->id, 'parent_id' => $group->id, 'name' => 'Эх үүсвэр']);
    }

    private function type(string $name): int
    {
        return AccessRequestType::where('name', $name)->value('id');
    }

    private function level(string $name): int
    {
        return AccessType::where('name', $name)->value('id');
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'request_type_id' => $this->type('Шинэ хэрэглэгч үүсгэх'),
            'phone' => '99112233',
            'repair_category_id' => $this->dis->id,
            'modules' => [$this->outage->id],
            'access_type_id' => $this->level('Ерөнхий хэрэглэгч'),
            'scope' => 'Дотоод сүлжээнээс, түр хугацаанд.',
            'ends_on' => now()->addMonth()->format('Y-m-d\TH:i'),
            'reason' => 'Горимын тооцоо оруулах ажлын хүрээнд.',
            'confirm' => '1',
        ];
    }

    private function approvers(): array
    {
        return [$this->head, $this->security, $this->securityHead, $this->chief];
    }

    private function execution(array $overrides = []): array
    {
        return $overrides + [
            'exec_action' => 'created',
            'exec_result' => 'full',
            'exec_rights' => 'Тасралтын мэдээ: унших, засах',
            'account_id' => 'erdenechimeg',
            'executed_at' => now()->format('Y-m-d\TH:i'),
        ];
    }

    /** Бүх шатаар батлуулж, систем хариуцсан ажилтнаар гүйцэтгүүлсэн хүсэлт */
    private function grantedRequest(array $overrides = []): AccessRequest
    {
        $this->actingAs($this->requester)->post('/access-requests', $this->payload($overrides))->assertSessionHasNoErrors();
        $r = AccessRequest::latest('id')->firstOrFail();
        foreach ($this->approvers() as $approver) {
            if ($r->fresh()->canBeApprovedBy($approver)) {
                $this->actingAs($approver)->put("/access-requests/{$r->id}/approve");
            }
        }
        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution())->assertSessionHasNoErrors();

        return $r->fresh();
    }

    public function test_menu_is_hidden_from_user_role(): void
    {
        foreach ([User::factory()->assignee()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get('/tickets')->assertSee('href="'.route('access-requests.index').'"', false)->assertSee('aria-controls="mabMenu"', false);
            $this->actingAs($user)->get('/access-requests/create')->assertOk()->assertSee('Мэдээллийн системд хандах эрхийн маягт');
        }

        $plain = User::factory()->create();
        $this->assertTrue($plain->hasRole(\App\Models\Role::USER));
        $this->actingAs($plain)->get('/tickets')->assertOk()
            ->assertDontSee('aria-controls="mabMenu"', false)
            ->assertDontSee('href="'.route('access-requests.index').'"', false);
    }

    public function test_form_follows_appendix_1(): void
    {
        $this->actingAs($this->requester)->get('/access-requests/create')->assertOk()
            ->assertSeeInOrder([
                'Мэдээллийн системд хандах эрхийн маягт',
                'Хүсэлтийн төрөл', 'Шинэ хэрэглэгч үүсгэх', 'Хандах эрхийг өөрчлөх', 'Хэрэглэгчийг, хандах эрхийг устгах',
                '1. Ерөнхий мэдээлэл', 'Овог, нэр', 'Эрдэнэчимэг', 'Алба нэгж', 'Албан тушаал', 'Төлөвлөлтийн ахлах инженер', 'Утас', 'И-мэйл',
                '2. Хандах эрхийн мэдээлэл', 'Хандах системийн нэр', 'Хандах эрхийн түвшин',
                'Ерөнхий хэрэглэгч', 'Админ хэрэглэгч', 'Хязгаарлагдмал эрхтэй хэрэглэгч', 'Бусад (тайлбар)',
                '3. Хандах эх үүсвэр болон орон зай, хугацаа', '4. Зорилго', 'Хандах эрх авах зорилго',
                'Танилт, нэвтрэлтийн эрхийн мэдээллийг бусдад дамжуулахгүй, тараахгүй байх үүргээ',
            ])
            ->assertDontSee('Давуу')
            ->assertDontSee('Системийн эзэмшигч');
    }

    public function test_full_flow_four_stages_then_system_staff_executes(): void
    {
        Notification::fake();

        // 3.3.1 Хүсэлт гаргах
        $this->actingAs($this->requester)->post('/access-requests', $this->payload())->assertSessionHasNoErrors();
        $r = AccessRequest::firstOrFail();
        $this->assertSame('МАБ-'.now()->format('Y').'-0001', $r->number);
        $this->assertSame('pending_head', $r->status);
        $this->assertNotNull($r->confirmed_at);
        Notification::assertSentTo($this->head, AccessRequestUpdated::class, fn ($n) => $n->event === 'pending');

        // Дараагийн шатны хүмүүс одоо батлах эрхгүй; илгээгч өөрөө батлахгүй
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/approve")->assertForbidden();
        $this->actingAs($this->requester)->put("/access-requests/{$r->id}/approve")->assertForbidden();
        $this->actingAs($this->head)->get('/access-requests')->assertSee($r->number)->assertSee('class="nav-count"', false);

        // Нэгжийн удирдлага → МАБ-ын инженер → МАБ хариуцсан нэгжийн удирдлага → Ерөнхий диспетчер
        $flow = [
            [$this->head, 'pending_security', $this->security],
            [$this->security, 'pending_security_head', $this->securityHead],
            [$this->securityHead, 'pending_chief', $this->chief],
        ];
        foreach ($flow as [$actor, $status, $next]) {
            $this->actingAs($next)->get('/access-requests')->assertDontSee($r->number.'</a>', false);
            $this->actingAs($actor)->put("/access-requests/{$r->id}/approve", ['note' => 'Зөв.'])->assertSessionHasNoErrors();
            $this->assertSame($status, $r->fresh()->status);
            Notification::assertSentTo($next, AccessRequestUpdated::class, fn ($n) => $n->event === 'pending' && $n->request->is($r));
        }

        $this->actingAs($this->chief)->put("/access-requests/{$r->id}/approve", ['note' => 'Нэг сараар.']);
        $this->assertSame('approved', $r->fresh()->status);
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, fn ($n) => $n->event === 'approved');
        Notification::assertSentTo($this->sysadmin, AccessRequestUpdated::class, fn ($n) => $n->event === 'grant');

        // 3.3.6 Систем хариуцсан ажилтан л гүйцэтгэнэ
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/execute", $this->execution())->assertForbidden();
        $this->actingAs($this->chief)->put("/access-requests/{$r->id}/execute", $this->execution())->assertForbidden();
        $this->actingAs($this->sysadmin)->get('/access-requests')->assertSee($r->number);
        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", ['exec_action' => 'created', 'exec_result' => 'full', 'executed_at' => now()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['account_id', 'exec_rights']);

        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution([
            'temporary_password' => 'Tmp#2026x',
            'instructions' => 'VPN-ээр холбогдоод нэвтэрнэ.',
        ]))->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame(['granted', 'erdenechimeg', 'created', 'full'], [$r->status, $r->account_id, $r->exec_action, $r->exec_result]);
        $this->assertTrue($r->executor->is($this->sysadmin));
        $this->assertNotNull($r->granted_at);

        // Хэрэглэгчид ID, олгосон эрх, заавар очно; нууц үг гүйцэтгэлд оруулахгүй, ямар ч хэлбэрээр дамжихгүй
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, function ($n) {
            $lines = collect($n->toMail($this->requester)->introLines);

            return $n->event === 'granted'
                && $lines->contains('**Хэрэглэгчийн нэр / ID:** erdenechimeg')
                && $lines->contains('**Заавар:** VPN-ээр холбогдоод нэвтэрнэ.')
                && ! $lines->contains(fn ($l) => str_contains($l, 'Tmp#2026x') || str_contains($l, 'нууц үг'));
        });

        $this->assertDatabaseMissing('access_requests', ['instructions' => 'Tmp#2026x']);
        $this->assertDatabaseMissing('access_request_steps', ['note' => 'Tmp#2026x']);

        // Маягтын баталгаажуулалт (гарын үсгийн хэсэг) ба гүйцэтгэл
        $this->actingAs($this->requester)->get("/access-requests/{$r->id}")
            ->assertSee('erdenechimeg')
            ->assertDontSee('Tmp#2026x')
            ->assertSeeInOrder([
                'Хүсэлтийн дугаар №', $r->number, '☑', 'Шинэ хэрэглэгч үүсгэх',
                'Баталгаажуулалт',
                'Хүсэлтийг зөвшөөрч баталгаажуулсан Ерөнхий диспетчер', 'Баталсан', '/Ерөнхий Дорж/', 'Нэг сараар.', 'он',
                'Хүсэлт гаргасан нэгжийн удирдлага', 'Зөвшөөрсөн', '/Дарга Бат/',
                'Хүсэлтийг хянасан МАБ хариуцсан нэгжийн удирдлага', 'Зөвшөөрсөн', '/МТТ Дарга/',
                'Хүсэлтийг хянаж, гүйцэтгэсэн тус системийн хариуцсан ажилтан', 'Үүсгэсэн · Бүрэн', '/Баттулга/',
                'МАБ-ын инженер', 'Нийцсэн', '/Мөнхбат/',
                'тараахгүй байх үүргээ хүлээн зөвшөөрсөн ажилтан', 'Хүлээн зөвшөөрсөн', '/Эрдэнэчимэг/',
                'Гүйцэтгэл', 'Тасралтын мэдээ: унших, засах',
            ]);
    }

    public function test_optional_stages_are_skipped_when_nobody_holds_them(): void
    {
        // Нэгжийн дарга идэвхгүй, МАБ нэгжийн удирдлага бүртгэлгүй
        $this->head->update(['is_active' => false]);
        $this->securityHead->update(['is_active' => false]);

        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['repair_category_id' => $this->vpn->id, 'modules' => []]));
        $r = AccessRequest::firstOrFail();
        $this->assertSame('pending_security', $r->status);
        $this->assertSame(['submitted', 'skipped'], $r->steps->pluck('action')->all());

        $this->actingAs($this->security)->put("/access-requests/{$r->id}/approve");
        $this->assertSame('pending_chief', $r->fresh()->status);
        $this->assertStringContainsString('МАБ хариуцсан нэгжийн удирдлага бүртгэлгүй', $r->fresh()->steps->last()->note);
    }

    public function test_it_head_approves_as_security_unit_head_when_none_is_assigned(): void
    {
        // «МАБ хариуцсан нэгжийн удирдлага» томилоогүй: МАБ-ын инженерийн нэгжийн (МТТ) дарга батална
        $this->securityHead->update(['is_active' => false]);
        $itHead = User::factory()->create([
            'name' => 'МТТ Төвийн дарга',
            'department_id' => $this->security->department_id,
            'position_id' => Position::create(['department_id' => $this->security->department_id, 'name' => 'МТТ-ийн дарга', 'access_role' => 'head'])->id,
        ]);
        $this->assertTrue(AccessRequest::isSecurityHead($itHead));
        $this->assertFalse(AccessRequest::isSecurityHead($this->head));

        $r = $this->grantedRequestUntil('pending_security_head');
        $this->assertSame('pending_security_head', $r->status);

        // Өөр хэлтсийн хүсэлтийг харж, «Батлах» жагсаалтад гарч, зөвшөөрнө
        $this->actingAs($itHead)->get('/access-requests')->assertSee($r->number);
        $this->actingAs($itHead)->get("/access-requests/{$r->id}")->assertOk()->assertSee('Хүсэлтийг хянасан МАБ хариуцсан нэгжийн удирдлага');
        $this->actingAs($this->head)->put("/access-requests/{$r->id}/approve")->assertForbidden();
        $this->actingAs($itHead)->put("/access-requests/{$r->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('pending_chief', $r->fresh()->status);

        // Олгосон эрхийг хянах, түдгэлзүүлэх, цуцлах
        $this->actingAs($this->chief)->put("/access-requests/{$r->id}/approve");
        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution());
        $this->actingAs($itHead)->get('/access-requests/audit')->assertOk()->assertSee($r->number);
        $this->actingAs($itHead)->put("/access-requests/{$r->id}/revoke", ['mode' => 'suspended', 'revoke_reason' => 'audit'])->assertSessionHasNoErrors();
        $this->assertSame('suspended', $r->fresh()->status);

        // Томилогдсон «МАБ хариуцсан нэгжийн удирдлага» байвал тэр л батална
        $this->securityHead->update(['is_active' => true]);
        $this->assertFalse(AccessRequest::isSecurityHead($itHead));
    }

    public function test_head_only_sees_and_approves_own_department(): void
    {
        $other = User::factory()->create(['department_id' => Department::create(['name' => 'Санхүү'])->id]);
        $otherHead = User::factory()->create([
            'department_id' => $other->department_id,
            'position_id' => Position::create(['department_id' => $other->department_id, 'name' => 'Албаны дарга', 'access_role' => 'head'])->id,
        ]);

        $this->actingAs($this->requester)->post('/access-requests', $this->payload());
        $r = AccessRequest::firstOrFail();

        $this->actingAs($otherHead)->put("/access-requests/{$r->id}/approve")->assertForbidden();
        $this->actingAs($otherHead)->get("/access-requests/{$r->id}")->assertForbidden();
        $this->actingAs($other)->get("/access-requests/{$r->id}")->assertForbidden();
    }

    public function test_return_with_reason_and_final_rejection(): void
    {
        Notification::fake();
        $this->actingAs($this->requester)->post('/access-requests', $this->payload());
        $r = AccessRequest::firstOrFail();
        $this->actingAs($this->head)->put("/access-requests/{$r->id}/approve");

        // 3.5 МАБ-ын инженер «Нийцээгүй» → буцаана, үндэслэл заавал
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/reject", ['reject_reason' => ''])
            ->assertSessionHasErrors('reject_reason');
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/reject", ['reject_reason' => 'Хүрээ хэт өргөн.']);

        $this->assertSame('returned', $r->fresh()->status);
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, fn ($n) => $n->event === 'rejected'
            && collect($n->toMail($this->requester)->introLines)->contains('**Шалтгаан:** Хүрээ хэт өргөн.'));
        $this->actingAs($this->securityHead)->put("/access-requests/{$r->id}/approve")->assertForbidden();
        $this->actingAs($this->requester)->get("/access-requests/{$r->id}")->assertSee('Нийцээгүй')->assertSee('Буцаасан');

        // Ерөнхий диспетчер татгалзвал «Татгалзсан»
        $second = $this->grantedRequestUntil('pending_chief');
        $this->actingAs($this->chief)->put("/access-requests/{$second->id}/reject", ['reject_reason' => 'Шаардлагагүй.']);
        $this->assertSame('rejected', $second->fresh()->status);
        $this->actingAs($this->requester)->get("/access-requests/{$second->id}")->assertSee('Татгалзсан');
    }

    private function grantedRequestUntil(string $status, array $overrides = []): AccessRequest
    {
        $this->actingAs($this->requester)->post('/access-requests', $this->payload($overrides));
        $r = AccessRequest::latest('id')->firstOrFail();
        foreach ($this->approvers() as $approver) {
            if ($r->fresh()->status === $status) {
                break;
            }
            $this->actingAs($approver)->put("/access-requests/{$r->id}/approve");
        }

        return $r->fresh();
    }

    public function test_other_access_level_needs_description(): void
    {
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['access_type_id' => 'other']))
            ->assertSessionHasErrors('access_other');

        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['access_type_id' => 'other', 'access_other' => 'Зөвхөн тайлан татах']))
            ->assertSessionHasNoErrors();
        $r = AccessRequest::firstOrFail();
        $this->assertNull($r->access_type_id);
        $this->assertSame('Бусад: Зөвхөн тайлан татах', $r->accessTypeLabel());
        $this->actingAs($this->requester)->get("/access-requests/{$r->id}")->assertSee('Бусад (тайлбар): Зөвхөн тайлан татах');

        // Түвшин сонгосон бол «Бусад» тайлбар хадгалагдахгүй
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['access_other' => 'x']))->assertSessionHasNoErrors();
        $this->assertNull(AccessRequest::latest('id')->first()->access_other);
    }

    public function test_execution_results_and_request_kinds(): void
    {
        // Боломжгүй бол шалтгаан заавал, төлөв «Гүйцэтгэх боломжгүй»
        $r = $this->grantedRequestUntil('approved');
        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution(['exec_result' => 'impossible', 'exec_rights' => '', 'account_id' => '']))
            ->assertSessionHasErrors('exec_note');
        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution(['exec_result' => 'impossible', 'exec_rights' => '', 'account_id' => '', 'exec_note' => 'Лиценз хүрэлцээгүй.']))
            ->assertSessionHasNoErrors();
        $this->assertSame('failed', $r->fresh()->status);

        // «Цуцлах» хүсэлт: гүйцэтгэлд анхдагчаар «Цуцалсан», төлөв «Цуцалсан»
        $revoke = $this->grantedRequestUntil('approved', ['request_type_id' => $this->type('Хэрэглэгчийг, хандах эрхийг устгах')]);
        $this->assertSame('revoked', $revoke->defaultExecAction());
        $this->actingAs($this->sysadmin)->get("/access-requests/{$revoke->id}")->assertSee('value="revoked" checked', false);
        $this->actingAs($this->sysadmin)->put("/access-requests/{$revoke->id}/execute", $this->execution(['exec_action' => 'revoked']));
        $this->assertSame('revoked', $revoke->fresh()->status);
    }

    public function test_periodic_review_suspend_and_revoke(): void
    {
        $r = $this->grantedRequest();
        Notification::fake();

        // Хяналт, аудит хуудсыг МАБ-ын инженер, МАБ нэгжийн удирдлага, админ л харна
        $this->actingAs($this->requester)->get('/access-requests/audit')->assertForbidden();
        $this->actingAs($this->sysadmin)->get('/access-requests/audit')->assertForbidden();
        $this->actingAs($this->securityHead)->get('/access-requests/audit')->assertOk();
        $this->actingAs($this->security)->get('/access-requests/audit')->assertOk()->assertSee($r->number)->assertSee('erdenechimeg');

        // 7.2.1 Энгийн эрх хагас жил тутам
        $this->travel(100)->days();
        $this->assertFalse($r->fresh()->needsReview());
        $this->travel(90)->days();
        $this->assertTrue($r->fresh()->needsReview());
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/review");
        $this->assertFalse($r->fresh()->needsReview());

        // Хэрэглэгч өөрөө хянах, түдгэлзүүлэх эрхгүй
        $this->actingAs($this->requester)->put("/access-requests/{$r->id}/revoke", ['revoke_reason' => 'inactive'])->assertForbidden();

        // 8.5 Түр түдгэлзүүлэх
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/revoke", ['mode' => 'suspended', 'revoke_reason' => 'violation', 'revoke_note' => 'Сэжигтэй нэвтрэлт.']);
        $r->refresh();
        $this->assertSame('suspended', $r->status);
        $this->assertSame('МАБ-ын зөрчил, зөвшөөрөлгүй хандалт: Сэжигтэй нэвтрэлт.', $r->revoke_reason);
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, fn ($n) => $n->event === 'suspended');
        Notification::assertSentTo($this->sysadmin, AccessRequestUpdated::class, fn ($n) => $n->event === 'disable');

        // Өөр эрхийг цуцлах
        $second = $this->grantedRequest(['repair_category_id' => $this->vpn->id, 'modules' => []]);
        $this->actingAs($this->security)->put("/access-requests/{$second->id}/revoke", ['revoke_reason' => 'inactive', 'revoke_note' => 'Нэвтрээгүй.']);
        $this->assertSame('revoked', $second->fresh()->status);
        $this->assertSame('60 хоног идэвхгүй: Нэвтрээгүй.', $second->fresh()->revoke_reason);

        $this->actingAs($this->security)->get('/access-requests/audit')->assertSee('Эрх цуцалсан')->assertSee('Эрх түдгэлзүүлсэн')->assertSee('МАБ-ын инженер хянасан');
    }

    public function test_privileged_access_is_reviewed_quarterly(): void
    {
        $r = $this->grantedRequest(['access_type_id' => $this->level('Админ хэрэглэгч')]);
        $this->assertTrue($r->isPrivileged());

        $this->travel(92)->days();
        $this->assertTrue($r->fresh()->needsReview());
    }

    public function test_access_is_revoked_automatically_when_user_leaves_or_transfers(): void
    {
        $r = $this->grantedRequest();
        $this->requester->update(['department_id' => Department::create(['name' => 'Техник хяналтын алба'])->id]);

        $this->assertSame('revoked', $r->fresh()->status);
        $this->assertStringContainsString('шилжсэн', $r->fresh()->revoke_reason);

        $this->requester->update(['department_id' => $this->mode->id]);
        $second = $this->grantedRequest(['repair_category_id' => $this->vpn->id, 'modules' => []]);
        $this->requester->update(['is_active' => false]);

        $this->assertSame('revoked', $second->fresh()->status);
        $this->assertStringContainsString('Ажлаас гарсан', $second->fresh()->revoke_reason);
        $this->assertNull($second->fresh()->steps->last()->user_id);
    }

    public function test_daily_monitor_expires_reminds_and_sends_review_digest(): void
    {
        $expiring = $this->grantedRequest(['ends_on' => now()->addDays(10)->format('Y-m-d\TH:i')]);
        $longLived = $this->grantedRequest(['ends_on' => '', 'repair_category_id' => $this->vpn->id, 'modules' => []]);
        Notification::fake();

        $this->travel(7)->months();
        $this->artisan('access:monitor')->assertSuccessful();

        $this->assertSame('expired', $expiring->fresh()->status);
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, fn ($n) => $n->event === 'expired');

        // 6 сар өнгөрсөн тул нууц үг солих сануулга
        $this->assertNotNull($longLived->fresh()->password_reminded_at);
        Notification::assertSentTo($this->requester, AccessRequestUpdated::class, fn ($n) => $n->event === 'password'
            && $n->request->is($longLived));

        // Хагас жил хянагдаагүй тул МАБ-ын инженерт жагсаалт
        Notification::assertSentTo($this->security, AccessReviewDigest::class, fn ($n) => $n->requests->contains('id', $longLived->id));

        // Дахин ажиллуулахад сануулга давхардахгүй
        Notification::fake();
        $this->artisan('access:monitor');
        Notification::assertNotSentTo($this->requester, AccessRequestUpdated::class);
    }

    public function test_system_name_and_its_modules_are_selected(): void
    {
        Notification::fake();

        $this->actingAs($this->requester)->get('/access-requests/create')
            ->assertSee('Хандах системийн нэр')
            ->assertSee('<option value="'.$this->dis->id.'"', false)
            ->assertSee('Тасралтын мэдээ');

        // Модультай системд модуль сонгохгүй бол алдаа; өөр системийн модуль болохгүй
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['modules' => []]))
            ->assertSessionHasErrors('modules');
        $other = SystemModule::create(['repair_category_id' => $this->vpn->id, 'name' => 'Алсын холболт']);
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['modules' => [$other->id]]))
            ->assertSessionHasErrors('modules.0');
        $other->delete();

        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['modules' => [$this->outage->id, $this->source->id]]))
            ->assertSessionHasNoErrors();
        $r = AccessRequest::latest('id')->firstOrFail();

        $this->assertSame('dis.energy.mn', $r->system);
        $this->assertSame(['Шуурхай ажиллагаа › Тасралтын мэдээ', 'Шуурхай ажиллагаа › Эх үүсвэр'], $r->moduleNames());

        $this->actingAs($this->requester)->get("/access-requests/{$r->id}")
            ->assertSee('Модулиуд')->assertSee('Шуурхай ажиллагаа › Эх үүсвэр');
        Notification::assertSentTo($this->head, AccessRequestUpdated::class, fn ($n) => $n->request->is($r)
            && collect($n->toMail($this->head)->introLines)->contains('**Модулиуд:** Шуурхай ажиллагаа › Тасралтын мэдээ, Шуурхай ажиллагаа › Эх үүсвэр'));
    }

    public function test_validation(): void
    {
        $this->actingAs($this->requester)->post('/access-requests', [])
            ->assertSessionHasErrors(['request_type_id', 'phone', 'repair_category_id', 'access_type_id', 'scope', 'reason', 'confirm']);

        // Дуусах хугацаа өнгөрсөн байж болохгүй
        $this->actingAs($this->requester)->post('/access-requests', $this->payload([
            'ends_on' => now()->subDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('ends_on');

        // Идэвхгүй (журмын хуучин) төрлийг сонгож болохгүй
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['request_type_id' => $this->type('Түдгэлзүүлэх')]))
            ->assertSessionHasErrors('request_type_id');

        // Дуусах хугацаагүй бол байнгын эрх; заасан бол түр
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['ends_on' => '']))->assertSessionHasNoErrors();
        $r = AccessRequest::firstOrFail();
        $this->assertSame('permanent', $r->term);
        $this->assertStringContainsString('Байнгын', $r->periodLabel());
        $this->actingAs($this->requester)->post('/access-requests', $this->payload())->assertSessionHasNoErrors();
        $this->assertSame('temporary', AccessRequest::latest('id')->first()->term);

        // Утсыг өмнөх хүсэлтээс бөглөнө
        $this->actingAs($this->requester)->get('/access-requests/create')->assertSee('value="99112233"', false);
    }

    public function test_admin_manages_access_levels_in_settings(): void
    {
        $admin = User::factory()->admin()->create();

        // Журмын 4 түвшин
        $this->actingAs($admin)->get('/settings/access-types')->assertOk()
            ->assertSee('Хандах эрхийн түвшин')->assertSee('Ерөнхий хэрэглэгч')->assertSee('Хязгаарлагдмал эрхтэй хэрэглэгч')->assertSee('Админ хэрэглэгч');
        $this->assertTrue(AccessType::where('name', 'Админ хэрэглэгч')->value('privileged'));
        $this->assertFalse(AccessType::where('name', 'Ерөнхий хэрэглэгч')->value('privileged'));
        $this->assertFalse(AccessType::where('name', 'Давуу')->value('is_active'));

        $this->actingAs($admin)->post('/settings/access-types', ['name' => 'Системийн админ', 'privileged' => '1', 'is_active' => '1'])
            ->assertRedirect('/settings/access-types');
        $level = AccessType::where('name', 'Системийн админ')->firstOrFail();
        $this->assertTrue($level->privileged);

        // Ашиглагдсан түвшинг устгахгүй; идэвхгүй бол сонгож болохгүй
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['access_type_id' => $level->id, 'admin_target' => 'a', 'admin_actions' => 'b', 'admin_monitor' => 'c', 'admin_period' => 'd']))->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete("/settings/access-types/{$level->id}")->assertSessionHas('error');
        $this->actingAs($admin)->put("/settings/access-types/{$level->id}", ['name' => 'Системийн админ']);
        $this->assertFalse($level->fresh()->is_active);
        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['access_type_id' => $level->id]))
            ->assertSessionHasErrors('access_type_id');

        $this->actingAs($this->requester)->get('/settings/access-types')->assertForbidden();
    }

    public function test_admin_manages_request_types_in_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/settings/access-request-types')->assertOk()
            ->assertSee('Хүсэлтийн төрөл')->assertSee('Хэрэглэгчийг, хандах эрхийг устгах')->assertSee('Гүйцэтгэлийн үйлдэл');

        // Гүйцэтгэлийн үйлдэл заавал
        $this->actingAs($admin)->post('/settings/access-request-types', ['name' => 'Нууц үг сэргээх', 'is_active' => '1'])
            ->assertSessionHasErrors('action');
        $this->actingAs($admin)->post('/settings/access-request-types', ['name' => 'Нууц үг сэргээх', 'action' => 'restore', 'is_active' => '1'])
            ->assertRedirect('/settings/access-request-types');
        $type = AccessRequestType::where('name', 'Нууц үг сэргээх')->firstOrFail();

        $this->actingAs($this->requester)->post('/access-requests', $this->payload(['request_type_id' => $type->id]))->assertSessionHasNoErrors();
        $r = AccessRequest::firstOrFail();
        $this->assertSame('restored', $r->defaultExecAction());

        $this->actingAs($admin)->delete("/settings/access-request-types/{$type->id}")->assertSessionHas('error');
        $this->actingAs($this->requester)->get('/settings/access-request-types')->assertForbidden();
    }

    public function test_admin_sets_security_head_role(): void
    {
        $admin = User::factory()->admin()->create();

        // Маягтад системийн эзэмшигчийн шат байхгүй
        $this->actingAs($admin)->get("/settings/repair-categories/{$this->vpn->id}/edit")->assertOk()->assertDontSee('Системийн эзэмшигч');

        $position = Position::create(['department_id' => $this->mode->id, 'name' => 'МАБ хариуцсан менежер']);
        $this->actingAs($admin)->put("/settings/positions/{$position->id}", [
            'department_id' => $this->mode->id, 'name' => $position->name, 'access_role' => 'security_head', 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('security_head', $position->fresh()->access_role);
        $this->actingAs($admin)->get('/settings/positions')->assertSee('МАБ хариуцсан нэгжийн удирдлага');
    }

    public function test_newly_assigned_chief_is_notified_of_waiting_requests(): void
    {
        $this->chief->update(['is_active' => false]);
        $this->actingAs($this->requester)->post('/access-requests', $this->payload())->assertSessionHasNoErrors();
        $r = AccessRequest::latest('id')->firstOrFail();
        foreach ([$this->head, $this->security, $this->securityHead] as $approver) {
            $this->actingAs($approver)->put("/access-requests/{$r->id}/approve");
        }
        $this->assertSame('pending_chief', $r->fresh()->status);

        // Ерөнхий диспетчерийг хожим томилоход хүлээгдэж буй хүсэлтийн мэдэгдэл (хонх) ирнэ, давхардахгүй
        $this->chief->update(['is_active' => true]);
        $this->chief->update(['department_id' => $this->chief->department_id, 'is_active' => true, 'name' => 'Ч.Амарсанаа']);
        $newChief = User::factory()->create(['position_id' => $this->chief->position_id, 'department_id' => $this->chief->department_id]);
        $newChief->update(['name' => 'Шинэ диспетчер']);

        foreach ([$this->chief, $newChief] as $chief) {
            $this->assertSame(1, $chief->notifications()->count());
            $n = $chief->notifications()->first();
            $this->assertSame([$r->id, 'pending', 'chief'], [$n->data['request_id'], $n->data['event'], $n->data['stage']]);
            $this->actingAs($chief)->get('/dashboard')->assertSee("{$r->number} — хянах хүсэлт ирлээ");
        }
    }

    public function test_category_assignees_execute_after_chief_approval(): void
    {
        Notification::fake();
        $main = User::factory()->assignee()->create(['name' => 'Б.Гантулга', 'email' => 'g@example.mn']);
        $co = User::factory()->assignee()->create(['name' => 'О.Золзаяа', 'email' => 'z@example.mn']);
        $this->dis->update(['assignee_id' => $main->id, 'co_assignee_id' => $co->id]);

        $this->actingAs($this->requester)->post('/access-requests', $this->payload())->assertSessionHasNoErrors();
        $r = AccessRequest::latest('id')->firstOrFail();
        foreach ($this->approvers() as $approver) {
            if ($r->fresh()->canBeApprovedBy($approver)) {
                $this->actingAs($approver)->put("/access-requests/{$r->id}/approve");
            }
        }
        $this->assertSame('approved', $r->fresh()->status);

        // Ангиллын хариуцагчид гүйцэтгэх мэдэгдэл очиж, «Батлах» жагсаалтад гарна; бусад систем хариуцсан ажилтанд биш
        Notification::assertSentTo([$main, $co], AccessRequestUpdated::class, fn ($n) => $n->event === 'grant');
        Notification::assertNotSentTo($this->sysadmin, AccessRequestUpdated::class, fn ($n) => $n->event === 'grant');
        $this->assertTrue(AccessRequest::awaiting($co)->whereKey($r->id)->exists());
        $this->assertFalse(AccessRequest::awaiting($this->sysadmin)->whereKey($r->id)->exists());
        $this->actingAs($main)->get("/access-requests/{$r->id}")->assertOk()->assertSee('Б.Гантулга, О.Золзаяа')->assertSee('Гүйцэтгэл бүртгэх')->assertDontSee('temporary_password');

        $this->actingAs($this->sysadmin)->put("/access-requests/{$r->id}/execute", $this->execution())->assertForbidden();

        // Хамтран хариуцагчийг солиход гүйцэтгэл хүлээж буй хүсэлтийн мэдэгдэл шинэ хариуцагчид очно
        $third = User::factory()->assignee()->create(['email' => 't@example.mn']);
        $this->dis->update(['co_assignee_id' => $third->id]);
        Notification::assertSentTo($third, AccessRequestUpdated::class, fn ($n) => $n->event === 'grant' && $n->request->is($r));
        $this->dis->update(['co_assignee_id' => $co->id]);

        $this->actingAs($co)->put("/access-requests/{$r->id}/execute", $this->execution())->assertSessionHasNoErrors();
        $this->assertTrue($r->fresh()->executor->is($co));

        // Цуцлахад системээс хаах мэдэгдэл мөн ангиллын хариуцагчид очно
        $this->actingAs($this->security)->put("/access-requests/{$r->id}/revoke", ['mode' => 'revoked', 'revoke_reason' => 'left'])->assertSessionHasNoErrors();
        Notification::assertSentTo($main, AccessRequestUpdated::class, fn ($n) => $n->event === 'disable');
    }
}
