# CloudFolio

CloudFolio is a workspace-based social media management application built with Laravel 12, Blade, Sanctum and Spatie Laravel Permission.

## Local setup

Use PHP 8.2 or newer with GD, PDO SQLite and Composer. From the project root on a fresh checkout, run

```bash
composer install
npm ci
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `SOCIALBOOST_ADMIN_EMAIL` and a unique `SOCIALBOOST_ADMIN_PASSWORD` in the local `.env` before seeding. Use a fresh admin email. Seeding refuses to promote an existing customer account. Keep the environment file private.

SQLite is the default. To use MySQL instead, configure the database connection in `.env` before migrating.

```bash
php artisan migrate --seed
php artisan test
npm run serve
```

Visit [admin login](http://127.0.0.1:8000/admin/login) and sign in with the seeded credentials. The Blade pages run without a frontend build.

## Customer access

Choose Personal or Café and select a plan at [registration](http://127.0.0.1:8000/register). Enter an optional promo code and use Check code to preview the first period. Existing customers can [sign in](http://127.0.0.1:8000/login) to manage their [dashboard](http://127.0.0.1:8000/dashboard).

- Personal accounts have Portfolio, Profile Settings and My QR. Projects can include photos and links.
- Café accounts have My Shop, Profile and My QR. Menu items keep their original price and currency when preferences change.
- Pages start private. Publish in the profile editor to share the page and its current items. Switching categories hides the old page and keeps its content for later.
- Published portfolios and shops use `/username`. Existing `/p/{public_id}` links redirect while the original page is visible.
- My QR downloads a PNG for the current page. Generate it on the deployed site before printing. Localhost links only work on the host computer.
- Personal and café dashboards include **Visiting Card**. Preview the card, choose its template, and download a QR code once the portfolio or café menu is published. Personal accounts can also create, edit, and publish wiki entries. The web dashboard and mobile app use the same content and settings.

### Profile views

Open **Profile views** in the web dashboard or under **Page → Profile views** in Flutter. Each category has its own 30-day totals and recent named visitors. Signed-in visitors appear by name and username only when they enable visit sharing. Other visits contribute to the anonymous count. Turning sharing off anonymizes earlier visits.

Repeated visits from the same signed-in account or anonymous browser session are counted at most once per 30 minutes per page. Owner previews are excluded. The profile views feature stores no IP addresses or browser fingerprints. The Laravel scheduler prunes visits older than 30 days.

### Language and shop currency

[Admin settings](http://127.0.0.1:8000/admin/settings) set defaults for the customer interface and new shop items. Each customer can override or restore these defaults in [Profile](http://127.0.0.1:8000/dashboard/profile). Under Public profile language, customers can choose a separate language for each portfolio or shop, or keep Same as dashboard. Template previews use the public language too. The customer interface supports English, Spanish, French, German and Italian. Admin tools remain in English. Customer content and imported template text are preserved.

Shop owners enter a price and currency per item. Supported currencies are EUR, GBP, USD, CHF, PLN, CZK, DKK, NOK, SEK and RON. Existing prices remain in EUR after migration. No exchange rates are applied. Subscriptions, promo quotes and templates use EUR. Run `php artisan migrate` after deployment.

### Account recovery and email verification

Sign in with an email address or username. New customers can choose a username or receive an automatically generated one. Existing accounts keep their access and receive a username of the form `member<ID>`. Customers can see it in Profile Settings. Use [Forgot username](http://127.0.0.1:8000/forgot-username) or [Forgot password](http://127.0.0.1:8000/forgot-password) with the registered email address.

Admins with customer management permission can open [Customers awaiting verification](http://127.0.0.1:8000/admin/customers?status=pending), choose Details and select Verify email manually after confirming email ownership. This invalidates the OTP and records the administrator, email and time in the customer history. Suspended accounts must be reactivated separately.

New email and social registrations must complete the local six-digit image CAPTCHA, then enter the six-digit code emailed to them while signed in to the same account. CAPTCHA challenges and email codes expire after 10 minutes. Five incorrect guesses invalidate the code. Resending replaces the previous code. Password reset links expire after 60 minutes.

Admins with `settings.manage` can upload a square PNG or JPEG under [Settings](http://127.0.0.1:8000/admin/settings). Browser tabs and account emails use this image, falling back to `public/cloudfolio-icon.png`. Download the current logo there to set the sender photo in the sending mailbox settings.

The local `MAIL_MAILER=log` setting writes emails to `storage/logs/laravel.log`. Treat that file as private. For delivery to inboxes, configure the SMTP mailer and sender in `.env` and set `APP_URL` to the application's actual origin. Run `php artisan config:clear` after changing local settings.

### Social registration

Google and Facebook buttons are hidden by default. Set `SHOW_SOCIAL_LOGIN=true` to show configured providers on login and registration. This setting only controls button visibility. Existing OAuth routes remain available to configured providers. Both use Laravel Socialite. Set `APP_URL` to the exact origin used in your browser. For each provider, configure the corresponding client ID and secret in the local `.env` using the variable names in `.env.example`. Register the matching callback URL with the provider. The local defaults are

- Google uses `http://127.0.0.1:8000/auth/google/callback` with `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
- Facebook uses `http://127.0.0.1:8000/auth/facebook/callback` with `FACEBOOK_CLIENT_ID` and `FACEBOOK_CLIENT_SECRET`.

