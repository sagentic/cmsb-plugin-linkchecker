# Link Checker Plugin - Changelog

\*\*\* December 16, 2026 - Version 1.04

BUG FIXES

-   Scans read each table 100 records at a time, and only the record number and the text fields, so a large table no longer runs the scheduled scan out of memory
-   Encrypted fields are skipped and never decrypted, which ends the "cannot decrypt" warnings in the Developer Log

\*\*\* December 11, 2026 - Version 1.03

CMS BUILDER 4.0 AND FIXES

-   Read-only pages (dashboard, lists, forms, help) are registered with `allowGetWithParams`, so links and bookmarks to them open again under CMS Builder 4.0 instead of showing its "Run this plugin action?" page. This also fixes the Dashboard link in notification emails
-   Actions that change something run only from a post with the CSRF token. Their links post (`data-method="post"`), and opening one as a plain link shows a confirm page first (Quick Scan, Clear Old Scans, Clear Results)
-   A link is reported broken only after it fails a GET as well as the HEAD, and a server error (5xx) or dropped connection gets one more try a few seconds later. A website that was down for a moment no longer shows as broken
-   A full scan marks problems from earlier scans as fixed when it no longer finds them, so a link that works again leaves the Dashboard on its own
-   The notification email lists the problem links found (up to 25), with the record each one is in
-   Fixed: daily scans ran every other day. The cron job found the last scan a second short of 24 hours old; the due check now allows an hour's slack
-   Works on CMS Builder 3.84 and 4.0

\*\*\* October 24, 2026 - Version 1.02

BUG FIXES

-   Scheduled scans and cleanup never ran from cron. They were registered below the plugin's command-line check, and `webadmin/cron.php` runs from the command line, so the jobs only appeared on the Background Tasks page. They are now registered before that check
-   Scheduled scan runs at a time unique to each site between 0:00 and 4:59 (cleanup an hour later), so sites on the same server don't all scan at once
-   Notification emails now send through the CMS mail settings (`sendMessage()`) instead of PHP `mail()`
-   Fixed a call to an undefined `getAdminEmail()` when no notification address is set
-   The base URL, email subject and Dashboard link no longer depend on HTTP_HOST, which doesn't exist under cron. They use the CMS Website URL and Admin URL settings
-   Both tasks create their tables first if they don't exist yet, and return a summary line for the Background Tasks log

CHANGED DEFAULTS (sites that saved their own settings keep them)

-   Scan Frequency: weekly (was daily)
-   Email Notifications: off (was on)

\*\*\* January 16, 2026 - Version 1.01

NEW FEATURES

-   Added "Check for 301/302 redirects" setting - optionally disable redirect reporting when not needed
-   Detailed recheck feedback - shows exactly what happened (now working, still broken, or removed from content)

BUG FIXES

-   Fixed CSRF token issue preventing recheck/ignore buttons from working
-   Fixed missing feedback messages after recheck and bulk actions
-   Fixed recheck/ignore buttons on Dashboard not functioning

UI IMPROVEMENTS

-   Added spacing between "Per Page" label and dropdown on History page

---

\*\*\* January 8, 2026 - Version 1.00 (Initial Release)

REQUIREMENTS: PHP 8.0+ and CMS Builder 3.78+

INITIAL FEATURES

-   Automatic detection of broken internal and external links
-   Image link validation (internal images)
-   Email link validation (mailto: format checking)
-   Phone link validation (tel: format checking)
-   Smart auto-ignore system for domains that block bots (403, 999 status codes)
-   Manual ignore list management (URLs and domains)
-   Scheduled scanning system (daily, weekly, monthly)
-   Email notifications with configurable options
-   Comprehensive admin dashboard with statistics
-   Scan results page with filtering and sorting
-   Direct "Edit Record" links for quick fixes
-   Mark as Fixed / Mark as Ignored functionality
-   Scan history tracking
-   Settings page with full configuration options
-   Help page with comprehensive documentation

ADMIN PAGES

-   Dashboard - Overview and quick actions
-   Run Scan - Manual scan execution
-   Scan Results - Detailed results with filtering
-   Settings - Full configuration interface
-   Scan History - Audit trail of scans
-   Help - Comprehensive documentation

SCAN OPTIONS

-   Configurable link types (internal, external, images, email, phone)
-   Table selection (all or specific tables)
-   Field type support (wysiwyg, textbox, textfield)
-   Pattern extraction for HTML links, images, and background images
-   Automatic table filtering to exclude system/utility tables

STATUS TYPES

-   `broken` - 404, 500, connection failed (requires fixing)
-   `warning` - 301/302 redirects (consider updating)
-   `invalid` - Malformed mailto: or tel: format (requires fixing)
-   `timeout` - Request timed out (investigate)
-   `ok` - Link working (not logged to save space)

FOR PROGRAMMERS

-   Namespace: LinkChecker
-   PSR-12 code standards
-   cURL-based HTTP checking with HEAD requests for performance
-   Configurable request timeout (default: 10s)
-   Log retention management (default: 90 days)
-   Automatic cleanup via daily cron
-   Cron jobs registered via addCronJob():
    -   "Link Checker - Scheduled Scan" (0 0 \* \* \*)
    -   "Link Checker - Cleanup Old Results" (0 1 \* \* \*)
-   Requires server cron configured to run /cmsb/cron.php

UI/ACCESSIBILITY

-   Bootstrap 3/4 compatible UI
-   FontAwesome 7+ icon support
-   WCAG 2.1 AA accessibility compliance
-   Multi-language support via t() function

---
