<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        $d = Department::create(['name' => 'МТТ '.$role]);

        return User::factory()->create([
            'department_id' => $d->id,
            'position_id' => Position::create(['department_id' => $d->id, 'name' => 'Ажилтан '.$role, 'access_role' => $role])->id,
        ]);
    }

    private function firewall(array $overrides = []): array
    {
        return $overrides + [
            'asset_type' => 'Firewall', 'vendor' => 'Palo Alto Networks', 'purpose' => 'Internet', 'model' => 'PL500',
            'software' => 'FirewareOS', 'version' => 'v12.0.13', 'hostname' => 'FW1', 'location' => 'Datacenter',
            'public_ip' => '202.131.17.10', 'private_ip' => '192.168.2.1', 'owner' => 'Security team', 'siem' => '1',
        ];
    }

    public function test_it_staff_keep_the_register_and_security_and_admin_only_review_it(): void
    {
        $asset = Asset::create(['asset_type' => 'Firewall', 'hostname' => 'FW1']);

        // Бусад хэрэглэгч, МАБ хариуцсан нэгжийн удирдлага: харагдахгүй
        foreach ([User::factory()->create(), $this->staff('security_head')] as $user) {
            $this->actingAs($user)->get('/access-requests')->assertOk()->assertDontSee('Хөрөнгийн бүртгэл');
            $this->actingAs($user)->get('/assets')->assertForbidden();
            $this->actingAs($user)->post('/assets', $this->firewall())->assertForbidden();
        }

        // Системийн админ, Мэдээлэл технологи хариуцсан инженер: бүртгэж, засна
        foreach ([$this->staff('system'), $this->staff('it')] as $user) {
            $this->actingAs($user)->get('/access-requests')->assertSee('href="'.route('assets.index').'"', false);
            $this->actingAs($user)->get('/assets')->assertOk()->assertSee('+ Хөрөнгө бүртгэх')->assertSee(route('assets.edit', $asset));
            $this->actingAs($user)->get('/assets/create')->assertOk();
            $this->actingAs($user)->get("/assets/{$asset->id}/edit")->assertOk();
        }

        // МАБ-ын инженер, админ: зөвхөн хянана (харах, Excel татах)
        foreach ([$this->staff('security'), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get('/access-requests')->assertSee('href="'.route('assets.index').'"', false);
            $this->actingAs($user)->get('/assets')->assertOk()->assertSee('FW1')
                ->assertDontSee('+ Хөрөнгө бүртгэх')->assertDontSee(route('assets.edit', $asset));
            $this->actingAs($user)->get('/assets/export')->assertOk();
            $this->actingAs($user)->get('/assets/create')->assertForbidden();
            $this->actingAs($user)->post('/assets', $this->firewall())->assertForbidden();
            $this->actingAs($user)->get("/assets/{$asset->id}/edit")->assertForbidden();
            $this->actingAs($user)->put("/assets/{$asset->id}", $this->firewall())->assertForbidden();
            $this->actingAs($user)->delete("/assets/{$asset->id}")->assertForbidden();
        }
        $this->assertModelExists($asset);
    }

    public function test_it_engineer_registers_edits_filters_and_deletes_assets(): void
    {
        $engineer = $this->staff('it');

        $this->actingAs($engineer)->post('/assets', $this->firewall())->assertRedirect('/assets');
        $this->post('/assets', $this->firewall(['asset_type' => 'Router', 'hostname' => 'Branchname', 'public_ip' => '', 'private_ip' => '192.168.1.5', 'owner' => 'IT team', 'location' => 'Branch name', 'siem' => '0']));
        $this->post('/assets', ['asset_type' => 'Application', 'hostname' => 'eoffice', 'private_ip' => '192.168.2.6', 'another' => '1'])
            ->assertRedirect('/assets/create');

        $fw = Asset::where('hostname', 'FW1')->firstOrFail();
        $this->assertSame([true, '202.131.17.10', $engineer->id], [$fw->siem, $fw->public_ip, $fw->created_by]);
        $this->assertNull(Asset::where('hostname', 'eoffice')->first()->siem);

        $this->get('/assets')->assertSeeInOrder(['FW1', 'Branchname', 'eoffice'])->assertSee('202.131.17.10');
        $this->get('/assets?type=Router')->assertSee('Branchname')->assertDontSee('FW1');
        $this->get('/assets?siem=1')->assertSee('FW1')->assertDontSee('Branchname');
        $this->get('/assets?q=192.168.2.6')->assertSee('eoffice')->assertDontSee('FW1');

        // IP хаяг шалгана
        $this->post('/assets', $this->firewall(['private_ip' => '192.168.300.1']))->assertSessionHasErrors('private_ip');
        $this->post('/assets', $this->firewall(['asset_type' => '']))->assertSessionHasErrors('asset_type');

        $this->get("/assets/{$fw->id}/edit")->assertOk()->assertSee('value="PL500"', false);
        $this->put("/assets/{$fw->id}", $this->firewall(['version' => 'v12.1.0', 'siem' => '0']))->assertRedirect('/assets');
        $this->assertSame(['v12.1.0', false], [$fw->fresh()->version, $fw->fresh()->siem]);

        $this->delete("/assets/{$fw->id}")->assertRedirect('/assets');
        $this->assertModelMissing($fw);
    }

    public function test_export_to_excel(): void
    {
        $this->actingAs($this->staff('system'))->post('/assets', $this->firewall());

        $this->get('/assets/export')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
