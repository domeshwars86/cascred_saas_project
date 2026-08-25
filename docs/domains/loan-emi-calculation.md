# Loan & EMI Calculation Design

Status: **§1, §5, §7, §8, and §9 confirmed.** §4 and §6 are still
standard-practice defaults, not yet explicitly confirmed - they matter
less (single conventional answer, lower ambiguity) but should still be
sanity-checked if the EMI/Payment domains' behavior around them is ever
questioned.

## 1. Interest Method: Reducing Balance (not Flat Rate) — CONFIRMED

Two methods dominate Indian lending:

- **Reducing balance** (assumed default): interest is charged only on the
  *outstanding* principal, recalculated after every EMI. The borrower's
  effective interest cost drops as the loan is repaid. This is what
  regulated NBFCs and banks use almost universally today; flat-rate
  lending (interest charged on the full original principal for the entire
  tenure, producing a much higher effective rate for the same quoted rate)
  is now largely restricted to informal/unregulated lenders and is
  increasingly scrutinized by regulators.
- Given CLAUDE.md §1 explicitly targets NBFCs, gold loan companies, and
  credit societies (regulated or semi-regulated entities), **reducing
  balance is the assumed default.** Individual money lenders in the same
  list might traditionally use flat rate — if that's a real requirement,
  the loan product needs an explicit `interest_method` field supporting
  both, not a hardcoded assumption either way.

## 2. EMI Formula

Standard reducing-balance EMI formula:

```
EMI = P × r × (1 + r)^n / ((1 + r)^n − 1)
```

Where:
- `P` = principal (loan amount disbursed)
- `r` = monthly interest rate (annual rate ÷ 12 ÷ 100)
- `n` = tenure in months

## 3. Interest Rest Period: Monthly (not daily)

Interest recalculates once per EMI cycle (monthly), not daily. Monthly
rest is standard for term loans; daily rest is more common for
overdraft/cash-credit products, which aren't in scope yet (not listed in
CLAUDE.md §10's domains).

## 4. Decimal Precision & Rounding

- All monetary columns: `DECIMAL(18,2)` per CLAUDE.md §17 — never float.
- EMI amount rounded to the nearest whole rupee (2 decimal places stored,
  but EMI schedules conventionally quote whole-rupee installments in
  Indian practice). The rounding difference accumulates into the **final
  installment**, not spread across all installments — this is the
  standard approach so the sum of all EMIs reconciles exactly to
  principal + total interest, with no silent drift.
- Interest-per-period calculated to full `DECIMAL(18,2)` precision before
  rounding the EMI itself; never round intermediate calculation steps.

## 5. Payment Allocation Order — CONFIRMED

When a payment is received, order is (highest priority first):

1. **Penalty/late fees** outstanding
2. **Interest** due for the current period
3. **Principal**

This protects the lender's yield and directly determines the outstanding
balance after every partial payment.

## 6. Partial Payment Rules

- A payment smaller than the full EMI is applied per the allocation order
  above (§5) — it may not even clear the interest component, in which
  case the shortfall carries forward and the loan is immediately overdue
  for the remainder.
- Assumed default: **no partial-EMI acceptance that silently marks the
  installment "paid."** An installment is either fully paid or the
  shortfall is tracked as an explicit outstanding amount against that
  period.

## 7. Advance Payment Rules — CONFIRMED (choice presented at prepayment time)

- A prepayment reduces **outstanding principal** immediately, and future
  interest recalculates on the reduced base — it shortens the effective
  cost, doesn't just sit as a credit balance.
- Whether it **shortens the tenure** (same EMI, fewer remaining
  installments) or **reduces the EMI amount** (same tenure, smaller
  installments) is presented as a choice to the borrower/lender at the
  moment of prepayment, not hardcoded either way. The Loan/Payment domain
  needs a UI/action decision point for this, not a fixed config value.
- Prepayment penalty (some NBFCs charge a fee for early closure): not yet
  designed. Deferred - not needed until this feature is actually built.

## 8. Overdue Rules — CONFIRMED

- An EMI installment becomes "overdue" once its due date is more than
  `grace_period_days` in the past and it isn't fully paid (§6 — partial
  doesn't count as paid). `grace_period_days` is a per-company setting
  (`CompanySetting.grace_period_days`), defaulting to **3 days** for a
  company that never configures it explicitly - not the plain "overdue
  the very next day" rule originally assumed, since a fixed short buffer
  for near-miss/processing-delay payments is standard practice and a
  real per-company policy choice, not a universal constant.
- Detection is a scheduled daily job (`loans:mark-overdue`, see
  `MarkOverdueInstallmentsAction`), not computed lazily on read - an
  installment's status needs to reach `Overdue` (and its penalty needs to
  be charged, §9) even if nobody happens to view that loan that day.

## 9. Penalty Rules — CONFIRMED

- **Percentage of the overdue EMI's outstanding amount** (not a flat fee,
  not per-day compounding interest) - the middle option of the three
  standard approaches, chosen because it scales fairly with the missed
  amount while avoiding per-day compounding's well-documented potential
  for runaway, predatory-feeling charges in microfinance lending.
- The rate is a per-company setting (`CompanySetting.penalty_rate_percentage`),
  **capped at 100%** by validation. Unlike `grace_period_days`, this has
  no safe universal default - a company that never configures it charges
  **no penalty at all** (`null`), rather than silently defaulting to some
  assumed percentage.
- Charged **once**, at the moment an installment first becomes overdue -
  not accruing further the longer it stays unpaid. `EmiInstallment.penalty_amount`
  stores that one-time charge; `paid_penalty` (already tracked) records
  how much of it has actually been collected. A later partial payment
  that flips the installment's status back to `PartiallyPaid` does not
  erase or reduce `penalty_amount` - only actually paying it down does.
- Prepayment penalty (§7's "not yet designed" early-closure fee) remains
  a separate, still-undesigned concept from this late-payment penalty -
  this section only covers a missed EMI, not early payoff.

## 10. What This Document Does NOT Cover Yet

- Loan approval workflow (application → approval → disbursement states)
- Loan products / multiple interest-rate tiers per company
- Collateral tracking (relevant for gold loan / vehicle finance company
  types from CLAUDE.md §1)
- Foreclosure / write-off handling
- Multi-currency (out of scope - single currency assumed)

These are separate design questions for when the Loan domain's actual
scope is defined, not blockers for confirming §1-§9 above.

---

**§1, §5, §7, §8, and §9 confirmed** — reducing balance, penalty →
interest → principal, prepayment choice presented at the point of
payment, a per-company grace period (default 3 days), and a one-time
per-company percentage penalty on the overdue amount. The Loan domain's
schema (customer_id/branch_id/company_id, principal, interest_rate,
tenure_months, interest_method, status) can now be built without
guessing; actual EMI schedule generation (the formula in §2 applied to
real numbers) is the separate EMI domain per CLAUDE.md §10, built after
Loan's own status/workflow foundation exists.
