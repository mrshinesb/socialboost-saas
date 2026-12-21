# SocialBoost

SocialBoost is a workspace-based social media management application built with Laravel 12, Blade, Sanctum and Spatie Laravel Permission.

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

### Language and shop currency

[Admin settings](http://127.0.0.1:8000/admin/settings) set defaults for the customer interface and new shop items. Each customer can override or restore these defaults in [Profile](http://127.0.0.1:8000/dashboard/profile). Under Public profile language, customers can choose a separate language for each portfolio or shop, or keep Same as dashboard. Template previews use the public language too. The customer interface supports English, Spanish, French, German and Italian. Admin tools remain in English. Customer content and imported template text are preserved.

Shop owners enter a price and currency per item. Supported currencies are EUR, GBP, USD, CHF, PLN, CZK, DKK, NOK, SEK and RON. Existing prices remain in EUR after migration. No exchange rates are applied. Subscriptions, promo quotes and templates use EUR. Run `php artisan migrate` after deployment.

### Account recovery and email verification

Sign in with an email address or username. New customers can choose a username or receive an automatically generated one. Existing accounts keep their access and receive a username of the form `member<ID>`. Customers can see it in Profile Settings. Use [Forgot username](http://127.0.0.1:8000/forgot-username) or [Forgot password](http://127.0.0.1:8000/forgot-password) with the registered email address.

Admins with customer management permission can open [Customers awaiting verification](http://127.0.0.1:8000/admin/customers?status=pending), choose Details and select Verify email manually after confirming email ownership. This invalidates the OTP and records the administrator, email and time in the customer history. Suspended accounts must be reactivated separately.

New email and social registrations must complete the local six-digit image CAPTCHA, then enter the six-digit code emailed to them while signed in to the same account. CAPTCHA challenges and email codes expire after 10 minutes. Five incorrect guesses invalidate the code. Resending replaces the previous code. Password reset links expire after 60 minutes.

Admins with `settings.manage` can upload a square PNG or JPEG under [Settings](http://127.0.0.1:8000/admin/settings). Browser tabs and account emails use this image, falling back to `public/socialboost.png`. Download the current logo there to set the sender photo in the sending mailbox settings.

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

### Kinetic motion portfolio

[Preview Paper Portfolio](http://127.0.0.1:8000/templates/paper) is a €12 one-time template. The migration adds the design and editor storage. Admins can set the price and availability under Templates, then customize the sample and design defaults. Customers request access, receive approval after separate payment confirmation, then customize and apply the template. The sample identity and photos are limited to the demo. Personal pages use profile fields and one case study per project. After unlocking Paper Portfolio, choose Edit from the catalog or customer preview to change text and photos on the rendered page. Settings opens detailed controls for section order, visibility, colors, typography and case studies. Preview shows the draft. Save changes updates the published page when Paper Portfolio is active. The separate Customize portfolio form remains available. Enter one item per line and separate headings from descriptions with a vertical bar.

[Preview Kinetic](http://127.0.0.1:8000/templates/kinetic) with sample content. Kinetic is a €30 one-time template. Apply it from Templates after approval. In Profile Settings upload a video or animated GIF up to 5 seconds and 5,000,000 bytes. Supported extensions are MP4, MOV, M4V, 3GP, 3G2, GIF, WebM, MKV, AVI, WMV, FLV, OGV, MPG, MPEG, TS, MTS and M2TS. Input dimensions must be at most 4096 pixels per side. FFmpeg converts decodable clips to H.264 MP4 for browser playback. Uploads use private local storage. Public playback requires a published page with Kinetic applied. Removing a video restores the bundled animation. Reduced-motion preferences disable autoplay.

Run `npm ci` to install the local FFmpeg and FFprobe binaries. For deployment, use maintained system binaries with libx264 and AAC support and set `FFMPEG_PATH` and `FFPROBE_PATH` in `.env`. PHP needs process execution enabled. For local development, `npm run serve` raises the PHP upload ceiling on port 8000. Set PHP upload and request limits to at least 6 MB and 8 MB respectively on deployment.

## Subscription plans

Customers use [Plans](http://127.0.0.1:8000/dashboard/plans) to compare plans and request or withdraw a change. The original workspace owned by the account holds its subscription across categories. Free selections activate immediately. Paid selections create a pending request and give Free access until approval. The default limits per page are 5 items on Free, 50 on Pro and unlimited on Business.

Staff with subscription management permission can [manage plans](http://127.0.0.1:8000/admin/plans) and review requests. Staff with customer access can also assign a plan from customer details if they have subscription management permission. Approval or direct assignment activates the plan immediately. Prices are informational. No payment collection, automatic renewal, trials or invoicing runs in this manual workflow.

### Promo codes

[Manage promo codes](http://127.0.0.1:8000/admin/promos) with subscription management permission. Choose a whole percentage or a fixed euro discount, eligible plans, optional dates and redemption limits. Codes are case-insensitive. Leaving the plan selection empty includes all paid plans.

Customers can apply one code on the Plans page to preview the first billing period. The discount cannot exceed the plan price. Admins can also enter a code when directly assigning a plan. For individually created promos, requests do not reserve uses. Activation checks eligibility again and records the redemption with the original price and discount on the subscription. Withdrawn or declined requests do not consume a use. Templates are excluded.

[Generate a batch](http://127.0.0.1:8000/admin/promos/bulk) for 1 to 1,000 unique codes with common discount settings and an optional prefix. Each generated code is permanently limited to one redemption across all customers. A pending request reserves the code. Withdrawal or decline releases it. Open a batch from the promo list to download its CSV, which includes reserved and used codes with their current status.

## Initial API

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/plans` | List available plans and IDs |
| GET | `/api/v1/auth/captcha` | Fetch a single-use `captcha_id` and a PNG data URL in `image` |
| POST | `/api/v1/auth/register` | Include `plan_id`, `captcha_id` and the six digits as a `captcha` string. Optional fields include `username` and `promo_code` |
| POST | `/api/v1/auth/verification-notification` | Resend the code with the registration bearer token |
| POST | `/api/v1/auth/verify` | Send `code` as a six-digit string with the registration bearer token |
| POST | `/api/v1/auth/login` | Issue Sanctum token |
| POST | `/api/v1/auth/logout` | Revoke current token |
| GET | `/api/v1/me` | Current customer |
| GET | `/api/v1/workspaces` | List accessible workspaces |
| GET | `/api/v1/workspaces/{workspace}` | Workspace details |
| GET | `/api/v1/dashboard?workspace_id={id}` | Workspace dashboard summary |

Pass the token as `Authorization: Bearer YOUR_TOKEN` and `Accept: application/json`.

## Important implementation notes

- Workspace ownership and membership are enforced in the starter API through membership checks. Extend the same policy pattern to every workspace-owned resource.
- `social_tokens` uses Laravel's encrypted cast. Never expose token fields in API resources or logs.
- Social account connection, post publishing, analytics ingestion, Stripe and PayPal are represented by schema foundations only. Their live integrations require provider credentials, OAuth callback handlers, webhook verification and platform-specific app approvals.
- Payment webhooks must be signature-verified and idempotent before changing subscription state.
- The admin panel is intentionally a small Blade foundation. Add pagination, validation, audit coverage, 2FA and stricter production authorization before launch.
- Use HTTPS in production. Set `APP_DEBUG=false`, a strong `APP_KEY`, secure cookies and a production mail provider.
- Consider a separate `workspace_id` scope and policies for every new customer-owned model. Never trust a workspace ID supplied by the client without checking membership.

## Recommended next modules

1. Workspace switching and member invitations.
2. Social OAuth adapters for Meta, Google/YouTube and TikTok.
3. Post media upload, scheduling and queued publishing.
4. Stripe and PayPal checkout/webhook adapters.
5. Analytics ingestion and reporting.
6. Provider-backed subscription renewals and invoicing.
