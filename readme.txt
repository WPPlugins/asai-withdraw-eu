=== ASAI WithdrawEU ===
Contributors: affinitysmartai
Donate link: https://affinitysmartai.co.uk/
Tags: woocommerce, eu withdrawal, order withdrawal, withdrawal button, widerrufsbutton
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

EU Order Withdrawal Button (Widerrufsbutton) for WooCommerce. Directive (EU) 2023/2673 Art. 11a CRD compliance, partial withdrawals & audit log.

== Description ==

**ASAI WithdrawEU** is a compliance plugin built for WooCommerce merchants selling goods, services, or digital content to consumers across the European Union. It implements the statutory "Withdrawal Button" (*Widerrufsbutton / Kündigungsbutton*) required under **EU Directive (EU) 2023/2673** (amending Directive 2011/83/EU on Consumer Rights, inserting **Article 11a**).

ASAI WithdrawEU is designed to combine clear EU consumer withdrawal compliance with safe day-to-day store operations — keeping checkout flows intact, avoiding unnecessary banking data collection, and leaving order status and refund decisions under merchant control.

Designed under and by **ASAI - Affinity Smart Ai. Patrick Matthews**.

### The Legal Mandate: Directive (EU) 2023/2673 (Article 11a CRD)

Effective from **June 19, 2026**, European law obliges every trader concluding distance contracts online with EU consumers to provide an easily accessible, permanently available, and clearly identifiable withdrawal function. Under Article 11a, online stores must provide:

* **An Unambiguous Trigger:** Prominently and continuously displayed, labeled *"Withdraw from contract here"* or an equivalent clear formulation.
* **A Transparent 2-Step Confirmation Flow:** Allowing consumers to confirm their identity, select eligible line items and quantities, and state their intention without artificial barrier friction.
* **An Explicit Confirmation Action:** Clearly labeled *"Confirm withdrawal"* to formalize the declaration.
* **Immediate Electronic Acknowledgement:** Automated issuance of a confirmation of receipt on a durable medium (email), including exact date and time stamps.
* **No Discrimination or Account Locking:** Exercising statutory withdrawal cannot be conditioned upon creating an account, remembering passwords, or making phone calls.

### Key Features & Safeguards

ASAI WithdrawEU is built around clear legal, privacy, and operational safeguards:

