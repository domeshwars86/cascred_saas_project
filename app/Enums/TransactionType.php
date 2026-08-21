<?php

namespace App\Enums;

/**
 * Grows as more money-movement kinds are recorded (Fee, Penalty, Refund,
 * WriteOff) - only Disbursement and Repayment exist as real events today
 * (DisburseLoanAction, RecordPaymentAction).
 */
enum TransactionType: string
{
    case Disbursement = 'disbursement';
    case Repayment = 'repayment';
}
