# Easypay Integration Guide

## Overview
This document explains how Easypay payment gateway has been integrated into the Saimum Shilpigosthi application system.

## Configuration

### Environment Variables
Add the following to your `.env` file:

```env
EASYPAY_BASE_URL=https://easypay.shilpigosthi.com
EASYPAY_KEY=ak_60R1Ur1bq7UKT03Al0MpdSQC5ZSWRrri
EASYPAY_SECRET=sk_zaEtNJYtxImfCPfRVxjfF71hBN3uaJOHXfcWReVtJ1vgyCNpqHkQEe9cCMEZ5ZIL
EASYPAY_MERCHANT_ID=mer_68fe94981cecd
```

### Configuration File
The `config/services.php` file has been updated to include Easypay configuration:

```php
'easypay' => [
    'base_url' => env('EASYPAY_BASE_URL', url('/')),
    'key' => env('EASYPAY_KEY'),
    'secret' => env('EASYPAY_SECRET'),
    'merchant_id' => env('EASYPAY_MERCHANT_ID'),
],
```

### Payment Gateway Configuration
The `config/payment.php` file has been updated to include Easypay as an available payment gateway:

```php
'gateways' => [
    'dummy', // instant internal success (testing)
    'easypay', // external redirect flow
],
```

## Implementation Details

### Routes
Two new routes have been added for Easypay integration:

```php
Route::post('/easypay/initiate', [EasypayController::class, 'initiatePayment'])->name('easypay.initiate');
Route::post('/easypay/callback', [EasypayController::class, 'handleCallback'])->name('easypay.callback');
```

### Controller
The `EasypayController` handles payment initiation and callback processing:

- `initiatePayment()`: Creates a payment request with Easypay and redirects the user to the checkout page
- `handleCallback()`: Processes payment status updates from Easypay

### Database
A new migration has been created to add Easypay-specific fields to the `payment_gateway_settings` table:

- `merchant_id`: Stores the Easypay merchant ID

### Admin Interface
The admin payment gateway management interface has been updated to support Easypay configuration:

- Added Easypay icon and styling
- Updated form fields for Easypay credentials
- Modified validation logic for Easypay credentials

### Frontend
The payment decision page has been updated to show Easypay as a payment option instead of bKash and Nagad.

## Testing
A new test case `EasypayPaymentTest` has been created to verify the Easypay integration:

- Tests payment initiation and redirection to Easypay checkout
- Verifies payment record creation in the database

## Security
- All sensitive credentials are encrypted in the database
- API communication uses HTTPS
- Callback signatures should be verified (implementation pending)

## Troubleshooting
- Ensure all environment variables are correctly set
- Verify that the Easypay merchant account is properly configured
- Check Laravel logs for any error messages