* **Cryptographic Tamper-Evident Audit Chain:** Disputes regarding whether a withdrawal declaration was submitted within the statutory 14-day window can lead to costly mediation, penalties, or litigation. ASAI WithdrawEU anchors each declaration into an isolated HMAC-SHA256 hash-chained ledger (`wp_asai_wd_audit`) with cryptographic tip verification, providing indisputable evidentiary proof of declaration timing and payload integrity.
* **Per-Item Checkboxes with Editable Quantities:** Full support for partial contract withdrawals. Step 2 presents an itemized list of all purchased goods pre-filled with full quantities. Customers can selectively uncheck items or adjust declared quantities to withdraw from specific products without invalidating the remainder of their order.
* **Store-Aligned Durable Medium Acknowledgements:** Generates formal store correspondence utilizing standard WooCommerce email template architecture. Inherits store branding, typography, and styling, while providing merchants granular control over return instructions, warehouse return addresses, formal closing statements, and recipient routing. Includes statutory partial-withdrawal notices and 256-bit cryptographic audit anchors.
* **Dedicated Email Notifications Settings Suite:** Easily manage outgoing customer receipts, verification magic links, and merchant operational alerts directly from **WooCommerce > Settings > Withdrawals (EU) > Email Notifications**, with full template rewordability in core WooCommerce email settings.
* **Automatic Order Notes & Admin Visibility:** When a withdrawal is recorded, detailed private order notes are automatically appended to the order, specifying the exact items, quantities, declaration timestamp, and statutory refund deadline.
* **Merchant-Controlled Order Statuses:** Under Article 13(3) CRD, merchants retain the statutory right to withhold reimbursement until goods are received back at the facility or proof of return shipment is supplied. Rather than automatically changing order statuses to "Cancelled" or "Refunded", ASAI WithdrawEU records the legal declaration in dedicated compliance tables and appends private order audit notes, leaving fulfillment, return inspection, and accounting workflows under merchant control.
* **Zero IBAN & Banking Privacy Liability:** Asking consumers for bank account numbers, IBANs, or BIC codes exposes merchants to massive GDPR compliance liabilities and security risks. Under Article 13(1) CRD, statutory reimbursement must be issued using the same payment method as the initial transaction. ASAI WithdrawEU never solicits, collects, or stores sensitive customer banking details.
* **Anti-Harvesting Magic Link Security:** Public-facing order cancellation lookups are vulnerable to scrapers probing order numbers and customer emails. ASAI WithdrawEU deploys single-use, cryptographically hashed verification tokens (30-minute expiration), honeypots, and timing-attack blunting to safeguard customer privacy.
* **Non-Colliding Floating Trigger:** The floating compliance trigger is positioned at the bottom-left of the viewport by default, ensuring zero overlap with theme "Back to Top" buttons, scroll progress bars, or live chat triggers which almost universally occupy the bottom-right.
* **Geo-Fenced Smart Display:** Automatically restricts trigger visibility to visitors originating from the European Economic Area (EEA), avoiding unnecessary cart hesitation or confusion among shoppers in the US, UK, Canada, Australia, and other non-EU regions.
* **High-Performance Order Storage (HPOS) Native:** Engineered with zero legacy database overhead, declaring native compatibility with WooCommerce HPOS (`custom_order_tables`) and block-based Cart/Checkout.

### Comprehensive Admin Panel & Compliance Vault

ASAI WithdrawEU gives store operators, fulfillment teams, and legal counsel full administrative oversight through a dedicated management hub:

* **The Statutory Declarations Vault (`WooCommerce > Withdrawals (EU)`):** A dedicated administrative dashboard providing a live, searchable table of all submitted statutory withdrawal requests. Displays the Order Number, Customer Name, Masked Contact Email, Declared Items and Quantities, Submission Timestamp, and Statutory Refund Due Date.
* **14-Day Statutory Countdown Clock:** Article 13(1) CRD mandates that reimbursement must be executed within 14 calendar days from declaration receipt. The dashboard features a live countdown clock tracking days remaining, alerting staff to active, impending, or overdue deadlines.
* **Timeliness Evaluation Badges:** Automatically checks whether each declaration was exercised within the statutory 14-day window plus transit buffer, displaying clear status indicators (`Timely Declaration` vs `Late Submission`).
* **Cryptographic Audit Vault (`wp_asai_wd_audit`):** In a dispute, proving when a declaration was made is essential. The plugin maintains an isolated HMAC-SHA256 hash-chained ledger. An administrative **"Verify Audit Chain"** tool lets you verify cryptographic ledger integrity from genesis to tip with one click.
* **Sanitized CSV Compliance Export:** Download full declaration logs filtered by date for dispute mediation, tax authorities, or internal audits. Automatically neutralizes formula injection risks (`=`, `+`, `-`, `@`) to protect staff in spreadsheet software.
* **Automatic Private Order Notes:** Every valid withdrawal appends a detailed private order note directly to the WooCommerce order (fully HPOS-compatible), documenting the declared line items, quantities, submission timestamp, unique declaration ID, and calculated refund deadline.
* **Five Administrative Settings Sections (`WooCommerce > Settings > Withdrawals (EU)`):**
  * **General:** Floating button toggle, screen position (`bottom-left` / `bottom-right`), button label, EEA geo-targeting, human assistance, and manual fallback, each with inline help tooltips.
  * **Email Notifications:** Centralized configuration for return warehouse addresses, return shipping instructions, merchant alert routing, customer support reply-to address, and hourly outbound rate limits.
  * **Security & Limits:** Magic link validity (default: 30 minutes), anti-harvesting honeypots, rate limiting per IP and per order, trusted proxy headers, and audit IP hashing.
  * **Legal & Exclusions:** Withdrawal window duration (default: 14 days), estimated transit buffer days (default: 3 days), statutory refund deadline, digital content checkout waiver (Art. 16(m)), and uninstall data retention.
  * **Documentation:** Built-in merchant and developer user manual covering quick-start setup, the 2-step workflow, shortcodes and Gutenberg block usage, vault management, exclusions, email overrides, and hooks.

