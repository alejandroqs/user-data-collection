# Operations

**Answers:** How backup, restore, scheduled work, Google Drive, email, and destructive administrative cleanup behave and fail.

**Read when:** Operating or changing backup, restore, WP-Cron, Drive, email, rotation, recovery, or Delete All Data behavior.

**Canonical sources:** `UDC_Backup`, `UDC_GDrive`, `UDC_Email_Sync`, `UDC_Activator`, and `UDC_Settings`.

**Update when:** A schedule, limit, file location, external integration, retry, rotation, restore rule, deletion path, or recovery behavior changes.

**Out of scope:** Legal conclusions and development-tool setup; use [Data, security, and privacy](data-security-privacy.md) and [Development and quality](development-and-quality.md).

This document records operational behavior visible in the source. Runtime execution, server configuration, WP-Cron delivery, Google APIs, mail delivery, and web-server access were not verified in this checkout.

## Local backup

`UDC_Backup` derives the directory from `wp_upload_dir()` and uses:

```text
wp-content/uploads/udc-backups/
```

`UDC_Backup::create_backup()` serializes all rows from the custom table to a timestamped JSON file. `rotate_backups()` sorts all `*.json` files in that directory by modification time and deletes the oldest files until five remain. The same class provides administrative actions for manual creation, restoring a named local file, and uploading a JSON file.

Restore is additive: insert_backup_data() validates the complete bounded document, checks each supplied positive id, and inserts missing rows in an InnoDB transaction. Version 1.7 snapshots explicitly include service type, care category, interface language, document version, and text evidence. A snapshot can contain both service types, with identical row keys. Identity/contact/location string limits are measured in Unicode characters, matching submission and database varchar lengths; evidence/metadata limits remain byte-based. Health answers accept 0/1/2; liability acceptance remains strictly 0/1. Piercing metadata and its structured evidence must agree. Tattoo records with evidence must have matching language/form version, an empty piercing category, liability acceptance and a valid tattoo document snapshot. Older tattoo rows with entirely empty evidence metadata remain accepted. Valid historical form/care versions are preserved rather than rewritten. Missing or extra keys, invalid service/category values, and mixtures of historical schema variants remain rejected.

The current reduced schema adds nullable `minor_declared` and omits address/city/postal code. Supported historical pre-1.7, pre-1.6 approval and zip_city formats remain recognized. Legacy approval values are validated and discarded; all retired address, city, zip and zip_city fields are discarded before insertion. Older records receive a NULL minority declaration. New snapshots retain explicit 0/1/NULL declarations. Unknown keys, invalid declaration types and mixed historical schemas remain rejected.

**Verified:** synthetic and isolated native upgrade/restore checks are recorded in [Development and quality](development-and-quality.md). Existing local JSON, Drive objects, sent email attachments and operator backups can still contain retired data. Inventory and dispose of those copies under a separately recorded retention decision; the database migration does not certify their erasure.

**Verified limitations:** protection files depend on web-server behavior. Backup creation bounds the full-table snapshot to 10,000 rows and 10 MiB, writes through a locked temporary file, and atomically renames it before rotation.


## Scheduled work

The activator requests these events:

| Event | Source | Intended interval |
| --- | --- | --- |
| `udc_daily_backup_action` | `UDC_Backup` | WordPress `daily` |
| `udc_weekly_gdrive_sync_action` | `UDC_GDrive` | `udc_weekly`, 604800 seconds |
| `udc_monthly_email_sync_action` | `UDC_Email_Sync` | `udc_monthly`, 2592000 seconds |

`UDC_Activator::activate()` registers the custom weekly and monthly schedules before requesting events and checks scheduling results. Deactivation attempts to clear matching timestamps, stopping each loop if an unscheduling call fails. WP-Cron delivery and runtime execution remain unverified.

WP-Cron is traffic- and configuration-dependent. A registered event is not proof that the task has run, ran on time, or succeeded.

## Google Drive

When enabled, `UDC_GDrive::sync_backups()` paginates a bounded Drive listing, uploads missing local JSON files with the exact `appProperties.udc_backup = 1` marker, and keeps marked files separate from unmarked strict legacy-name observations. Only marker-owned files are eligible for automatic rotation and deletion. An unmarked historical filename may suppress a duplicate upload but is never automatically deleted. HTTP status, JSON structure, required fields, ownership properties, and successful deletion responses are checked.

