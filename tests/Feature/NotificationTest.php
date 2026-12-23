<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AccessReviewDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notifyUser(User $user): void
    {
        $user->notify(new AccessReviewDigest(collect()));
    }

    public function test_user_without_email_still_gets_in_app_notification(): void
    {
        $user = User::factory()->create(['email' => null]);
        $this->notifyUser($user);

        $this->assertSame(1, $user->unreadNotifications()->count());
        $n = $user->notifications()->first();
        $this->assertSame('access', $n->data['kind']);
        $this->assertStringContainsString('тогтмол хяналтын хугацаа', $n->data['title']);
        $this->assertSame(route('access-requests.audit'), $n->data['url']);
    }

    public function test_bell_shows_unread_count_and_opening_marks_read(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user);
        $n = $user->notifications()->first();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('id="ntfCount"', false)
            ->assertSee($n->data['title']);

        $this->getJson('/notifications/feed')->assertOk()->assertJson(['count' => 1, 'latest' => $n->id]);

        $this->get("/notifications/{$n->id}")->assertRedirect($n->data['url']);
        $this->assertNotNull($n->fresh()->read_at);
        $this->getJson('/notifications/feed')->assertJson(['count' => 0]);
    }

    public function test_read_all_and_users_cannot_open_others_notifications(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user);
        $this->notifyUser($user);
        $other = User::factory()->create();

        $this->actingAs($other)->get('/notifications/'.$user->notifications()->first()->id)->assertNotFound();

        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Бүгдийг уншсан болгох');
        $this->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }
}
