<?php

namespace App\Enums;

/**
 * Set to Pending at schedule generation. Transitions to Paid/Overdue/
 * PartiallyPaid belong to the Payment domain (recording an actual payment
 * against an installment), not here.
 */
enum InstallmentStatus: string
{
    case Pending = 'pending';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
}
