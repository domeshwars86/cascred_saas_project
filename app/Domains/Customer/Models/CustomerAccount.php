<?php

namespace App\Domains\Customer\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Customer\Notifications\CustomerAccountResetPassword;
use Database\Factories\CustomerAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A borrower's own login - deliberately a separate model from Customer
 * (the business record staff manage), the same split this codebase
 * already uses for staff: User holds login credentials, Employee holds
 * staff business data, joined by user_id. Customer stays exactly as
 * minimal as its own docblock describes; this is the "does this
 * customer have portal access, and what's their login" concern, kept
 * apart because it has its own lifecycle (a Customer can exist for
 * months before ever being given one) and its own validation (email
 * uniqueness, password rules) that shouldn't leak onto the business
 * record.
 *
 * Deliberately does NOT use BelongsToCompany - the same reasoning
 * App\Models\User itself is exempt for (see that trait's docblock):
 * the 'customer' auth guard (config/auth.php) looks this model up by id
 * on every authenticated portal request with no CurrentCompany ever set
 * for that guard - BelongsToCompany's fail-closed CompanyScope would
 * make every customer's own session return zero rows and break login
 * entirely. company_id is still stored (denormalized from customer_id)
 * so staff-side code can scope lookups explicitly with a plain
 * where('company_id', ...), the same way User's own company scoping is
 * always explicit, never via a trait.
 */
#[Fillable(['company_id', 'customer_id', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class CustomerAccount extends Authenticatable
{
    /** @use HasFactory<CustomerAccountFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Overrides the default Illuminate\Auth\Notifications\ResetPassword,
     * which always links to route('password.reset', ...) - the staff
     * route. See CustomerAccountResetPassword's docblock.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerAccountResetPassword($token));
    }
}
