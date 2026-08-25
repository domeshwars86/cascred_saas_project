<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Loan\Models\Loan;
use App\Domains\Loan\Notifications\LoanApprovedNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The inbox UI (App\Domains\Notification\Http\Controllers\NotificationController)
 * over notifications that App\Domains\{Loan,Payment}\Notifications actually
 * dispatch (covered by NotificationTest). No permission gates this - a
 * user's own notifications are inherently self-scoped, so the only thing
 * worth testing beyond "it renders" is that ownership is actually
 * enforced rather than trusted from a raw id (IDOR).
 */
class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_sees_only_their_own_notifications(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $otherUser = User::factory()->create(['company_id' => $company->id]);
        $loan = Loan::factory()->for($company)->create();

        $user->notify(new LoanApprovedNotification($loan));
        $otherUser->notify(new LoanApprovedNotification($loan));

        $response = $this->actingAs($user)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 1);
    }

    public function test_a_user_can_mark_their_own_notification_as_read(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $loan = Loan::factory()->for($company)->create();
        $user->notify(new LoanApprovedNotification($loan));
        $notification = $user->notifications()->first();

        $response = $this->actingAs($user)->post(route('notifications.read', $notification->id));

        $response->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_user_cannot_mark_another_users_notification_as_read(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $otherUser = User::factory()->create(['company_id' => $company->id]);
        $loan = Loan::factory()->for($company)->create();
        $otherUser->notify(new LoanApprovedNotification($loan));
        $notification = $otherUser->notifications()->first();

        $response = $this->actingAs($user)->post(route('notifications.read', $notification->id));

        $response->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_only_touches_the_current_users_notifications(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $otherUser = User::factory()->create(['company_id' => $company->id]);
        $loan = Loan::factory()->for($company)->create();
        $user->notify(new LoanApprovedNotification($loan));
        $user->notify(new LoanApprovedNotification($loan));
        $otherUser->notify(new LoanApprovedNotification($loan));

        $this->actingAs($user)->post(route('notifications.read-all'));

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $otherUser->fresh()->unreadNotifications()->count());
    }

    public function test_the_navbar_shows_the_unread_notification_count(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $loan = Loan::factory()->for($company)->create();
        $user->notify(new LoanApprovedNotification($loan));

        $response = $this->actingAs($user)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertSee('1');
    }
}
