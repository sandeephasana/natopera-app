Phases 0–10 → ✅ Done, each row naming the implementing controller/model (e.g. Phase 8 → Admin\Fees/FeeModel, Admin\Invoices/InvoiceModel, PaymentGatewayService, Admin\Payments/PaymentModel; Phase 9 → Admin\SchoolEvents/NatoEventModel; Phase 10 → Admin\SchoolReports/AnalyticsModel).
Phase 11 – Communication → 🔲 Pending and flagged as NEXT — the tables (nato_announcements, nato_comm_templates, nato_messages) exist but there's no admin UI yet.
Phase 12 → ⏳ Partial (HR UI still mixed in).
Phase 13 → 🔲 Pending (CSRF/hashing present via CI4; audit logs, rate limiting, plan-limit enforcement pending).
Phase 7A (advanced rental ops, 23A–23O) → 🔲 Mostly Pending — noted that Steps 24–26 already ship simplified equivalents, but the advanced FullCalendar drag-drop, nato_rental_agreements, nato_schedule_change_requests, and nato_rental_invoices are not built.
A Locale note (US-based: $/USD, America/New_York, Stripe+PayPal) so the earlier correction is recorded in the roadmap too.