# bKash Payment Integration

This document describes how to configure and use the integrated bKash Tokenized Checkout flow.

## 1. Environment Variables (.env)
Add the following entries (sandbox example):

```
BKASH_BASE_URL=https://tokenized.sandbox.bka.sh/v1.2.0-beta
BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
BKASH_CALLBACK_URL=${APP_URL}/payment/bkash/callback
BKASH_MODE=sandbox
```

Production values will differ (live base URL). Keep credentials secret.

## 2. Config Reference
`config/services.php` now contains:
```php
'bkash' => [
  'base_url' => env('BKASH_BASE_URL', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'),
  'app_key' => env('BKASH_APP_KEY'),
  'app_secret' => env('BKASH_APP_SECRET'),
  'username' => env('BKASH_USERNAME'),
  'password' => env('BKASH_PASSWORD'),
  'callback_url' => env('BKASH_CALLBACK_URL', env('APP_URL').'/payment/bkash/callback'),
  'mode' => env('BKASH_MODE', 'sandbox'),
],
```

## 3. Database
A `payments` table migration stores each attempt:
- `payment_id` (bKash paymentID)
- `transaction_id` (trxID after execute)
- `status` (initiated/created/executed/failed)
- `amount`, `currency`
- `merchant_invoice_number`
- `meta` (raw bKash JSON)

Run migrations:
```
php artisan migrate
```

## 4. Service & Flow
`App\Services\BkashPaymentService` encapsulates:
1. Token retrieval (cached ~50 min).
2. Create Payment (initiates session & returns paymentID + redirect URL).
3. Execute Payment (after user authorizes on bKash page).
4. Query Payment status.

## 5. Routes
```
POST /payment/bkash/create   -> initiate
POST /payment/bkash/execute  -> execute (requires payment_id)
POST /payment/bkash/status   -> query (requires payment_id)
POST /payment/bkash/callback -> callback endpoint (log only)
POST /payment/bkash/refund   -> refund (payment_id, amount, reason)
```

## 6. Example Front-end
A simple test page `resources/views/bkash-test.blade.php` posts to `/payment/bkash/create` and shows JSON.

## 7. Typical Integration Steps
1. Call `/payment/bkash/create` with amount.
2. Redirect user to `bkashURL` returned (or open in popup / new tab).
3. After user completes, use `/payment/bkash/execute` with `payment_id`.
4. Optionally poll `/payment/bkash/status` if asynchronous.

## 8. Handling Callback
If you register callback URL with bKash, they will POST to `/payment/bkash/callback`. Enhance `BkashController@callback` to:
- Validate signature (if applicable in future versions)
- Execute payment automatically if required
- Update order/payment domain entities

## 9. Error Handling
Service throws Exceptions if `statusCode` != `0000` or missing fields. Controller returns JSON `{ success: false, message: "..." }` with 400.

## 10. Moving to Live
- Replace sandbox credentials with live ones.
- Update `BKASH_BASE_URL` to production endpoint (consult latest docs; often similar path without `sandbox`).
- Set `BKASH_MODE=live` (used if you want conditional behaviors/logging).
- Ensure HTTPS (`APP_URL` uses https in production).

## 11. Security Notes
- Never expose app secret or password to front-end.
- Consider rate limiting create/execute endpoints.
- Log minimal data (avoid full dumps in production logs).

## 12. Tests
`tests/Feature/BkashPaymentTest.php` fakes HTTP calls to token + create endpoints.
Run tests:
```
php artisan test --filter=BkashPaymentTest
```

## 13. Refund Flow
Refunds are supported via `POST /payment/bkash/refund` with JSON body:
```
{
  "payment_id": "PAY123",
  "amount": 100,        // optional; defaults to remaining refundable
  "reason": "Customer canceled" // optional short reason
}
```
Rules & Logic:
- Only payments with `status=executed` are refundable.
- Partial refunds allowed: cumulative `refunded_amount` cannot exceed original `amount`.
- After each refund, fields updated:
  - `refunded_amount`
  - `refund_transaction_id` (latest refund trx id)
  - `refund_status` (maps bKash `transactionStatus`)
  - `refund_meta` (raw payload for auditing)
- When `refunded_amount == amount`, you may optionally treat the payment as fully refunded (business rule dependent).

Validation Errors:
- 400 if payment not found / not executed / amount exceeds remaining.

## 14. Application / Order Linkage
`payments` table now includes `application_id` (nullable) referencing your domain entity (e.g., an admission application). Populate this when creating a payment to tie lifecycle events to business records.

Example (controller before calling service):
```php
$payment = $service->createPayment($amount, $payerRef, [
  'application_id' => $application->id,
  'context' => 'admission'
]);
```

## 15. Tests
- `BkashPaymentTest` covers create flow.
- `BkashRefundTest` covers partial + full refund scenarios with HTTP fakes.

Run specific tests:
```
php artisan test --filter=BkashRefundTest
php artisan test --filter=BkashPaymentTest
```

## 16. Next Improvements
- Add execution & status tests (if not yet added).
- Automate population of `application_id` via dedicated service method.
- Add retry & graceful degradation policies.
- Introduce signed callback verification (if/when bKash provides signing spec).
- Add events (PaymentCreated, PaymentExecuted, PaymentRefunded) and listeners.

---
## 17. Admin Panel Payment Gateway Settings
An admin UI now exists to manage bKash credentials without editing `.env` directly.

Routes (protected by admin auth):
```
GET  /admin/payment-gateways              // list gateways
GET  /admin/payment-gateways/bkash/edit   // edit bKash
POST /admin/payment-gateways/bkash        // update bKash (form submit)
```

Table: `payment_gateway_settings`
- `gateway` (unique, e.g. bkash)
- `active` (bool) – only active record overrides config
- `mode` (sandbox|live)
- `app_key`, `app_secret`, `username`, `password`, `callback_url`
- `extra` (JSON) for future expansion

Runtime Override:
`BkashPaymentService` checks cached active DB record (`bkash_dynamic_setting`) and if present uses its credentials instead of `config('services.bkash')`.

Updating credentials in the admin panel automatically invalidates the cache key, so new requests use the new credentials.

Security Recommendations:
- Restrict access to super-admin only.
- Consider encrypting `app_secret` at rest (e.g. using Laravel's `Crypt::encryptString` before save & decrypt on retrieval) if storing production secrets.
- Audit changes (add an activity log table) for compliance.

Form Notes:
- Leaving a field blank keeps existing value.
- Uncheck Active to temporarily revert to `.env` config.

## 18. Bangla Summary (বাংলা সারাংশ)
bKash পেমেন্ট সিস্টেমে এখন অ্যাডমিন প্যানেল থেকে (Environment ফাইল না ছুঁয়েও) ক্রেডেনশিয়াল আপডেট করা যাবে। `payment_gateway_settings` টেবিলে তথ্য রাখা হয়। যদি কোনো রেকর্ড `active` থাকে, সার্ভিস সেই ডেটাবেসের ক্রেডেনশিয়াল ব্যবহার করবে, নইলে আগের `.env` কনফিগই চালু থাকবে। এভাবে লাইভ কী/সিক্রেট আপডেট করতে ডিপ্লয় দরকার হয় না। Active আনচেক করলে আবার কনফিগে ফিরে যাবে। নিরাপত্তার জন্য সিক্রেট এনক্রিপ্ট করা ও পরিবর্তনের লগ রাখা উত্তম।

Last updated: 2025-10-08 (refund + linkage + admin settings)
