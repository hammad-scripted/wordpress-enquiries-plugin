# Smart Enquiries: WordPress lead-capture plugin + demo clinic site

A custom WordPress plugin for service businesses (clinics, salons, agencies, coaches) that turns website
visitors into call-back requests, plus a demo site built with the block editor:
**Bloom Physio Clinic**.

**Stack:** WordPress 6.5+ · PHP 8.1+ · Block editor (block.json, server-side rendered block) ·
REST API · Twenty Twenty-Four (block theme) · Docker · GitHub Actions

![Home page](docs/screenshots/home.png)

## What the plugin does

- **Enquiry form as a block and a shortcode.** Drop the *Enquiry form* block into any page, or use
  `[smart_enquiry_form heading="Book now"]` in classic themes and page builders. Heading, intro and
  button text are editable in the block sidebar.
- **Works without JavaScript and with page caching.** The form posts to `admin-post.php`; on errors the
  visitor gets their input back with a message under each field.
- **Spam protection without CAPTCHAs:** a hidden honeypot, a signed "form loaded at" timestamp that drops
  bot-speed submissions, and a per-visitor hourly rate limit (IPs are hashed, never stored).
- **Email alert** to the clinic on every enquiry, with *Reply-To* set to the customer.
- **Dashboard inbox** (*Enquiries* menu with a "new" badge): contact details with click-to-call,
  statuses *New / Contacted / Booked / Closed* with one-click row actions, status filter, search,
  and **CSV export** that neutralises spreadsheet formula injection.
- **Settings page:** notification email, services shown in the dropdown, thank-you message, rate limit.
- **REST API** for headless or app front ends:
  `POST /wp-json/smart-enquiries/v1/enquiries` (public) and `GET` (editors only, filter by `status`).
- **Developer hook:** `do_action( 'sme_enquiry_created', $id, $data )` to push leads to a CRM, WhatsApp or Google Sheets.
- **Secure by default:** nonces and capability checks on every action, all input sanitised, all output
  escaped, enquiries stored as a private post type (no public URLs), clean uninstall.

| Validation, keeping what the visitor typed | Success |
|---|---|
| ![Form errors](docs/screenshots/form-errors.png) | ![Form success](docs/screenshots/form-success.png) |

![Enquiries inbox](docs/screenshots/admin-inbox.png)

![Settings](docs/screenshots/admin-settings.png)

## Run it locally

```bash
docker compose up -d                      # WordPress on http://localhost:8080
# finish the 1-minute WordPress installer in the browser, then build the demo site:
docker compose exec wordpress php /demo/setup-demo.php /var/www/html
```

The demo script activates the plugin, creates the Home / Services / About / Contact pages with
blocks, sets the static front page, configures the plugin and adds a few sample enquiries.

To install the plugin on any site: zip the `smart-enquiries` folder and upload it under
*Plugins > Add New > Upload Plugin*.

## Tests

```bash
php tests/integration-test.php /path/to/wordpress
# or in Docker:
docker compose exec wordpress php /tests/integration-test.php /var/www/html
```

11 integration tests run inside a real WordPress install: storing and emailing a valid enquiry,
per-field validation, past dates, HTML/script stripping, honeypot, bot-speed and forged timestamps,
rate limiting, status rules, CSV formula neutralising, REST permissions, and form/block rendering.
CI lints all PHP and runs the suite against MySQL on every push.

```
SmartEnquiriesIntegrationTest
  PASS  a valid enquiry is stored with status "new" and the team is emailed
  PASS  invalid fields are rejected with a message per field
  PASS  dates in the past are rejected
  PASS  HTML and scripts are stripped from input
  PASS  bots filling the honeypot are silently dropped
  PASS  forms submitted faster than a human, or with a forged timestamp, are dropped
  PASS  each visitor is rate limited per hour
  PASS  status changes only accept known statuses
  PASS  CSV export neutralises spreadsheet formulas
  PASS  REST: public can create, only editors can list
  PASS  the form renders with nonce, honeypot and configured services

Tests run: 11, Failures: 0
```

## Plugin structure

```
smart-enquiries/
├── smart-enquiries.php              bootstrap and hooks
├── uninstall.php                    removes settings and enquiries on delete
├── blocks/enquiry-form/             block.json + editor script (no build step)
├── assets/form.css                  form styles, inherits theme colours and fonts
└── includes/
    ├── class-enquiry-repository.php private post type + meta storage
    ├── class-submission-handler.php validation, spam checks, rate limit, email
    ├── class-form-renderer.php      block + shortcode output
    ├── class-admin.php              inbox columns, statuses, filters, CSV export
    ├── class-settings.php           settings page (Settings API)
    └── class-rest-controller.php    REST endpoints
demo/setup-demo.php                  builds the demo clinic site
tests/integration-test.php           integration tests
```
