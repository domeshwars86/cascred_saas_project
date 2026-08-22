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

    case BackupRestore = 'backup.restore';
}
