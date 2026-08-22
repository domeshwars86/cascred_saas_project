<?php

namespace App\Domains\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A user's own notifications only - inherently self-scoped, not a
 * company-resource permission the way Loan/Customer/etc. are (there's no
 * "whose notifications can you see" question the way there is "whose
 * loans"). Every lookup goes through $request->user()->notifications()
 * rather than Laravel's implicit route-model-binding on the built-in
 * DatabaseNotification model, which would resolve by id alone with no
 * ownership check - the same IDOR risk BelongsToCompany's fail-closed
 * scope exists to prevent for company-scoped models, just for a
 * per-user resource instead of a per-company one.
 *
 * Loan/EMI/Payment notifications (App\Domains\{Loan,Payment}\Notifications)
 * are dispatched from their owning domains; this controller is just the
 * shared inbox surfacing whatever any domain has sent, matching
 * docs/architecture.md #4's reasoning for why notifications aren't a
 * single owning domain.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->where('id', $notification)->firstOrFail()->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
