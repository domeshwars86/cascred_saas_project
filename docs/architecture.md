# CasCred — System Architecture

This is the consolidated architecture reference CLAUDE.md #51-52 calls
for: how tenant isolation actually works, how authorization is enforced,
what each domain owns, and where the security-sensitive decisions live.
Domain-specific financial design (EMI formula, payment allocation,
overdue/penalty rules) has its own document —
[`docs/domains/loan-emi-calculation.md`](domains/loan-emi-calculation.md)
— and isn't repeated here.

## 1. Stack

Laravel 13.23, PHP 8.4.11, MySQL 8.0, Redis (via `predis`, no `phpredis`
extension available locally), Blade + Bootstrap 5, spatie/laravel-permission
for RBAC, laravel/sanctum for API bearer tokens (§8). A modular monolith
(CLAUDE.md #8) — not microservices. Future AI work is a separate FastAPI
service, out of scope until the core LMS is stable (CLAUDE.md #50).

## 2. Multi-Tenancy

### 2.1 The hierarchy

```
Tenant
  └── Company              (a single lending business)
        ├── Branch
        ├── Employee        (User + Branch, branch_id nullable for HQ staff)
        ├── Customer        (branch_id required - always onboarded locally)
        ├── Loan
        │     ├── EmiInstallment
        │     ├── Payment
        │     └── Transaction (append-only ledger)
        ├── Document        (KYC files)
        ├── KycDetail
        └── CompanySetting  (one row, loan defaults/bounds/overdue policy)
```

`Tenant` exists for a future subscription/billing layer (CLAUDE.md #49)
but isn't load-bearing yet — every isolation mechanism described below
scopes to **Company**, not Tenant.

### 2.2 CasCred is one shared database, not one database per tenant

This is the single most consequential architectural fact in the system,
and it drives several other decisions documented below (notably Backup,
§5). Every company's rows live in the same MySQL tables. Isolation is
enforced by a `company_id` column plus application-level scoping — there
is no database-level wall between tenants.

### 2.3 How isolation is actually enforced

Three pieces work together, all in `app/Domains/Shared`:

- **`CurrentCompany`** (`Services/CurrentCompany.php`) — a request-scoped
  singleton holding "which company is this request acting as." Nothing
  reads `company_id` from user input to decide this.
- **`BelongsToCompany`** (`Models/Concerns/BelongsToCompany.php`) — an
  **opt-in** trait (`use BelongsToCompany;` on a model), deliberately not
  a blanket global scope on every model (CLAUDE.md #16 warns against the
  "hidden behavior" a database-wide scope creates). A model that uses it:
  - Auto-scopes every query to `CurrentCompany` via `CompanyScope`.
  - Auto-fills `company_id` on create if not already set.
  - **Fails closed**: if `CurrentCompany` was never set, the scope
    matches zero rows rather than leaking everything.
  - Has an explicit, greppable escape hatch —
    `SomeModel::withoutCompanyScope()->get()` — for the rare legitimate
    cross-company case (e.g. `MarkOverdueInstallmentsAction` sweeping
    every company's overdue installments in one scheduled pass, or
    `SyncPermissionsCommand` updating every company's Admin role).
- **`EnsureCompanyContext`** middleware (`Http/Middleware/`) — resolves
  the authenticated user's company into `CurrentCompany`, and also sets
  spatie/laravel-permission's team id (§3) to the same company, so
  authorization and data scoping are always in lock-step. Applied only to
  routes that touch company-scoped data (aliased as `company.context` in
  `bootstrap/app.php`) — not globally, since login/register/logout and
  profile management need to work with no company context at all. A user
  with no `company_id` yet is redirected to a pending-assignment page
  rather than let through.

### 2.4 A real bug this architecture already caught

`EnsureCompanyContext` has to run **before** Laravel's `SubstituteBindings`
middleware (the one that resolves `{loan}` in a route into an actual
`Loan` model). A custom middleware alias isn't part of Laravel's default
priority list, so without an explicit fix, route-model-binding for a
`BelongsToCompany`-scoped model ran before `CurrentCompany` was set — the
fail-closed scope then matched nothing, and a loan 404'd on its own show
page immediately after being created. Fixed via
`Middleware::prependToPriorityList()` in `bootstrap/app.php`; see that
file's inline comment for the full story. It was found by a manual `curl`
walkthrough against a real running server, not by the automated suite —
every existing test happened to pre-set `CurrentCompany` in fixture setup
for unrelated reasons, which incidentally masked the bug. The lesson
generalized from this: **HTTP-level manual verification catches classes
of bugs that fixture-heavy feature tests can structurally miss**, because
test setup often does by hand what a middleware is supposed to do for
real.

One structural consequence worth naming explicitly: because tenant
scoping happens at route-model-binding time, a request for another
company's `Loan`/`Customer`/`Branch`/`Document`/etc. resolves as a plain
**404**, not a 403. This is a deliberate security property, not an
oversight — it means an unauthorized user can't distinguish "this
resource doesn't exist" from "this resource exists but isn't yours,"
which leaks less than a 403 would.

## 3. Authorization (RBAC)

- **Permissions** (`app/Enums/Permission.php`) are a single global
  vocabulary — the string `loan.approve` means the same thing for every
  company. What differs per company is which **Roles** bundle which
  permissions, via spatie/laravel-permission's **teams** feature
  (`config/permission.php`: `teams => true`,
  `team_foreign_key => 'company_id'`). Two companies can each have a role
  named "Admin" without either affecting the other.
- **`SeedDefaultRolesForCompanyAction`** provisions each new company's
  starter roles: **Admin** gets every current permission
  (`Permission::all()`), **Branch Manager** gets a fixed, deliberately
  smaller subset (customer create/update, loan approve/reject/disburse,
  document upload/view, report view — not delete/export/settings/backup).
- **Policies** live beside each domain's model
  (`App\Domains\X\Policies\XPolicy`) and are auto-discovered by Laravel's
  default convention (swap `\Models\` for `\Policies\` in the same
  namespace). Every Policy that takes a model instance re-checks
  `$user->company_id === $model->company_id` as defense in depth, even
  though route-model-binding already scoped it (§2.4) — the same pattern
  repeated in every domain rather than trusted to a single layer.
- Resources with **no natural bound model** (Report, Settings) skip a
  Policy class entirely and call `$this->authorize(Permission::X->value)`
  directly, relying on spatie's `register_permission_check_method` Gate
  hook — the same mechanism every Policy's `$user->can(...)` call already
  uses underneath. This is a deliberate CLAUDE.md #7 call: a Policy class
  whose only check is a bare permission string, with no per-instance
  nuance, doesn't earn its abstraction.
- **Permission growth doesn't retroactively reach existing companies.**
  Spatie roles are a fixed snapshot captured by `syncPermissions()` at
  whatever moment it was called (company creation time) — not a live
  relationship that updates itself as `App\Enums\Permission` grows. Run
  `php artisan permissions:sync` after adding a new `Permission` case (or
  on a schedule) to bring every company's Admin role back up to date;
  non-Admin roles are left alone, since their permission sets are a
  deliberate business choice, not "give them everything new."
- **Flagged, not fixed: `CreateEmployeeAction`'s `$user->assignRole($role)`
  shares `CompanyAdminRecipients`' old assumption.** spatie/laravel-
  permission's `assignRole()` writes the pivot row's team column from
  `getPermissionsTeamId()` — the *ambient* global team id — not from the
  `Role` model's own `company_id`, even when you pass it an
  already-resolved, already-company-scoped `Role` instance (there's no
  parameter to override this per call). Today this is safe *by
  construction*, not by design: `CreateEmployeeAction` is only ever
  invoked from `EmployeeController`, inside a request `company.context`
  has already run for, where the ambient team id and the employee's own
  `company_id` are always the same value. It would stop being safe the
  same way `CompanyAdminRecipients` did — a console command or queued job
  provisioning employees across companies in one process, for instance.
  Not rewritten now: unlike `CompanyAdminRecipients`, there's no
  reproducing test proving it's currently broken, and Spatie gives no
  clean way to override the pivot's team value short of bypassing
  `assignRole()` entirely and writing the `model_has_roles` row directly
  — a bigger, more invasive change than the risk currently justifies
  (CLAUDE.md #7). Worth revisiting the moment a non-HTTP invocation path
  for this Action is ever added.

## 4. Domain Map

| Domain | Owns | Notable security/design property |
|---|---|---|
| **Company** | Company, Branch, Tenant, `SeedDefaultRolesForCompanyAction` | Root of tenant isolation (§2) |
| **Employee** | Employee (User + Branch link) | `branch_id` nullable — HQ staff |
| **Customer** | Customer, CustomerAccount | `branch_id` required — always onboarded locally. CustomerAccount (§9) is a fully separate login identity, staff-provisioned only |
| **KYC** | KycDetail (PAN/Aadhaar numbers) | `encrypted` cast + `#[Hidden]` — never appears in `toArray()`/`toJson()`, masked display methods for UI/logs (CLAUDE.md #36) |
| **Document** | Document (uploaded KYC files) | Private disk (`storage/app/private`, never `public/`), server-generated UUID filenames, downloads only via an authorizing controller action — never a raw path/URL |
| **Loan / EMI / Payment / Transaction** | Loan lifecycle, EMI schedule, payment allocation, append-only ledger | See `docs/domains/loan-emi-calculation.md` for the full financial design |
| **Report** | Filtered loan listing + CSV export | Two permissions (`report.view` / `report.export`) so viewing and bulk-extracting are separately controllable |
| **Settings** | CompanySetting (loan defaults/bounds, grace period, penalty rate) | Admin-only (`settings.update`) — financial policy, not day-to-day branch operation |
| **Backup** | BackupLog, full-database mysqldump/restore | Platform-level, console-only — see §5 for why |
| **Audit** | AuditLog | Append-only: `save()` throws on modifying an existing row, `delete()` throws unconditionally |
| **Dashboard** | Read-only KPI aggregates | No Action/Service layer — CLAUDE.md #9's "don't force layers onto simple reads" |
| **Notification** | `NotificationController` — the inbox UI (navbar bell + `/notifications`) | Ownership always checked through `$request->user()->notifications()`, never a bare id lookup on Laravel's built-in `DatabaseNotification` model — the same IDOR-prevention shape `BelongsToCompany` gives company-scoped models, applied to a per-user resource instead |
| **Shared** | `CurrentCompany`, `BelongsToCompany`, `CompanyScope`, `EnsureCompanyContext` | The tenant-isolation mechanism itself (§2) |

Loan approval/rejection/disbursement, payment receipt, and EMI overdue
detection all drive the actual notifications (database channel only,
`App\Domains\{Loan,Payment,EMI}\Notifications`) — owned by the domain
whose event triggers each one, not a single top-level domain folder.
`MarkOverdueInstallmentsAction` dispatches `EMIOverdue` once per
installment that newly transitions into `Overdue` status on a given run
(not re-fired for one that was already `Overdue` and stays that way) -
the last of CLAUDE.md #31's named example events that was still missing.
The **Notification** domain above is only the shared inbox that
surfaces whatever any domain has sent.

## 5. Security-Sensitive Design Decisions Worth Knowing About

These were each explicit "don't guess, ask" moments (CLAUDE.md #62) that
shaped the domains above, and are easy to accidentally undo without this
context:

- **Backup/restore is console-only, never a web feature.** Because
  CasCred is a single shared database (§2.2), a full-database restore
  necessarily overwrites *every* company's data at once. Giving any
  company's Admin a "restore" permission in this architecture would let
  one tenant wipe every other tenant's data — so `Permission::BackupRestore`
  exists (matching CLAUDE.md #15's example list) but is deliberately never
  wired into a Policy, Role, or route. `backup:run` / `backup:restore`
  are Artisan commands only, gated by server/deploy access instead of an
  in-app permission. Restore requires `--force` or an interactive
  confirmation — there is no undo.
- **Penalty is opt-in per company, with no universal default.**
  `CompanySetting.penalty_rate_percentage` is nullable; a company that
  never configures it charges no penalty at all, rather than silently
  defaulting to some assumed percentage. There's no safe universal late
  fee to assume on a lender's behalf. (`grace_period_days` is the
  opposite case — it has a real default, 3 days, because "some small
  grace period" is safe to assume even if unconfigured.)
- **Document deletion is soft, and the file is deliberately kept on
  disk** even after a "delete" — mirrors `DeleteCustomerAction`'s
  reasoning: reversible, and financial/compliance records may need the
  underlying file restorable even after a UI "delete."
- **Structured logging (CLAUDE.md #34): all four named channels are now
  wired up.** Every login attempt (staff and portal, success/failure/
  rate-limit lockout) logs to `security` — **email and IP only, never
  the password** (`config/logging.php`). `RecordPaymentAction` logs to
  `payment` (including the idempotency-replay path, distinctly from a
  genuinely new payment); `Approve`/`Reject`/`DisburseLoanAction` log to
  `loan`. `api` is the one logged from a middleware
  (`LogApiRequests`, appended to the whole `api` group in
  `bootstrap/app.php`) rather than per-controller-action, and
  specifically from that middleware's `terminate()` hook, not the end of
  `handle()` - a request that throws (a 401 from `auth:sanctum`, a 429
  from `throttle:api`, a 422 from a FormRequest) never returns a
  Response back through `handle()`'s `$next($request)` at all, so a
  status logged there would silently miss every failed request.
  `terminate()` runs after Laravel's exception handling has already
  produced the real final Response, catching all of them. This was a
  genuine bug in the first version, caught by a test that failed against
  it before being fixed, not assumed correct. Scoped incrementally
  rather than wiring every existing Action to its channel in one large,
  low-signal diff (CLAUDE.md #7) — `security` first for its clear
  immediate value, `payment`/`loan` and finally `api` following as the
  same pattern applied one increment at a time. `audit` is deliberately
  not a channel at all — see that config comment for why a text-log
  duplicate of the existing `App\Domains\Audit\Models\AuditLog`
  database trail would be redundant, not a real gap.

## 6. Testing Strategy

Prioritized per CLAUDE.md #40: financial calculations, authorization,
tenant isolation, payment processing, loan state transitions, security-
sensitive operations — in that order, not coverage-percentage-driven.

- **Tenant isolation** is asserted explicitly in nearly every workflow
  test (a "company B cannot see/act on company A's X" case), not just
  assumed from `BelongsToCompany` existing.
- **Financial calculations** (`EmiCalculatorTest`, payment allocation
  tests) use `bccomp`/exact string assertions — never float comparison —
  and cover zero, minimum, large, and boundary-rounding cases per
  CLAUDE.md #19.
- **Backup/restore has a real integration test**, not a mock: it runs an
  actual `mysqldump` → deletes the data → actual `mysql` restore →
  asserts the data is back, against a disposable database created and
  dropped within the test (`cascred_backup_test`), never the real dev
  database. This directly answers CLAUDE.md #53's own bar: "a backup that
  cannot be restored is not considered a reliable backup." It self-skips
  when `mysqldump`/`mysql` aren't available, so it degrades gracefully in
  environments without a local MySQL install.
- **Regression tests are written to actually fail** when the bug comes
  back, not just to exist. The loan-show N+1 fix, for example, went
  through three rejected test designs (page-renders, query-count
  comparison across payment counts, `assertViewHas` relation-loaded
  check) before landing on one — pinning the exact query count — that was
  verified by deliberately reintroducing the bug and confirming the test
  failed. See `PaymentWorkflowTest::test_the_loan_show_page_does_not_issue_a_redundant_payments_query`
  for the reasoning in place.

## 7. Deliberately Not Built Yet

Named explicitly so they read as scoped-out, not forgotten:

- **SaaS billing/subscription/tenant self-onboarding** (CLAUDE.md #49) —
  the core LMS comes first.
- **Prepayment/foreclosure penalty** — a different concept from the
  late-payment penalty in §9 of the EMI doc; still undesigned.
- **AI features** (credit scoring, OCR, risk engine) — a separate FastAPI
  service per CLAUDE.md #50, not started.
- **Per-company data export/backup** — only a platform-wide backup exists
  (§5); a company-scoped self-service export was considered and
  explicitly deferred when Backup was scoped.
- **Other notification channels** (Email, SMS, WhatsApp, Push) — database
  channel only for now; each notification class needs a real provider
  integration this environment doesn't have credentials for before
  adding e.g. `toMail()`.
- **The rest of the API surface** — Loans, Customers, and Payments
  (§8) cover CLAUDE.md #37's own three example resources; anything
  beyond those (Branches, Employees, Reports, ...) follows the same
  pattern when there's a real need.
- **Online payment and prepayment requests, on the portal side** — a
  customer can view their own loan/EMI schedule/payment history and
  upload their own KYC documents (§9), but can't pay online or request
  a prepayment yet. Online payment specifically is blocked on a real
  payment gateway integration this environment has no credentials for
  (the same category of gap as Email/SMS notification channels above);
  prepayment requests would need their own authorization/validation
  design, not assumed to be "the same as staff recording a payment,
  just self-serve."
## 8. REST API

`routes/api.php`, versioned under `/api/v1`, per CLAUDE.md #37-38.

- **Auth**: laravel/sanctum bearer tokens, not the web's session cookie —
  a different credential for a different kind of client.
  `POST /api/v1/auth/tokens` (email/password/device_name) issues one;
  every other API route requires `Authorization: Bearer <token>` via the
  `auth:sanctum` guard, then the same `company.context` middleware every
  web route uses (§2.3) — tenant scoping is identical between the two,
  not a parallel implementation. A user with no `company_id` gets a JSON
  403 from that middleware on an API request, not the web's HTML
  redirect — see `EnsureCompanyContext`'s docblock.
- **Rate limiting**: `throttle:api` (60/min, keyed by user id or IP),
  enabled via `$middleware->throttleApi()` in `bootstrap/app.php` and
  defined in `AppServiceProvider::boot()` — Laravel's post-11 skeleton
  doesn't auto-register what the `api` limiter name means the way the
  classic `RouteServiceProvider` used to, so both halves are required or
  every API request 500s. The token-issuance endpoint has its own
  tighter limit (5/min) as brute-force protection, mirroring the web
  login's existing `RateLimiter` usage.
- **Responses**: `Illuminate\Http\Resources\Json\JsonResource` classes
  only, never a raw Eloquent model — no internal foreign keys
  (`company_id`/`branch_id`/etc.) in a response, nested objects instead,
  money cast to string rather than a raw decimal cast that risks
  surfacing as JSON float. `bootstrap/app.php`'s
  `shouldRenderJsonWhen(fn ($request) => $request->is('api/*'))` means
  uncaught exceptions on API routes already render as JSON, not an HTML
  error page — no per-controller error handling needed for that part.
- **Route naming**: API routes are explicitly prefixed `api.*`
  (`api.loans.index`, not `loans.index`) — `Route::apiResource()`'s
  default names collide with the web routes of the same resource name,
  and whichever was registered last silently wins every `route(...)`
  call elsewhere in the app. Caught by actually registering the routes
  and checking `php artisan route:list --name=loans.index`, not assumed
  safe.
- **Token lifetime**: Sanctum's default (`config/sanctum.php`
  `expiration => null`) — tokens don't expire on their own; revocation
  is via `$user->tokens()->delete()`. A deliberate default, not
  evaluated against CasCred's specific needs yet — worth revisiting if
  a real API consumer's security requirements call for it.
- **Payments is the one write resource so far**
  (`POST /api/v1/loans/{loan}/payments`) — it doesn't get its own,
  looser rules just for being an API endpoint: the exact same
  `PaymentPolicy` check and the exact same `RecordAuditLogAction` call
  the web `PaymentController` makes, so a payment recorded via the API
  is exactly as real and exactly as audited (CLAUDE.md #35) as one
  recorded through the browser. The one genuinely API-specific addition
  is an optional `idempotency_key` — `RecordPaymentAction` already
  supported one (CLAUDE.md #22), the web form just never had a reason to
  use it, since a human clicking a button once doesn't have the
  automatic-retry problem an API client or webhook redelivery does. A
  replayed key returns `200` with the original payment rather than a
  second `201` — checked via `wasRecentlyCreated`, not assumed.
- **A real, non-test bug found and fixed while building this**:
  `CompanyAdminRecipients::forCompany($companyId)` (feeds every loan/
  payment notification listener) used to rely on spatie/laravel-
  permission's team-scoped `role()` helper, which — with teams enabled —
  filters by whatever `PermissionRegistrar::setPermissionsTeamId()` was
  last called with *globally*, not by the `$companyId` argument actually
  passed in. That's only guaranteed to match inside an HTTP request that
  already ran `EnsureCompanyContext` (§2.3); calling it from an Action
  invoked directly — which is exactly what a Loan disbursement's
  notification listener does — could throw `RoleDoesNotExist` for a
  company that has a perfectly good Admin role, just not one visible
  under whatever team id happened to be ambient at that moment. Every
  test in this codebase happened to call an admin-role-assignment helper
  first, which incidentally always left the team id correct — the same
  "test setup did by hand what a middleware/explicit lookup should have
  done" pattern §2.4 already called out once. Fixed by querying
  `model_has_roles` directly with an explicit `role_id` (itself already
  scoped to `$companyId` via the Role lookup), removing the dependency on
  ambient global state entirely — see `CompanyAdminRecipientsTest`,
  which deliberately sets the ambient team id to a *different* company
  (and separately, to nothing at all) in every case, verified to fail
  against the old implementation before being kept.

## 9. Customer Portal

The web/API surfaces documented above (Domain Map, §8) are all *staff*-
facing - Admin, Branch Manager, Employee. `Customer` itself was never a
login-able identity until this. Two halves, both built: staff granting a
borrower their own login, and the borrower-facing login/dashboard/loan
detail pages that login actually leads to (`routes/portal.php`, prefixed
`/portal`).

- **A fully separate identity, not a column on `Customer`.**
  `CustomerAccount` (email/password/email_verified_at) is linked 1:1 to
  `Customer` via `customer_id`, the same split this codebase already
  uses for staff: `User` holds login credentials, `Employee` holds
  staff business data. `Customer` stays exactly as minimal as its own
  docblock describes - a borrower can go months without ever being
  given portal access, and most of a `Customer` record's fields
  (KYC status, branch attribution) have nothing to do with whether they
  can log in.
- **A second, independent auth guard** (`customer`, `config/auth.php`),
  with its own Eloquent provider (`customer_accounts`) and its own
  password-reset broker and token table
  (`customer_account_password_reset_tokens`, not the staff
  `password_reset_tokens` - see that migration's docblock for why
  sharing one email-keyed table between two unrelated broker/model
  pairs would risk an ambiguous reset). A customer session and a staff
  session are never the same authentication context.
- **`CustomerAccount` deliberately does NOT use `BelongsToCompany`** -
  the same exemption `App\Models\User` itself has (see that trait's
  docblock): the `customer` guard will look this model up by id on
  every authenticated portal request with no `CurrentCompany` ever set
  for that guard, and `BelongsToCompany`'s fail-closed `CompanyScope`
  would make every customer's own session return zero rows and break
  login entirely. `company_id` is still stored (denormalized from
  `customer_id`) so staff-side code can scope lookups explicitly with a
  plain `where(...)`, never via a trait.
- **Staff-provisioned only, never self-registration.** A random visitor
  must never be able to claim "I am borrower #452" by signing up.
  `EnableCustomerPortalAccessAction` mirrors `CreateEmployeeAction`'s
  exact shape: a random password nobody (not even the provisioning
  staff member) knows, then an immediate password-reset link so the
  customer sets their own on first login.
- **`customer.portal.manage` is its own permission**, not folded into
  `customer.update` - granting a login credential is more consequential
  than editing a name/phone, the same reasoning `document.*` splits
  upload/view/delete three ways instead of one. Admin and Branch
  Manager both have it (mirroring their existing customer.create/
  update access), not Employee-level roles without it.
- **Authorization on the customer-facing side is ownership only, never
  RBAC.** A `CustomerAccount` has no roles or permissions - `company_id`
  scoping (via `EnsurePortalCompanyContext`, the `customer` guard's
  equivalent of `EnsureCompanyContext`) keeps a customer within their own
  company, but that alone isn't enough, since two customers can share a
  company: `PortalDashboardController::show()` explicitly checks
  `$loan->customer_id` against the authenticated account's own
  `customer_id`, the same way a foreign company's data 404s for staff. A
  loan belonging to a different customer in the *same* company 404s too.
- **Two Laravel framework defaults had to be overridden to keep the two
  guards from bleeding into each other**, both found by actually running
  the flow rather than assumed to work:
  - `ApplicationBuilder::withMiddleware()` always calls
    `->redirectGuestsTo(route('login'))` itself, for *every* `auth` guard
    check regardless of which guard parameter is used - `auth:customer`
    included. Left alone, an unauthenticated portal request would bounce
    to the staff login page. Overridden in `bootstrap/app.php` to branch
    on the request path instead (`/portal/*` → `portal.login`), since the
    callback only receives the request, not which guard failed.
  - Laravel's built-in `guest` middleware (`RedirectIfAuthenticated`)
    always redirects an already-authenticated user to `route('dashboard')`
    - the staff dashboard - regardless of guard. An already-logged-in
    customer visiting `/portal/login` would land on a staff page they
    can't access at all. `portal.guest`
    (`RedirectIfPortalAuthenticated`) replaces it for portal routes,
    redirecting to `portal.dashboard` instead.
- **`<x-portal-layout>` resolves to `App\View\Components\PortalLayout`**,
  not a bare `resources/views/components/portal-layout.blade.php` file -
  the same convention `AppLayout`/`GuestLayout` already use
  (`app/View/Components/`), which is easy to miss since neither of those
  two has an equivalent file in `resources/views/components/` either.
- **The customer-facing password-reset notification is its own class**
  (`CustomerAccountResetPassword`), not Laravel's default
  `Illuminate\Auth\Notifications\ResetPassword` - the default always
  links to `route('password.reset')`, the staff route, with no way to
  point it at the portal's `portal.password.reset` instead.
  `CustomerAccount::sendPasswordResetNotification()` overrides which
  notification gets sent.
- **A customer can also upload their own KYC documents**
  (`/portal/documents`), reusing the same `UploadDocumentAction` and
  private-disk storage staff uploads already use (CLAUDE.md #36) - not a
  parallel implementation. `uploaded_by_user_id` is left `null`, since
  there's no staff `User` in this flow at all. Authorization is the same
  ownership-only model as loans: `PortalStoreDocumentRequest` doesn't
  reuse the staff `StoreDocumentRequest`, because that one's
  `authorize()` resolves `DocumentPolicy::create(User $user)` and would
  `TypeError` against a `CustomerAccount`, which isn't an
  `App\Models\User`. Customers can view/download their own documents but
  not delete them - deleting evidence they've submitted is a compliance
  concern staff-only `document.delete` already exists to gate.
