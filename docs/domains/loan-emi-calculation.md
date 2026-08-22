# Loan & EMI Calculation Design

Status: **§1, §5, and §7 confirmed.** The remaining sections (§4, §6, §8,
§9) are still standard-practice defaults, not yet explicitly confirmed -
they matter less (single conventional answer, lower ambiguity) but should
still be sanity-checked before the EMI/Payment domains that depend on
them are built.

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

## 8. Overdue Rules

- Assumed default: an EMI becomes "overdue" the day after its due date if
  not fully paid (§6 above — partial doesn't count as paid).
- Grace period (e.g. a 2-3 day buffer before formally marking overdue):
  not yet decided. Common in practice, but adds a config field
  (`grace_period_days`) worth deciding explicitly rather than assuming.

## 9. Penalty Rules

- Not yet designed. Common approaches: a flat fee per missed EMI, a
  percentage of the overdue EMI amount, or per-day penalty interest on
  the overdue amount. This needs an explicit decision - it's is own
  small design document when the Payment/Transaction domains are built,
  not assumed here.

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

**§1, §5, and §7 confirmed** — reducing balance, penalty → interest →
principal, and prepayment choice presented at the point of payment. The
Loan domain's schema (customer_id/branch_id/company_id, principal,
interest_rate, tenure_months, interest_method, status) can now be built
without guessing; actual EMI schedule generation (the formula in §2
applied to real numbers) is the separate EMI domain per CLAUDE.md §10,
built after Loan's own status/workflow foundation exists.