**Verified limitation:** Drive API behavior, permissions, pagination, and deletion were not executed against a real or isolated Drive environment.

## Email delivery

Administrators choose the email transport in the first section under **Settings → Advanced**, with its own Save Changes button. The `udc_mail_transport` option selects the route for manual and scheduled email backups and eligible submission diagnostic alerts. Missing or invalid values resolve to `mail`, so existing installations use the PHP route until an administrator selects the WordPress route.

- **PHP mail():** `UDC_Email_Sync::send_with_sender()` creates a fresh WordPress-bundled PHPMailer instance, selects its local `isMail()` transport, and does not call `wp_mail()`. Blank sender values use WordPress core's `wordpress@<network-home-host>` address with a leading `www.` removed, and the `WordPress` sender name. The `wp_mail_from` and `wp_mail_from_name` filters can change those defaults. Configured UDC sender overrides take precedence. The baseline does not use the site admin email. The backup JSON attachment is added to this message; a missing or unaddable expected attachment fails the send.
- **WordPress SMTP plugin:** the function calls `wp_mail()` once with temporary sender filters when sender overrides are set, then removes those filters in `finally`. WordPress and the site's configured mail integration decide how to route the message. Without an integration, WordPress may use its native mail transport. User Data Collection stores no SMTP host, password, or API key.

There is no fallback or retry through the other route when sending fails. For either route, a successful send call means the selected mailer accepted the message for processing; it does not establish inbox delivery. Mailbox retention, forwarding, provider access, server mail configuration, and delivery remain outside the plugin.

## Submission diagnostics

`UDC_Shortcode::save_submission()` sends fixed event codes and the `tattoo` or `piercing` form identifier to PHP `error_log()`. The destination is PHP's configured error log; when WordPress debug logging is enabled, this may be the configured WordPress debug log. The exact file and retention are controlled by the site's PHP/WordPress configuration. Successful insert events are logged only when `WP_DEBUG` is enabled. Log messages contain no submitted values or database error details.

The Advanced settings form resolves the diagnostic destination, sender address and sender name from the corresponding Email Backups settings while each diagnostic value is absent. The destination uses the backup UI's `admin_email` fallback; absent sender values inherit the backup sender values, which default to blank and therefore leave WordPress mail defaults in effect. Once saved, a diagnostic value overrides its backup counterpart, including an explicitly saved blank. The diagnostics enable option defaults off. Display and delivery use the same resolved values, and saving either settings form does not update the other form's options.

Only insertion failures and internal submission-limit mechanism failures are eligible for diagnostic email, and only when email is enabled and the resolved destination is valid. Alerts include a localized description, a localized human-readable Tattoo/Piercing label and the same stable event code as the local log; local logs retain the fixed tattoo or piercing identifier. They have no attachments and use the transport selected in [Email delivery](#email-delivery). Attempts are throttled site-wide to one per 15 minutes with a separate transient; the claim is written before sending, and a failed transient write skips the attempt. WordPress transient operations do not provide an atomic lock across concurrent requests, so overlapping requests may both pass the check. Mail acceptance and inbox delivery are distinct; see [Email delivery](#email-delivery). A false return or thrown mail error is logged locally with a fixed code and does not change the submission result or cause another alert.

## Delete All Data

The administrative `UDC_Settings::ajax_delete_all_data()` action checks capability and nonce, deletes local JSON files, deletes all rows from the custom table, and removes the five guardian-template selections and the listed Drive, email, transport, design, status, and retired piercing website/review-link options (legacy cleanup only). It does not remove Drive objects, sent email attachments, or other external copies. It also does not unschedule events or remove every possible WordPress metadata item.

**Verified limitation:** local file deletion uses suppressed, unchecked unlink results, and the database deletion result is not checked before the handler returns success. The response is not proof that local deletion completed. Track remediation as DELETE-01 in [Pending work](backlog.md).

## No-verification commands

No WP-CLI or `wp-env` command is presented as an executed run here. The repository does not contain a versioned `.wp-env.json`, and the `@wordpress/env` dependency is not fixed in the package metadata. Any future command such as `npx wp-env start` or `npx wp-env run cli wp ...` must be treated as **No verification** until it is actually run in an authorized environment.
