<?php

namespace App\Constants;

class PaymentConstants
{
    const PAYMENT_WINDOW_HOURS = 24;
    const IDEMPOTENCY_WINDOW_SECONDS = 10;
    const INVOICE_PREFIX = 'INV';
    const PUBLIC_CODE_PREFIX = 'PUB';
    const INVOICE_SEQUENCE_PAD = 4;
    const PUBLIC_CODE_SEQUENCE_PAD = 4;
}