# Payment Architecture & Operations

## Overview
The system supports multi-gateway payments with deferred public application code issuance, robust invoice sequencing, refunds, reporting, and automated maintenance (purge + daily summary).

## Lifecycle
1. Applicant submits form (application row created; `public_application_code` NULL).
2. Decision screen shows fee breakdown & dynamic enabled gateways.
3. Pay Now initiates selected gateway flow:
   - dummy: immediate success.
   - bkash: create -> execute (redirect) -> settle.
   - nagad (skeleton): initiate -> execute placeholder (sets `executed`).
4. On success/execute settlement (`markSuccess` / `settleApplicationFromPayment`):
   - `payment_status` -> paid
   - `internal_invoice` generated (date/sequence) if absent
   - `public_application_code` generated (date/sequence) if absent
5. Success page shows public code + invoice.
6. Refunds (admin or API) update `refunded_amount`, `refund_status`, maintain per-entry metadata.
7. Daily summary command aggregates gross/net/refunds per day.
8. Auto purge command deletes expired unpaid applications.

## Key Tables / Columns
| Table | Purpose | Notable Columns |
|-------|---------|-----------------|
| applications | Applicant data & payment state | payment_status, payment_due_at, internal_invoice, public_application_code |
| payments | Gateway transactions | gateway, status, amount, refunded_amount, refund_status, meta |
| invoice_sequences | Day-scoped monotonic sequence for invoice & public codes | sequence_date, last_number |
| payment_gateway_settings | Dynamic gateway enablement & credentials | gateway, active, mode, credentials |

## Gateway Registry
`PaymentGatewayRegistry` merges active DB-configured gateways with fallback `config('payment.gateways')`, excluding explicitly disabled entries. Cache TTL: 30s.

## Idempotency & Concurrency Guards
| Aspect | Mechanism |
|--------|-----------|
| Payment success | Early return if status already success/executed |
| Settlement | `lockForUpdate` on application row + guarded state change |
| Invoice & public code generation | Pessimistic lock on `invoice_sequences` row per date |
| Callback double-execute | `settleApplicationFromPayment` idempotent |

## Refund Logic
Partial refunds supported; cumulative `refunded_amount` tracked. Status transitions: none -> `partially_refunded` -> `refunded` when fully refunded. Over-refund prevented via `canRefund` validation.

## Reporting
`PaymentReportService::dailySummary(date)` returns gross, net (gross - total_refunded), total_refunded, counts, and gateway breakdown. CSV export in admin filters by gateway/status/date.

## Purge Policy
Command: `applications:purge-expired` (hourly). Deletes applications with `payment_status` pending/pending_unpaid whose `payment_due_at` passed. Dry-run daily for audit.

## Adding a New Gateway
1. Create service (initiate, execute, refund optional).
2. Add row in `payment_gateway_settings` (active true/false).
3. Extend `PaymentController@payNow` branch similar to Nagad skeleton.
4. Add tests for initiation, execution, settlement, failure path.
5. If external callbacks: add secure route + signature validation + call `settleApplicationFromPayment`.

## Key Commands
| Command | Schedule | Description |
|---------|----------|-------------|
| payments:daily-summary | daily 00:05 | Aggregate previous day metrics |
| applications:purge-expired --dry-run | daily 00:10 | Audit count of expired unpaid |
| applications:purge-expired | hourly :15 | Delete expired unpaid applications |

## Test Coverage Highlights
| Concern | Test |
|---------|------|
| Public code visibility | `PublicApplicationCodeVisibilityTest` |
| Status Pay Now UX | `StatusCheckPayNowTest` |
| Purge logic | `UnpaidAutoPurgeTest` |
| Dynamic gateways | `DynamicGatewayListTest` |
| Concurrency uniqueness | `InvoiceConcurrencyTest` |
| bKash settlement idempotency | `BkashCallbackIdempotencyTest` |
| Refund flows (bkash + admin) | `BkashRefundTest`, `AdminRefundTest` |
| Net revenue integrity | `RefundReportingIntegrityTest` |

## Future Enhancements
- Real Nagad API integration & signature validation.
- Webhook signing / HMAC verification for all external callbacks.
- Dedicated audit trail for refunds & purges (separate table).
- Rate limiting on Pay Now attempts.
- Dashboard charts leveraging summary metrics.
