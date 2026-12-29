<?php

namespace App\Payments;

/**
 * Names the credits order events that administrators are e-mailed about.
 */
enum CreditPaymentAdminEvent: string
{
    case Paid = 'paid';
    case AwaitingTransfer = 'awaiting_transfer';
    case Refunded = 'refunded';
}
