<?php

namespace App\Enums;

/**
 * The permission vocabulary is global/shared across every company (the
 * string "loan.approve" means the same thing everywhere). What differs per
 * company is which Roles bundle which permissions, and who holds them -
 * that's what spatie/laravel-permission's teams feature scopes by
 * company_id, not the permissions themselves.
 *
 * Starting list from CLAUDE.md #15; grows as each domain is built - not
 * every permission below has an enforcing Policy yet.
 */
enum Permission: string
{
    case BranchCreate = 'branch.create';
    case BranchUpdate = 'branch.update';

    case EmployeeCreate = 'employee.create';
    case EmployeeUpdate = 'employee.update';

    case CustomerCreate = 'customer.create';
    case CustomerUpdate = 'customer.update';
    case CustomerDelete = 'customer.delete';
    // Granting a borrower login capability is a more consequential action
    // than editing their name/phone - kept as its own permission rather
    // than folded into customer.update, the same reasoning document.*'s
    // upload/view/delete are split three ways instead of one.
    case CustomerPortalManage = 'customer.portal.manage';

    case LoanCreate = 'loan.create';
    case LoanApprove = 'loan.approve';
    case LoanReject = 'loan.reject';
    case LoanDisburse = 'loan.disburse';

    case PaymentCreate = 'payment.create';

    case DocumentUpload = 'document.upload';
    case DocumentView = 'document.view';
    case DocumentDelete = 'document.delete';

    case ReportView = 'report.view';
    case ReportExport = 'report.export';

    case SettingsUpdate = 'settings.update';

    // Deliberately NOT wired into any web route, Policy, or company-scoped
    // Role: a database backup/restore covers every company at once in
    // CasCred's shared single-database architecture (see BackupLog's
    // docblock in App\Domains\Backup), so no single company's Admin
    // holding this permission would be safe to enforce it against - that
    // would let one tenant overwrite every other tenant's data. Restoring
    // is a console-only operation (`backup:restore`), gated by server/
    // deploy access instead of an in-app permission. This case stays
    // defined (matching CLAUDE.md #15's example list) as a reserved name,
    // not a currently-enforced check.
    case BackupRestore = 'backup.restore';
}
