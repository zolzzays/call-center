<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\Department;
use App\Models\Position;
use App\Models\RepairCategory;
use App\Models\RepairType;
use App\Models\SystemAccount;
use App\Models\User;
use App\Support\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $engineer;

    private RepairCategory $dis;

    private RepairCategory $vpn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engineer = User::factory()->assignee()->create(['name' => 'Б.Гантулга']);
        $type = RepairType::create(['name' => 'Програм хангамж']);
        $this->dis = RepairCategory::create(['repair_type_id' => $type->id, 'name' => 'dis.energy.mn', 'assignee_id' => $this->engineer->id]);
        $this->vpn = RepairCategory::create(['repair_type_id' => $type->id, 'name' => 'VPN']);
    }

    private function xlsx(array $rows): UploadedFile
    {
        $path = (new XlsxWriter)->addSheet('Sheet1', $rows)->save();

        return new UploadedFile($path, 'users.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function role(string $role): User
    {
        $d = Department::create(['name' => 'Хэлтэс '.$role]);

        return User::factory()->create(['department_id' => $d->id, 'position_id' => Position::create(['department_id' => $d->id, 'name' => 'А '.$role, 'access_role' => $role])->id]);
    }

    public function test_assignee_imports_excel_without_storing_passwords(): void
    {
        $file = $this->xlsx([
            ['Байгууллага', 'Алба нэгж', 'Хэрэглэгчийн нэр', 'Нууц үг', 'Эрхийн зохицуулалт', 'Нэр', 'Имэйл'],
            ['ДҮТ', 'МТТ', 'bat.b', 'Secret#123', 'Админ', 'Б.Бат', 'bat@example.mn'],
            ['ДҮТ', 'ТДА', 'saraa.d', 'Pass!456', 'Хэрэглэгч', 'Д.Сараа', 'буруу-имэйл'],
            ['ДҮТ', '', '', 'x', '', 'Нэргүй мөр', ''],
        ]);

        $this->actingAs($this->engineer)->post('/system-accounts/import', ['repair_category_id' => $this->dis->id, 'file' => $file])
            ->assertRedirect(route('system-accounts.index', ['system' => $this->dis->id]))
            ->assertSessionHas('status', fn ($m) => str_contains($m, '2 хэрэглэгч нэмэгдэж') && str_contains($m, 'Нууц үгийн баганыг хадгалаагүй') && str_contains($m, '1 мөрийг алгаслаа'));

        $bat = SystemAccount::where('username', 'bat.b')->firstOrFail();
        $this->assertSame(['ДҮТ', 'МТТ', 'Админ', 'Б.Бат', 'bat@example.mn', $this->dis->id], [$bat->organization, $bat->department, $bat->role, $bat->full_name, $bat->email, $bat->repair_category_id]);
        $this->assertNull(SystemAccount::where('username', 'saraa.d')->value('email'));

        // Нууц үг санд хаана ч хадгалагдаагүй
        foreach (DB::table('system_accounts')->get() as $row) {
            $this->assertStringNotContainsString('Secret#123', json_encode($row, JSON_UNESCAPED_UNICODE));
            $this->assertStringNotContainsString('Pass!456', json_encode($row, JSON_UNESCAPED_UNICODE));
        }

        // Дахин оруулахад ижил хэрэглэгчийн нэртэйг шинэчилнэ
        $this->post('/system-accounts/import', ['repair_category_id' => $this->dis->id, 'file' => $this->xlsx([
            ['Хэрэглэгчийн нэр', 'Эрхийн зохицуулалт'], ['bat.b', 'Хэрэглэгч'],
        ])])->assertSessionHas('status', fn ($m) => str_contains($m, '0 хэрэглэгч нэмэгдэж, 1 шинэчлэгдлээ'));
        $this->assertSame('Хэрэглэгч', $bat->fresh()->role);
        $this->assertSame(2, SystemAccount::count());

        $this->get('/system-accounts')->assertOk()->assertSee('bat.b')->assertSee('Д.Сараа')->assertDontSee('Secret#123');
    }

    public function test_excel_with_header_but_no_username_column_is_rejected(): void
    {
        $this->actingAs($this->engineer)->post('/system-accounts/import', ['repair_category_id' => $this->dis->id, 'file' => $this->xlsx([
            ['№', 'Байгууллага', 'Хэрэглэгчийн албан тушаал', 'Эрхийн зохицуулалт', 'Нэр'],
            ['1', 'ДҮТ', 'Админ', 'Удирдлага', ''],
            ['3', 'ДҮТ', 'Гүйцэтгэх захирал', 'Удирдлага / баталгаажуулах', 'Г.Балжинням'],
        ])])->assertSessionHasErrors(['file' => 'Файлд «Хэрэглэгчийн нэр» (нэвтрэх нэр) багана олдсонгүй. Олдсон баганууд: №, Байгууллага, Хэрэглэгчийн албан тушаал, Эрхийн зохицуулалт, Нэр. Загвар файлын дагуу бэлтгэнэ үү.']);

        $this->assertSame(0, SystemAccount::count());
    }

    public function test_headerless_excel_uses_the_given_column_order(): void
    {
        $this->actingAs($this->engineer)->post('/system-accounts/import', ['repair_category_id' => $this->dis->id, 'file' => $this->xlsx([
            ['ДҮТ', 'МТТ', 'od.e', 'Tmp123', 'Админ', 'О.Од-Эрдэнэ', 'od@example.mn'],
        ])])->assertSessionHasNoErrors();

        $a = SystemAccount::firstOrFail();
        $this->assertSame(['ДҮТ', 'МТТ', 'od.e', 'Админ', 'О.Од-Эрдэнэ', 'od@example.mn'], [$a->organization, $a->department, $a->username, $a->role, $a->full_name, $a->email]);
        $this->assertStringNotContainsString('Tmp123', json_encode(DB::table('system_accounts')->first(), JSON_UNESCAPED_UNICODE));
    }

    public function test_assignee_only_manages_own_systems_and_reviewers_only_view(): void
    {
        $other = SystemAccount::create(['repair_category_id' => $this->vpn->id, 'username' => 'vpn.user']);
        $own = SystemAccount::create(['repair_category_id' => $this->dis->id, 'username' => 'dis.user']);

        $this->actingAs($this->engineer)->get('/system-accounts')->assertOk()->assertSee('dis.user')->assertDontSee('vpn.user');
        $this->actingAs($this->engineer)->get("/system-accounts/{$other->id}/edit")->assertForbidden();
        $this->actingAs($this->engineer)->post('/system-accounts/import', ['repair_category_id' => $this->vpn->id, 'file' => $this->xlsx([['Хэрэглэгчийн нэр'], ['x']])])->assertForbidden();
        $this->actingAs($this->engineer)->put("/system-accounts/{$own->id}", ['repair_category_id' => $this->dis->id, 'username' => 'dis.user2'])->assertRedirect();
        $this->assertSame('dis.user2', $own->fresh()->username);

        foreach ([$this->role('security'), User::factory()->admin()->create()] as $reviewer) {
            $this->actingAs($reviewer)->get('/access-requests')->assertSee('href="'.route('system-accounts.index').'"', false);
            $this->actingAs($reviewer)->get('/system-accounts')->assertOk()->assertSee('vpn.user')->assertSee('dis.user2')->assertDontSee('Excel-ээс оруулах');
            $this->actingAs($reviewer)->get("/system-accounts/{$own->id}/edit")->assertForbidden();
        }

        $plain = User::factory()->create();
        $this->actingAs($plain)->get('/access-requests')->assertDontSee('Хэрэглэгчийн бүртгэл');
        $this->actingAs($plain)->get('/system-accounts')->assertForbidden();
    }

    public function test_responsible_engineer_sees_requesters_accounts_on_the_access_request(): void
    {
        $requester = User::factory()->create(['name' => 'А.Эрдэнэчимэг', 'email' => 'erdene@example.mn']);
        SystemAccount::create(['repair_category_id' => $this->dis->id, 'username' => 'erdenechimeg', 'role' => 'Хэрэглэгч', 'email' => 'erdene@example.mn']);
        SystemAccount::create(['repair_category_id' => $this->dis->id, 'username' => 'someone.else', 'email' => 'x@example.mn']);

        $r = new AccessRequest;
        $r->forceFill([
            'number' => 'МАБ-2026-0099', 'user_id' => $requester->id, 'repair_category_id' => $this->dis->id, 'system' => 'dis.energy.mn',
            'status' => 'pending_head', 'reason' => 'Ажлын шаардлага', 'term' => 'permanent', 'starts_on' => now(),
        ])->save();

        $this->actingAs($this->engineer)->get("/access-requests/{$r->id}")->assertOk()
            ->assertSee('Хэрэглэгчийн бүртгэл · dis.energy.mn')->assertSee('erdenechimeg')->assertDontSee('someone.else');

        $this->actingAs($requester)->get("/access-requests/{$r->id}")->assertOk()->assertDontSee('Хэрэглэгчийн бүртгэл · dis.energy.mn');
    }
}