### Outgoing Email Architecture & Template Customization Suite

Under Article 11a(2) of Directive 2023/2673, electronic acknowledgement of receipt is a legal requirement on a durable medium. ASAI WithdrawEU implements standard WooCommerce `WC_Email` architecture for seamless store alignment and delivery reliability:

* **Customer Withdrawal Receipt (`asai_wd_customer_receipt`):**
  * Dispatched immediately upon receipt of declaration.
  * Inherits active store branding, typography, header, and footer.
  * Itemized declaration summary listing only the selected goods and quantities.
  * Automatic **Notice of Partial Withdrawal** banner whenever a partial order is declared.
  * Return logistics & shipping instructions (`asai_wd_return_instructions`).
  * Physical warehouse return address (`asai_wd_return_address`).
  * Statutory Article 13(1) 14-day refund timeline.
  * Cryptographic 256-bit audit anchor proving receipt integrity.
  * Customizable closing formal statement and store signature.
* **Customer Verification Magic Link (`asai_wd_magic_link`):**
  * Sent during Step 1 guest order lookups.
  * Single-use, cryptographically hashed access link (valid 30 minutes) preventing automated scraping of order and customer data.
* **Merchant Operational Alert (`asai_wd_merchant_notice`):**
  * Dispatched immediately to store fulfillment staff (`asai_wd_merchant_email`).
  * Provides order number, direct WooCommerce order link, declared items/quantities, and refund deadline so warehouse teams can inspect returns prior to issuing reimbursement.
* **Customization & Rewordability:**
  * Configure warehouse address, shipping instructions, and routing in **WooCommerce > Settings > Withdrawals (EU) > Email Notifications**.
  * Customize subjects, headings, and additional content in **WooCommerce > Settings > Emails** (supports `{site_title}` and `{order_number}` merge tags).
  * Developer theme overrides supported via `your-theme/woocommerce/emails/customer-withdrawal-receipt.php` and plain text equivalents.
  * Global outbound rate limiter protecting mail servers from email bursts.

### ASAI WithdrawEU Pro — Commercial Operational Automation & SLA Support

