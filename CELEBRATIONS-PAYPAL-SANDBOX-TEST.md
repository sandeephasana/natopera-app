# Celebrations v1.2.0 — PayPal sandbox capture test (runbook for an authorised sandbox buyer)

**Status: BLOCKED — not executed.** This is the one release-gate test that needs a human: a PayPal *sandbox buyer*
must approve the order. Do **not** mark it passed until someone has run it and filled in §6.

Never run this against production or with a live gateway. The whole run happens on the isolated server (or a
staging copy) with outbound email disabled.

---

## 1. What has already been verified (locally, without a buyer)

| Step | Result |
|---|---|
| Tenant 1 has a PayPal **sandbox** gateway row (`nato_tenant_gateways` id 1, `mode='sandbox'`, credentials present, normally `is_active=0`) | present |
| `POST /parent/pay/submit` with `method=paypal` creates a real sandbox order and redirects to `https://www.sandbox.paypal.com/checkoutnow?token=…` | verified (readiness R2) |
| A created-but-unapproved order: no payment row, no celebration | verified |
| `paypal-return` for an unapproved order: "Payment was not completed", no settlement, no celebration | verified |
| Replayed `paypal-return`: nothing | verified |
| `paypal-cancel`: "cancelled" flash, nothing | verified |
| The post-capture code (`settleOnline()` → payment row, invoice maths, celebrations) with a *simulated* gateway | verified (readiness R1) |

Only the **approve → capture COMPLETED → settle** path with a real PayPal capture id remains.

## 2. Prerequisites

1. **Sandbox buyer account** — developer.paypal.com → *Testing Tools → Sandbox Accounts* → a **Personal** account in
   the same sandbox as the school's business credentials. You need its email + password. (Not available to the
   engineering session; this is why the test is blocked.)
2. **Isolated server with email off.** Create `qa-prepend.php` (outside `public/`) containing exactly:
   ```php
   <?php
   foreach (['BREVO_ENABLED' => 'false', 'BREVO_API_KEY' => 'disabled-in-tests', 'BREVO_SENDER_EMAIL' => 'noreply@invalid.test',
             'NOTIFY_CHANNELS' => '', 'app.baseURL' => 'http://127.0.0.1:8099/', 'app_baseURL' => 'http://127.0.0.1:8099/'] as $k => $v) {
       putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v;
   }
   ```
   Start: `PHP_CLI_SERVER_WORKERS=6 php -d auto_prepend_file=/path/qa-prepend.php -S 127.0.0.1:8099 -t public vendor/codeigniter4/framework/system/rewrite.php`
   (PHP ≥ 8.1; on this workstation `/opt/homebrew/bin/php`). The buyer must browse on the same machine, because PayPal
   redirects back to `app.baseURL`. On a staging host use its real base URL instead.
3. **Activate the sandbox gateway for the duration of the test only** (local/staging database, never production):
   ```sql
   UPDATE nato_tenant_gateways SET is_active = 1 WHERE tenant_id = 1 AND gateway = 'paypal' AND mode = 'sandbox';
   ```
4. **A payer with a balance.** In the admin UI (signed in as a tenant-1 school admin): *Students → Add* a student named
   `PPTEST Student` with a parent email you control, then *Invoices → Create* for that student, type *Other*, amount
   **$5.00**. Note the invoice reference (`bill_id`) and the student's **Login ID** (shown on the profile; set a password
   via the account section or use a parent account). Any existing test student with a balance works too.

## 3. Procedure

1. Sign in to `http://127.0.0.1:8099/student/login` as the payer. Open **Fees → Pay** on the $5 invoice.
2. Choose **PayPal**, keep **Pay in Full ($5.00)**, click **Pay Now**. You land on `sandbox.paypal.com/checkoutnow?token=…`.
   Copy the `token` value (needed for the replay check).
3. Log in as the **sandbox buyer** and click **Pay Now / Continue** on PayPal.
4. PayPal redirects to `/student/payments/paypal-return?token=…&PayerID=…`. The app captures the order and redirects to
   `/student/fees`.

## 4. Expected observations (all must hold)