For deployment use the HTTPS origin and matching redirect URIs. Run `php artisan config:clear` after changing local settings. Unconfigured providers remain disabled. A new social identity must finish registration within 15 minutes. Existing customers must use their original sign-in method. Accounts never link automatically by email.

## Page templates

[Templates](http://127.0.0.1:8000/dashboard/templates) shows every available design to both Personal and Café customers. They can preview, request and apply any design without changing account category. Admin-hidden designs remain accessible to approved owners. Preview uses the customer's content without publishing it. Applying a design updates the public page without changing its address or QR. Personal starts with Studio and Café with Garden.

[Template management](http://127.0.0.1:8000/admin/templates) requires the settings management permission. Admins can create combinations of the built-in layouts and palettes, edit EUR prices, hide templates and review requests. Choose Delete template and confirm to permanently remove an unused template and its uploaded files. Defaults, assigned designs, saved customer customizations and templates with order history are protected. Hide a non-default design to stop offering it to new customers. The price is a one-time amount independent of subscription plans. Confirm payment separately before approving a request. Approval unlocks the design for the account and the customer chooses when to apply it.

### Import a project ZIP

Open [Import project template](http://127.0.0.1:8000/admin/templates/import) with settings management access. Upload a static HTML/CSS ZIP up to 5 MB, choose Personal or Café, and enter a unique name and one-time EUR price. Check the preview and change availability to publish. The server requires PHP ZIP and DOM. Back up the private storage directory along with the database.

Use [the example ZIP](http://127.0.0.1:8000/atelier-template.zip) or its source in `resources/template-example`. Include one UTF-8 `index.html` at the root or in a project folder. Use linked local stylesheets, local images and fonts. The importer allows up to 300 entries, 16 MB expanded, 512 KB HTML and 1 MB CSS. Use ordinary stylesheet links instead of CSS imports. The sandboxed page supports static HTML. Scripts, server-side code, forms, external asset URLs and embedded pages are excluded.

Place `{{name}}`, `{{headline}}`, `{{location}}` and `{{bio}}` in text and `{{website}}` in a link href. Add `data-sb-repeat="items"` to one element to repeat it for each portfolio project or menu item. Use `{{item.title}}`, `{{item.description}}`, `{{item.price}}`, `src="{{item.image}}"` and `href="{{item.url}}"` inside that element. Without placeholders the content stays static.

### Free defaults

[Preview Paper Portfolio](http://127.0.0.1:8000/templates/paper) is the free default for personal profiles. Café Sol is the free café default. Back up the database before migrating existing installations. The migration reassigns all pages by category, removes other designs from both catalogs, withdraws pending requests and retains records needed for order history or saved designs. The sample identity and photos are limited to the demo. Personal pages use profile fields and one case study per project. Choose Edit from the catalog or customer preview to change text and photos on the rendered page. Settings opens detailed controls for section order, visibility, colors, typography and case studies. Preview shows the draft. Save changes updates the published page when Paper Portfolio is active. The separate Customize portfolio form remains available. Enter one item per line and separate headings from descriptions with a vertical bar.

### Optional video layout

Admins can create a template using the Kinetic layout to enable video playback. In Profile Settings upload a video or animated GIF up to 5 seconds and 5,000,000 bytes. Supported extensions are MP4, MOV, M4V, 3GP, 3G2, GIF, WebM, MKV, AVI, WMV, FLV, OGV, MPG, MPEG, TS, MTS and M2TS. Input dimensions must be at most 4096 pixels per side. FFmpeg converts decodable clips to H.264 MP4 for browser playback. Uploads use private local storage. Public playback requires a published page with Kinetic applied. Removing a video restores the bundled animation. Reduced-motion preferences disable autoplay.

Run `npm ci` to install the local FFmpeg and FFprobe binaries. For deployment, use maintained system binaries with libx264 and AAC support and set `FFMPEG_PATH` and `FFPROBE_PATH` in `.env`. PHP needs process execution enabled. For local development, `npm run serve` raises the PHP upload ceiling on port 8000. Set PHP upload and request limits to at least 6 MB and 8 MB respectively on deployment.

## Subscription plans

Customers use [Plans](http://127.0.0.1:8000/dashboard/plans) to compare plans and request or withdraw a change. The original workspace owned by the account holds its subscription across categories. Free selections activate immediately. Paid selections create a pending request and give Free access until approval. The default limits per page are 5 items on Free, 50 on Pro and unlimited on Business.

Staff with subscription management permission can [manage plans](http://127.0.0.1:8000/admin/plans) and review requests. Staff with customer access can also assign a plan from customer details if they have subscription management permission. Approval or direct assignment activates the plan immediately. Prices are informational. No payment collection, automatic renewal, trials or invoicing runs in this manual workflow.

### Promo codes

[Manage promo codes](http://127.0.0.1:8000/admin/promos) with subscription management permission. Choose a whole percentage or a fixed euro discount, eligible plans, optional dates and redemption limits. Codes are case-insensitive. Leaving the plan selection empty includes all paid plans.

Customers can apply one code on the Plans page to preview the first billing period. The discount cannot exceed the plan price. Admins can also enter a code when directly assigning a plan. For individually created promos, requests do not reserve uses. Activation checks eligibility again and records the redemption with the original price and discount on the subscription. Withdrawn or declined requests do not consume a use. Templates are excluded.

[Generate a batch](http://127.0.0.1:8000/admin/promos/bulk) for 1 to 1,000 unique codes with common discount settings and an optional prefix. Each generated code is permanently limited to one redemption across all customers. A pending request reserves the code. Withdrawal or decline releases it. Open a batch from the promo list to download its CSV, which includes reserved and used codes with their current status.

### Payments (Stripe + PayPal)

Customers can pay for paid plans (recurring) and paid templates (one-time) with
Stripe Checkout or PayPal, on the web dashboard and in the Flutter app. Stripe
Checkout automatically offers Visa/Mastercard/Amex and, when enabled in the
Stripe dashboard, Apple Pay and Google Pay. PayPal offers PayPal balance and
card payments. If a gateway is not configured its pay buttons are hidden and
the manual request/admin-approval flow above remains as the fallback.

Promo codes discount only the first billing period: Stripe uses a one-time
`amount_off` coupon; PayPal uses a one-cycle TRIAL billing cycle at the
discounted price, then REGULAR cycles at full price. Renewals bill full price.
Webhooks are signature-verified and idempotent (payments dedupe on provider +
provider payment id). Activating a paid subscription cancels the previous
plan and, best effort, its provider billing.

Setup:

1. Create a Stripe account and a PayPal Business app
   (developer.paypal.com → Apps & Credentials; use Sandbox first).
2. Set the environment variables (never commit real secrets):

   ```dotenv
   STRIPE_KEY=pk_...
   STRIPE_SECRET=sk_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   PAYPAL_CLIENT_ID=...
   PAYPAL_SECRET=...
   PAYPAL_WEBHOOK_ID=...
   PAYPAL_MODE=sandbox
   # Optional, to reuse PayPal catalog objects instead of creating them:
   PAYPAL_PRODUCT_ID=
   PAYPAL_PLAN_PRO=
   PAYPAL_PLAN_BUSINESS=
   ```

   If the PayPal product/plan ids are blank they are created via the API on
   first checkout and the created ids are written to the Laravel log; pin
   them in `.env` afterwards. A configured plan id is only reused for
   checkouts without a promo code.
3. Run `php artisan migrate` (adds `template_orders.provider`,
   `provider_order_id` and `payments.template_order_id`).
4. Register webhooks pointing at your HTTPS origin:
   - Stripe dashboard → Developers → Webhooks → `POST https://<host>/webhooks/stripe`
     with events `checkout.session.completed`, `invoice.paid`,
     `customer.subscription.updated`, `customer.subscription.deleted`.
     Copy the signing secret into `STRIPE_WEBHOOK_SECRET`.
   - PayPal app → Webhooks → `POST https://<host>/webhooks/paypal`
     with events `BILLING.SUBSCRIPTION.ACTIVATED`, `PAYMENT.SALE.COMPLETED`,
     `BILLING.SUBSCRIPTION.CANCELLED`, `BILLING.SUBSCRIPTION.EXPIRED`,
     `BILLING.SUBSCRIPTION.SUSPENDED`, `CHECKOUT.ORDER.APPROVED`,
     `PAYMENT.CAPTURE.COMPLETED`. Copy the webhook id into `PAYPAL_WEBHOOK_ID`.
5. Sandbox test: Stripe test card `4242 4242 4242 4242` (any future expiry/CVC)
   and a PayPal sandbox buyer account. For local webhook testing use the
   Stripe CLI (`stripe listen --forward-to localhost:8000/webhooks/stripe`)
   or a tunnel for PayPal.
6. Go live: swap in live keys, set `PAYPAL_MODE=live`, register live
   webhooks, and clear config cache (`php artisan config:clear`).

API: `POST /api/v1/subscription/checkout/{plan}` and
`POST /api/v1/templates/{template}/checkout` with
`{"provider": "stripe"|"paypal", "promo_code": "..."}` return
`{"checkout_url": "..."}`. `GET /api/v1/subscription` and
`GET /api/v1/templates` include `gateways: {stripe, paypal}` booleans so
clients only show configured pay buttons.


## Flutter API

The [Android and iOS app](mobile/README.md) lives in `mobile/` and uses these endpoints.

Use `https://<your-cloudfolio-host>/api/v1` as the base URL. Send `Accept: application/json` and use `Content-Type: application/json` for JSON bodies. Store the token from login or registration in secure device storage. Attach `Authorization: Bearer <token>` to authenticated requests, including private media downloads. Logout revokes the token used for the request.

Paths below are relative to `/api/v1`.

### Account and workspace

| Method | Path | Request and response |
|---|---|---|
| GET | `/plans` | Public list of available plans with prices, currencies, billing intervals and item limits |
| GET | `/auth/captcha` | Returns a single-use `captcha_id` and a PNG data URL in `image` |
| POST | `/auth/register/promo` | Send `plan_id` and `promo_code`. Returns the original price, discount and total for registration |
| POST | `/auth/register` | Send `name`, `email`, `password`, `password_confirmation`, `plan_id`, `captcha_id` and six-digit string `captcha`. Optional fields are `category` (`personal` or `cafe`), `username`, `workspace_name`, `promo_code` and `quoted_minor` |
| POST | `/auth/login` | Send the email or username as `email`, plus `password` and optional `device_name`. Returns a token and `verification_required` |
| GET | `/auth/status` | Returns the signed-in user and `verification_required`, including for customers who still need to verify |
| POST | `/auth/verify` | Send the six-digit string `code` with the bearer token |
| POST | `/auth/verification-notification` | Resends the code for the signed-in account |
| POST | `/auth/forgot-password` | Send `email`. Returns an identical `202` response for known and unknown accounts |
| POST | `/auth/forgot-username` | Send `email`. Returns an identical `202` response for known and unknown accounts |
| POST | `/auth/reset-password` | Send `email`, the `token` from the reset link, `password`, and `password_confirmation`. Existing bearer tokens are revoked. The emailed link also opens the web reset form |
| POST | `/auth/logout` | Revokes the current bearer token |
| GET | `/me` | Returns the current verified user |
| GET | `/workspaces` | Returns accessible active workspaces and the caller's membership role in each `pivot` |
| GET | `/workspaces/{workspace}` | Returns workspace details |
| GET | `/dashboard?workspace_id={id}` | Returns counts and the current subscription. Omitting `workspace_id` uses the first accessible active workspace |
| GET | `/workspaces/{workspace}/social-accounts` | Lists paginated social account metadata already stored for the workspace |
| GET, POST | `/workspaces/{workspace}/drafts` | Lists drafts or creates one with `caption` and optional `title` |
| GET, PUT, DELETE | `/workspaces/{workspace}/drafts/{draft}` | Reads, edits or deletes a draft. Workspace owners and admins can write |

### Profile, menu and portfolio

| Method | Path | Request and response |
|---|---|---|
| GET, PUT | `/preferences` | Reads supported and default language and currency values. To update, send both `language` and `currency`. Use `null` to restore the site default |
| GET, PUT | `/page` | Reads or updates the current category's page. Send `display_name` and the desired `published` boolean. Optional fields are `headline`, `bio`, `location`, `website` and `public_language`. The response includes the public share link, private media URLs, a temporary `owner_preview_url` for published pages, and the username-based `wiki_title` for Personal pages |
| GET | `/page/visiting-card/qr.png` | Returns a PNG QR code for `/{username}/visitingcard` for a published portfolio or café menu. The link is returned as `visiting_card_url` on `/page` |
| GET, PUT | `/page/personal-templates`, `/page/personal-templates/{kind}` | Lists template options and selections. To save a selection, send `template` for kind `visiting-card` or `wiki`. Wiki templates are available to personal accounts |
| GET, POST | `/page/wiki` | Lists the owner's paginated wiki entries with excerpts or creates an entry with `title` and `content` |
| GET, PUT, DELETE | `/page/wiki/{entry}` | Reads, edits or deletes a wiki entry belonging to the signed-in Personal account |
| PUT | `/page/wiki/visibility` | Send a boolean `published` to publish or make the wiki private. Publishing makes all entries visible at `/{username}/wiki` |
| GET | `/page/views` | Returns 30-day totals in `summary`, named visits in `data`, the current `share_visits` setting and `has_more` for pagination |
| PUT | `/page/views/privacy` | Send a boolean `share_visits` to change whether visits disclose your name and username. Turning sharing off anonymizes prior visits |
| PUT | `/page/category` | Send `category` as `personal` or `cafe`. Switching keeps the previous category's content and unpublishes its page |
| GET | `/page/qr.png` | Returns the share QR as PNG |
| GET, POST, DELETE | `/page/video` | Reads a private MP4 with range support, uploads a multipart `video` field, or removes the clip |
| GET, POST | `/page/items` | Lists paginated projects or menu items, or creates one |
| GET, PUT, DELETE | `/page/items/{id}` | Reads, updates or deletes an item on the current page |
| GET | `/page/items/{id}/photo` | Returns the item's private photo |

Items require `title`. The `description` is optional. Personal items accept an optional HTTP(S) `url`. Café items require `price` as a decimal such as `"3.50"` and accept an optional `currency` code. If omitted, currency is retained on an existing item or defaults to the owner's shop preference for a new item. JSON responses use integer `price_minor` with the currency code.

Send new item photos as multipart `photo` fields. For multipart updates, send `POST` to the item or Paper endpoint with a form field `_method=PUT` so PHP can parse the upload. Send JSON updates using `PUT` directly.

### Templates and billing

| Method | Path | Request and response |
|---|---|---|
| GET | `/templates` | Returns the catalog, the active template ID, current order information and applicable actions |
| GET | `/templates/{template}/preview` | Returns private HTML rendered with the customer's current page |
| POST | `/templates/{template}` | Send `action` as `apply` or `request` and the displayed `price_minor`. Returns the updated page or a pending order |
| DELETE | `/templates/orders/{order}` | Withdraws a pending template order |
| GET, PUT | `/templates/{template}/paper` | Reads resolved design settings, saved overrides and private photo URLs, or replaces the editable settings. Send `intent: "preview"` for HTML without saving |
| GET | `/templates/{template}/paper/photos/{pageId}/{slot}` | Returns an uploaded Paper photo |
| GET | `/subscription` | Returns `current` and `pending` for the billing workspace |
| POST | `/subscription/promo` | Send `plan_id` and `promo_code`. Returns `original_price_minor`, `discount_minor`, `total_minor` and `currency` |
| POST | `/subscription/requests/{plan}` | Creates a plan-change request. For a promo, send `promo_code` and the quoted `total_minor` as `quoted_minor` |
| DELETE | `/subscription/requests/{subscription}` | Withdraws a pending plan-change request |

Paper updates accept `font`, `profile_qr`, `headings`, `colors`, `positions`, `hidden`, `content`, `fit`, `excluded` and `cases`. Use case-study item IDs as keys in `cases`. For photos, upload multipart fields named `about`, `future` or `contact`. To delete photos, send slot names in the `remove` array. Use the saved `overrides` as the starting point when editing to preserve inherited defaults. When displaying private preview HTML, fetch protected images and video using authenticated requests to the CloudFolio API origin. The public page URL can be shared or opened in a browser directly.

Paginated endpoints accept `page` and `per_page` (default 20, maximum 100). Items return `data`, `links` and `meta`. Drafts and social accounts return `data` with pagination fields at the top level. Newly created records return `201`. Deletes return `204` with an empty body. Validation errors return `422` with `message` and field-specific `errors`. A missing or revoked token returns `401`. A verified-only route returns `403` with code `email_verification_required` when the signed-in account still needs verification.

The Flutter API covers customer workflows. Staff approvals and Google/Facebook sign-in use the web interface. Social publishing and analytics ingestion require provider integrations. Live payments run through Stripe/PayPal as described above.

## Important implementation notes

- The API scopes workspace access to active memberships and checks the caller’s role for draft writes. Extend the same policy pattern to every workspace-owned resource.
- `social_tokens` uses Laravel's encrypted cast. Never expose token fields in API resources or logs.
- Social account connection, post publishing and analytics ingestion are represented by schema foundations only. Their live integrations require provider credentials, OAuth callback handlers and platform-specific app approvals.
- Stripe/PayPal payment webhooks are signature-verified and idempotent before changing subscription or template-order state.
- The admin panel is intentionally a small Blade foundation. Add pagination, validation, audit coverage, 2FA and stricter production authorization before launch.
- Use HTTPS in production. Set `APP_DEBUG=false`, a strong `APP_KEY`, secure cookies and a production mail provider.
- Consider a separate `workspace_id` scope and policies for every new customer-owned model. Never trust a workspace ID supplied by the client without checking membership.

## Recommended next modules

1. Workspace switching and member invitations.
2. Social OAuth adapters for Meta, Google/YouTube and TikTok.
3. Post media upload, scheduling and queued publishing.
4. Analytics ingestion and reporting.
5. Customer billing portal (cancel/change card) and invoicing.