While **ASAI WithdrawEU** provides the complete statutory intake, durable-medium email acknowledgement, HMAC-SHA256 audit chain, and live 14-day refund countdown free of charge, stores processing regular EU return volume or selling cross-border across multiple EU member states can upgrade to **[ASAI WithdrawEU Pro](https://affinitysmartai.co.uk/)** (optional commercial add-on):

* **One-Click Statutory Refund & Deduction Calculator (Articles 13 & 14 CRD):** Execute partial or full reimbursements directly via WooPayments, Stripe, PayPal, Mollie, or Klarna from the Withdrawals dashboard — automatically applying **Article 13(2) CRD** standard outbound shipping caps (retaining express delivery surcharges) and **Article 14(2) / 14(3) CRD** diminished-value or pro-rata service deductions with SHA-256 inspection photo evidence anchored into the audit chain.
* **Self-Service Customer Return & Proof-of-Dispatch Portal (Article 13(3) CRD):** Embeds an HMAC-authenticated return portal link on the confirmation screen and inside durable-medium receipt emails so consumers can print an RMA packing slip and upload return carrier tracking numbers or proof-of-postage documents into a non-public, SHA-256 verified evidence vault.
* **Official EUR-Lex 24-Language EU Statutory Pack:** Pre-verified official Directive (EU) 2023/2673 Article 11a(1) & 11a(3) statutory wording across all **24 official European Union languages** (`BG, CS, DA, DE, EL, EN, ES, ET, FI, FR, GA, HR, HU, IT, LT, LV, MT, NL, PL, PT, RO, SK, SL, SV`) with automatic WPML, Polylang, TranslatePress, Weglot, and cross-border order billing-country language matching.
* **Slack, Microsoft Teams & Signed Webhook Deadline Escalations:** Automated out-of-band alerts at 72 hours remaining, 24 hours remaining, Overdue, Return Proof Supplied, and Refund Executed, with `X-ASAI-WD-Signature` HMAC-SHA256 REST payloads for Zapier, Make, Gorgias, Zendesk, and ERP systems.
* **Printable Legal Evidentiary Dossiers & 14-Day SLA Analytics:** Generate single-order PDF/print compliance certificates with cryptographic chain verification for legal counsel or chargeback defense, plus executive SKU withdrawal rate and 14-day turnaround SLA reporting.
* **Dedicated Commercial SLA Support:** Priority technical and compliance integration support directly from Affinity Smart AI.

Learn more about commercial licensing at [https://affinitysmartai.co.uk/](https://affinitysmartai.co.uk/).

### Community Edition Notice & Support Policy

**Notice:** The core **ASAI WithdrawEU** plugin hosted on WordPress.org is provided 100% free of charge under GPLv2 or later to support the global WordPress and WooCommerce merchant community.

The free community edition is provided as-is without direct one-on-one technical support; bug reports are welcome and general fixes, compatibility enhancements, and regulatory updates are released across the codebase via the changelog. Businesses, agencies, and high-volume merchants requiring automated refund execution, 24-language statutory localization, RMA return portals, or dedicated SLA support agreements can upgrade to **ASAI WithdrawEU Pro** at [https://affinitysmartai.co.uk/](https://affinitysmartai.co.uk/). If you find this compliance suite valuable, a 5-star rating on WordPress.org is sincerely appreciated.

== Installation ==

1. Ensure your site runs WordPress 6.4+, PHP 8.1+, and WooCommerce 8.2+.
2. Upload the `asai-withdraw-eu` folder to `/wp-content/plugins/`, or upload the ZIP archive via **Plugins > Add New > Upload Plugin** in WordPress.
3. Activate **ASAI WithdrawEU** through the **Plugins** menu.
4. On activation, the plugin creates a published `/withdrawal/` page containing the `[asai_withdrawal_form]` shortcode and enables the floating withdrawal button.
5. Open **WooCommerce > Settings > Withdrawals (EU)** to configure:
   * **General:** Confirm the withdrawal page, floating button position (`bottom-left` or `bottom-right`), button label, EEA geo-targeting, and optional manual/human fallback links.
   * **Email Notifications:** Enter your physical return warehouse address, return shipping instructions, merchant alert recipient, and customer support reply-to address.
   * **Security & Limits:** Adjust magic-link expiry (default 30 minutes) and IP/order rate limits.
   * **Legal & Exclusions:** Review the 14-day withdrawal window, transit buffer days, and digital content checkout waiver (Art. 16(m) CRD). You can also mark individual products or product categories with an Article 16 statutory exclusion from their standard WooCommerce edit screens.
   * **Documentation:** View the built-in step-by-step merchant and developer manual directly inside WordPress.
6. Monitor submitted declarations, verify audit chain integrity, and export CSV records at **WooCommerce > Withdrawals (EU)**.
7. You can also place the trigger anywhere using the **EU Withdrawal Button** Gutenberg block or the `[asai_withdrawal_button]` shortcode.

== Frequently Asked Questions ==

= Does this plugin issue automatic refunds to customers? =
No, by deliberate design under EU consumer law. Under Article 13(3) of Directive 2011/83/EU, merchants retain the statutory right to withhold reimbursement until goods are received back at the warehouse or the consumer provides verifiable evidence of return shipment. ASAI WithdrawEU records the legal declaration and notifies store staff, allowing physical inspection prior to issuing refunds.

= Does this plugin collect bank account or IBAN numbers? =
No. Article 13(1) of Directive 2011/83/EU strictly mandates that reimbursement must be carried out using the same means of payment as the consumer used for the initial transaction. Collecting or storing customer IBANs creates severe GDPR liability and increases merchant PCI risk.

= Can customers withdraw from individual items or partial quantities in an order? =
Yes. Step 2 displays per-item checkboxes pre-selected with full order quantities. Customers can selectively uncheck items or decrease declared quantities to withdraw from specific items. The confirmation screen and durable medium receipt email dynamically declare a statutory "Notice of Partial Withdrawal" specifying only the selected goods and quantities.

= Where do I customize the outgoing emails and return shipping address? =
Outgoing email settings can be managed in two complementary locations:
1. **WooCommerce > Settings > Withdrawals (EU) > Email Notifications:** Configure your return warehouse address, shipping instructions, merchant alert routing, support contact address, and hourly outbound rate limits.
2. **WooCommerce > Settings > Emails:** Edit subjects, headings, and additional content for Customer Receipt, Verification Magic Link, and Merchant Notification templates.

= Will the floating button overlap my theme's Back-to-Top button? =
No. The floating button is placed at the bottom-left of the viewport by default. Most WordPress themes position Back-to-Top buttons and live chat widgets at the bottom-right. The placement can also be customized via settings or CSS.

= How does the cryptographic audit chain work? =
Each withdrawal declaration is serialized and hashed alongside the hash of the preceding declaration using HMAC-SHA256 with a unique store secret key. This creates an immutable blockchain-style ledger in your database (`wp_asai_wd_audit`) that proves records have not been altered or deleted after the fact.

= Are withdrawal declarations visible on WooCommerce orders? =
Yes. Whenever a withdrawal declaration is recorded, a detailed private order note is automatically added to the corresponding WooCommerce order, detailing the declared items, quantities, statutory refund deadline, and unique declaration reference ID.

= What does ASAI WithdrawEU Pro add, and is dedicated support available? =
The free ASAI WithdrawEU plugin provides complete Article 11a CRD intake, partial item selection, durable-medium receipts, HMAC-SHA256 audit chains, and the live 14-day refund countdown without direct one-on-one support. Merchants who want one-click payment gateway refund execution (with Article 13(2) shipping caps and Article 14(2) diminished-value deductions), an Article 13(3) self-service customer RMA & proof-of-dispatch portal, the official EUR-Lex 24-language EU statutory pack, Slack/Teams/Webhook deadline escalations, printable legal evidentiary dossiers, and dedicated priority SLA support can upgrade to **ASAI WithdrawEU Pro** at https://affinitysmartai.co.uk/.

= Is the plugin compatible with WooCommerce High-Performance Order Storage (HPOS)? =
Yes. ASAI WithdrawEU has native HPOS compatibility declared and does not use legacy `wp_posts` tables for order queries or data storage.

== Screenshots ==

1. Step 1: Guest order identification with anti-harvesting magic link protection and bottom-left floating EU withdrawal button.
2. Step 2: Line item selection with per-item checkboxes, legal declaration under EU Directive 2023/2673, and explicit "Confirm withdrawal" button.
3. WooCommerce Settings: Floating button positioning, delivery buffer, EEA geo-targeting, and cryptographic audit chain verification status.
4. Statutory Declarations Vault: Live 14-day Article 13(1) CRD refund countdown clock, deadline alerts, masked contact emails, and sanitized CSV audit export.

== Developer Reference ==

### Shortcodes

* `[asai_withdrawal_form]` - Renders the 2-step withdrawal form.
* `[asai_withdrawal_button label="Withdraw from contract" class="custom-class"]` - Renders a standalone trigger button.
* `[asai_withdrawal_terms]` - Renders standard statutory withdrawal model instructions.

### Actions

* `asai_wd_loaded` - Fires once ASAI WithdrawEU core subsystems have initialized. Passes `($plugin)`.
* `asai_wd_withdrawal_received` - Fires when a verified withdrawal declaration is logged. Passes `($request_id, $order)`.
* `asai_wd_manual_received` - Fires when a manual fallback withdrawal declaration is logged. Passes `($request_id)`.
* `asai_wd_request_resolved` - Fires when a declaration is marked resolved and anchored to the audit chain. Passes `($request_id, $note)`.
* `asai_wd_after_confirmation_receipt` - Fires on the confirmation view after declaration persistence. Passes `($request_id, $uuid)`.
* `asai_wd_email_after_return_instructions` - Fires inside the durable-medium receipt email after return instructions. Passes `($request, $order, $plain_text)`.
* `asai_wd_admin_handle_action` - Fires for authenticated `manage_woocommerce` requests on the Withdrawals (EU) admin screen.
* `asai_wd_request_row_actions` - Fires inside the Actions column of each row in the Withdrawals (EU) table. Passes `($request, $order)`.
* `asai_wd_requests_after_table` - Fires after the Withdrawals (EU) declarations table. Passes `($requests)`.
* `asai_wd_render_admin_tab` - Renders custom companion tabs registered via `asai_wd_admin_tabs`. Passes `($tab_slug)`.
* `asai_wd_order_metabox_after` - Fires at the bottom of the single-order EU Statutory Withdrawals metabox. Passes `($order, $requests)`.

### Filters

* `asai_wd_is_visitor_eligible` - Filter visitor eligibility for withdrawal trigger visibility. Passes `($eligible, $country)`.
* `asai_wd_eu_countries` - Filter the ISO country code list treated as EEA/EU. Passes `($countries)`.
* `asai_wd_delivery_date` - Filter the estimated delivery date used to compute the 14-day statutory deadline. Passes `($estimate, $order)`.
* `asai_wd_item_exclusion` - Filter whether a specific order line item is excluded under Article 16 CRD. Passes `($result, $item, $order)`.
* `asai_wd_order_line_item` - Filter normalized line-item metadata evaluated for withdrawal. Passes `($line, $item, $order)`.
* `asai_wd_eligible_statuses` - Filter the WooCommerce order statuses eligible for withdrawal. Passes `($statuses)`.
* `asai_wd_resolve_order_id` - Filter order ID resolution from a customer-supplied order number. Passes `($order_id, $order_number)`.
* `asai_wd_frontend_route` - Register custom view routing on the `[asai_withdrawal_form]` endpoint. Passes `($custom_view, $method, $now)`.
* `asai_wd_frontend_render_view` - Render HTML for custom views registered via `asai_wd_frontend_route`. Passes `($html, $view_name, $view_data, $error_code)`.
* `asai_wd_admin_tabs` - Filter navigation tabs on `WooCommerce > Withdrawals (EU)`. Passes `($tabs)`.
* `asai_wd_settings_sections` - Filter sub-sections under `WooCommerce > Settings > Withdrawals (EU)`. Passes `($sections)`.
* `asai_wd_get_settings` - Filter WooCommerce settings fields for custom sections. Passes `($settings, $current_section)`.
* `asai_wd_export_csv_headers` / `asai_wd_export_csv_row` - Filter CSV compliance export columns and row cells.

== Changelog ==

All ongoing improvements, maintenance patches, and regulatory updates to ASAI WithdrawEU are general across the codebase, released periodically to all users, and documented in this changelog. No direct or individual support is provided.

= 1.1.0 =
* Added live 14-day Article 13(1) CRD statutory refund countdown monitor, overdue and impending (72h) deadline alerts, and global WooCommerce admin deadline notices.
* Hardened Article 11a(1) CRD continuous availability for traveling EU/EEA residents and VPN users: Geo-Targeting remains OFF by default, checks guest and account WooCommerce billing/shipping countries before IP geolocation, and never blocks direct access to `/withdrawal/` or magic links.
* Hardened Article 11a(3) CRD anti-delay deadline protection: Step 1 guest initiation timestamps are preserved across magic-link email verification so mail server delays near midnight on Day 14 never forfeit timely status, with one-click pre-filled instant manual declaration available on Step 1 and the verification-link screen.
* Added public developer extensibility actions and filters (`asai_wd_loaded`, `asai_wd_request_resolved`, `asai_wd_order_line_item`, `asai_wd_admin_tabs`, `asai_wd_request_row_actions`, `asai_wd_settings_sections`, `asai_wd_frontend_route`, and CSV export hooks) for ERP, carrier RMA, and Pro automation integrations.
* Added search, date-range, and deadline filtering to the Statutory Declarations Vault and sanitized CSV compliance export.
* Tested and verified up to WordPress 7.2.

= 1.0.0 =
* Initial public release.
* Strict statutory compliance with EU Directive 2023/2673 (Article 11a CRD).
* Two-step consumer declaration workflow: Order verification and line-item confirmation.
* Per-item checkboxes and quantity input controls for partial and full contract withdrawal.
* Statutory durable medium confirmation emails with explicit partial-withdrawal notices.
* Dedicated Email Notifications settings panel with return instructions, warehouse address, and outbound rate limiting.
* Bi-directional integration with core WooCommerce email management and template overrides.
* Automatic private order notes with itemized line breakdowns, quantities, and refund deadlines.
* Non-colliding bottom-left floating button trigger with official 2D EU shield emblem.
* Cryptographic HMAC-SHA256 audit ledger (`wp_asai_wd_audit`) with tip verification.
* Anti-harvesting protection with single-use hashed magic links for guest checkout.
* Zero IBAN data collection architecture (Art. 13(1) CRD original payment method compliance).
* Geo-fenced visibility engine for European Economic Area visitors.
* 100% HPOS (High-Performance Order Storage) and Block Checkout compatibility.
* Automated immediate consumer receipt emails and merchant notification alerts.
* Formal, store-aligned durable medium acknowledgements with customizable return instructions, return address blocks, and cryptographic audit anchors.
* Immutable CSV export for legal compliance audits.
* Designed under and by ASAI - Affinity Smart Ai. Patrick Matthews.
* Maintenance policy notice: Software provided as-is without direct support; updates are general and reflected in the changelog.

== Upgrade Notice ==

= 1.1.0 =
* Added live 14-day Article 13(1) CRD statutory refund countdown monitor, overdue and impending (72h) deadline alerts, and global WooCommerce admin deadline notices.
* Hardened Article 11a(1) CRD continuous availability for traveling EU/EEA residents and VPN users: Geo-Targeting remains OFF by default, checks guest and account WooCommerce billing/shipping countries before IP geolocation, and never blocks direct access to `/withdrawal/` or magic links.
* Hardened Article 11a(3) CRD anti-delay deadline protection: Step 1 guest initiation timestamps are preserved across magic-link email verification so mail server delays near midnight on Day 14 never forfeit timely status, with one-click pre-filled instant manual declaration available on Step 1 and the verification-link screen.
* Added public developer extensibility actions and filters (`asai_wd_loaded`, `asai_wd_request_resolved`, `asai_wd_order_line_item`, `asai_wd_admin_tabs`, `asai_wd_request_row_actions`, `asai_wd_settings_sections`, `asai_wd_frontend_route`, and CSV export hooks) for ERP, carrier RMA, and Pro automation integrations.
* Added search, date-range, and deadline filtering to the Statutory Declarations Vault and sanitized CSV compliance export.
* Tested and verified up to WordPress 7.2.

= 1.0.0 =
First production release. Ensure your store runs PHP 8.1+ and WooCommerce 8.2+.