| # | Observation | Expected |
|---|---|---|
| A | Flash on `/student/fees` | "Payment of $5.00 received. Thank you!" |
| B | Full-screen panel | Title **"Payment Successful! 🎉"**, message "Your payment has been completed successfully. Nothing more is due on &lt;invoice&gt;.", amount **$5.00**, rows **Invoice** = bill_id, **Method** = PayPal, **Reference** = `PAYPAL-<captureId>`, chip **Paid in full**, confetti (unless reduced motion), actions **View My Fees** / **Continue** |
| C | Refresh `/student/fees` | No panel, no toast replay |
| D | Replay: open the exact `paypal-return?token=…&PayerID=…` URL again | Flash "Your payment session expired. Please try again." — **no** second payment row, **no** celebration |
| E | Admin (tenant 1 finance user) next page load or within 20 s on an open tab | One burst "Payment verified successfully." with amount, student, invoice and **Outstanding balance: $0.00**, plus one compact "Invoice settled" burst (same invoice group → they fold into one card) |
| F | Parent linked to the student (if any) | One burst "Invoice paid in full" linking to `/parent/fees` |

## 5. Verification SQL (replace `:order_id` with the invoice id)

```sql
-- exactly ONE new completed payment with a PayPal capture reference
SELECT id, status, method, amount, transaction_ref, paid_at
FROM nato_payments WHERE order_id = :order_id ORDER BY id DESC LIMIT 3;
--   expect the top row: completed | paypal | 5.00 | PAYPAL-… ; no second completed row after the replay (D)

-- invoice settled by exactly the captured amount
SELECT payable_amount, paid_amount, due_amount, status FROM nato_orders WHERE id = :order_id;
--   expect 5.00 | 5.00 | 0.00 | paid

-- celebrations for this payment: one per principal, never two per principal
SELECT kind, level, user_id, student_id, parent_account_id, dedupe_key, acknowledged_at
FROM nato_celebrations WHERE dedupe_key LIKE CONCAT('payonline:', (SELECT MAX(id) FROM nato_payments WHERE order_id = :order_id), ':%')
   OR dedupe_key LIKE CONCAT('settled:', :order_id, ':%')
ORDER BY id;
--   expect: payment_confirmed/full for the student (acknowledged after B), payment_confirmed/burst per linked parent,
--           payment_verified_staff/burst per active school_admin/affiliate_admin/staff of tenant 1,
--           invoice_settled/burst per finance user. Re-run after (D): row count unchanged.

-- existing notifications still written once
SELECT title, COUNT(*) FROM nato_notifications
WHERE link = 'admin/payments' AND created_at >= NOW() - INTERVAL 1 HOUR GROUP BY title;
--   expect "Payment received" ×(number of finance users), counted once per user, not doubled by (D)
```

## 6. Result record (fill in; the item stays BLOCKED until this table is complete)

| Field | Value |
|---|---|
| Date / tester | |
| Server + base URL | |
| Payer (student / parent) + invoice id | |
| PayPal order token | |
| Capture id (`PAYPAL-…`) | |
| A–F observed | A ☐  B ☐  C ☐  D ☐  E ☐  F ☐ |
| Payment rows for the invoice before / after replay | / |
| Celebration rows before / after replay | / |
| Verdict | PASS ☐  FAIL ☐ |

## 7. Clean-up (local/staging only)

```sql
UPDATE nato_tenant_gateways SET is_active = 0 WHERE tenant_id = 1 AND gateway = 'paypal' AND mode = 'sandbox';
-- remove the PPTEST student the usual way (admin UI → student profile → delete pending registration / deactivate), or:
-- DELETE FROM nato_celebrations WHERE student_id = :student_id;  DELETE FROM nato_payments WHERE student_id = :student_id;
-- DELETE FROM nato_orders WHERE student_id = :student_id;  DELETE FROM nato_student_accounts WHERE student_id = :student_id;
-- DELETE FROM nato_students WHERE id = :student_id;
```
Stop the isolated server (`pkill -f "qa-prepend.php -S 127.0.0.1:8099"`). The sandbox payment itself is play money and needs no reversal.
