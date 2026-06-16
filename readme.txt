=== Mail Inspector ===
Contributors: a4ashishjangid
Donate link: https://github.com/a4ashishjangid
Tags: smtp, email logs, mail logs, gmail smtp, amazon ses, brevo, wp mail smtp, email delivery, email monitoring, woocommerce email, dkim, dmarc, spf
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SMTP, Email Logs, Gmail SMTP, Amazon SES, Brevo SMTP, Email Health Scanner, SPF, DKIM, DMARC Monitoring, and WordPress Email Troubleshooting.

== Description ==

Mail Inspector is a powerful SMTP, Email Logs, and Email Deliverability Scanner plugin that helps identify why WordPress emails fail, go to spam, or never arrive.

Configure Gmail SMTP, Amazon SES, Brevo SMTP, or Custom SMTP, monitor email activity with detailed logs, test SMTP connections, scan SPF, DKIM, and DMARC records, and troubleshoot delivery problems using a powerful Email Health Dashboard.

Whether you're running WooCommerce, Contact Form 7, WPForms, Gravity Forms, Fluent Forms, or a custom WordPress site, Mail Inspector gives you the tools to monitor, diagnose, and improve email delivery.

### Perfect For

* WooCommerce stores not sending order emails
* Contact forms not delivering messages
* Gmail SMTP troubleshooting
* Amazon SES setup verification
* Brevo SMTP configuration
* Diagnosing SMTP authentication failures
* Finding why emails go to spam
* Monitoring WordPress email delivery
* Tracking failed emails
* Improving email deliverability

### Why Mail Inspector?

Most SMTP plugins focus on sending emails.

Mail Inspector focuses on diagnosing email problems.

✔ SMTP Connection Testing

✔ Email Health Score

✔ SPF, DKIM & DMARC Scanner

✔ Failure Reason Analysis

✔ Email Source Detection

✔ Email Retry Queue

✔ WooCommerce Email Diagnostics

✔ Detailed Email Logs

✔ Site Health Integration

✔ SMTP Presets

== Features ==

=== SMTP Configuration ===

Configure and send emails using:

* PHP Mail
* Custom SMTP
* Gmail SMTP (App Passwords)
* Brevo SMTP
* Amazon SES SMTP

=== Email Logs ===

Track all outgoing emails with:

* Recipient
* Subject
* Status
* Mailer Used
* Delivery Time
* Error Details
* Source Plugin Detection

Features include:

* Search Logs
* Filter Logs
* Resend Emails
* Export Logs
* View Debug Information

=== SMTP Connection Tester ===

Verify your SMTP setup before sending emails.

Checks include:

* DNS Resolution
* SMTP Host Validation
* Socket Connectivity
* Port Availability
* TLS/SSL Negotiation
* Authentication Testing

Includes detailed debug logs and execution timing.

=== Failure Reason Analyzer ===

Translates complex SMTP errors into simple explanations.

Examples:

* Invalid SMTP Credentials
* SMTP Authentication Failure
* Blocked SMTP Ports
* DNS Resolution Issues
* SSL Certificate Problems
* Connection Timeouts

Each issue includes actionable recommendations.

=== Email Health Scanner ===

Analyze your domain's email configuration.

Checks:

* SPF Records
* DKIM Records
* DMARC Records
* MX Records
* SSL Status
* SMTP Configuration
* Mail Success Rate
* Recent Failures

=== Email Health Score ===

Get a real-time Email Health Score from 0–100.

The score is calculated using:

* SMTP Status
* SPF Configuration
* DKIM Configuration
* DMARC Configuration
* SSL Validation
* Email Success Rate

Receive detailed recommendations to improve deliverability.

=== Email Source Detection ===

Identify which plugin or theme generated an email.

Supported detections include:

* WooCommerce
* Contact Form 7
* WPForms
* Gravity Forms
* Fluent Forms
* WordPress Core
* Themes
* Custom Plugins

=== Email Retry Queue ===

Automatically retry failed emails.

Features:

* Manual Retry
* Automatic Retry
* Retry History
* Retry Scheduling
* Exponential Backoff Protection

=== WooCommerce Email Diagnostics ===

Detect issues with WooCommerce transactional emails.

Checks:

* New Order Emails
* Processing Order Emails
* Completed Order Emails
* Customer Invoice Emails

Quick links to WooCommerce email settings included.

=== WordPress Site Health Integration ===

Adds custom Site Health checks for:

* SMTP Configuration
* SPF Records
* DKIM Records
* DMARC Records
* Failed Email Detection
* Deliverability Recommendations

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/mail-inspector/` directory, or install the plugin through the WordPress Plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to **Mail Inspector** from the WordPress admin menu.
4. Configure your preferred SMTP provider.
5. Run the SMTP Connection Tester.
6. Review your Email Health Score and recommendations.

== Frequently Asked Questions ==

= Does Mail Inspector replace wp_mail()? =

Mail Inspector integrates with WordPress email delivery and allows emails to be routed through your configured SMTP provider while providing advanced monitoring, diagnostics, and logging.

= Can I use Gmail SMTP? =

Yes. Mail Inspector supports Gmail SMTP using App Password authentication.

= Does it work with WooCommerce? =

Yes. Mail Inspector includes WooCommerce email diagnostics, logging, and transactional email monitoring.

= Does it work with Contact Form 7 and WPForms? =

Yes. Mail Inspector logs and monitors emails generated by popular contact form plugins and can help diagnose delivery issues.

= Can I see why emails failed? =

Yes. The Failure Reason Analyzer translates technical SMTP errors into easy-to-understand explanations and recommendations.

= Does the plugin store email logs? =

Yes. Detailed email logs are stored and can be searched, filtered, exported, and resent.

= Are SMTP credentials stored securely? =

Yes. Sensitive credentials are encrypted before being stored in the WordPress database.

= Does the plugin check SPF, DKIM, and DMARC records? =

Yes. The Email Health Scanner validates SPF, DKIM, DMARC, MX, and other email-related DNS records.

== Screenshots ==

1. Dashboard Overview with Email Health Score and critical alerts.
2. SMTP Settings with Gmail, Brevo, Amazon SES, and Custom SMTP presets.
3. SMTP Connection Tester with detailed debugging information.
4. Email Logs Viewer with search, filters, export, and retry actions.
5. Email Health Scanner showing SPF, DKIM, DMARC, and MX validation.
6. Failure Reason Analyzer with troubleshooting recommendations.
7. WooCommerce Email Diagnostics dashboard.
8. WordPress Site Health integration.

== Support ==

GitHub Repository:
https://github.com/a4ashishjangid/mail-inspector

Issue Tracker:
https://github.com/a4ashishjangid/mail-inspector/issues

Feature Requests:
https://github.com/a4ashishjangid/mail-inspector/issues

Contact:
[a4ashishjangid@gmail.com](mailto:a4ashishjangid@gmail.com)

Before opening an issue, please include:

* WordPress version
* PHP version
* Mail Inspector version
* Active mailer
* Error message or debug log
* Steps to reproduce

== Privacy ==

Mail Inspector stores email log data locally in your WordPress database to provide diagnostics, monitoring, and troubleshooting features.

The plugin does not send diagnostic data to external servers.

Administrators are responsible for ensuring compliance with local privacy regulations when storing email logs.

== Changelog ==

= 1.0.0 =

* Initial public release.
* SMTP support for PHP Mail, Custom SMTP, Gmail SMTP, Brevo SMTP, and Amazon SES SMTP.
* Detailed Email Logs with search, filters, export, and resend functionality.
* SMTP Connection Tester.
* Failure Reason Analyzer.
* Email Health Scanner.
* SPF, DKIM, DMARC, and MX validation.
* Email Health Score.
* Email Source Detection.
* Email Retry Queue.
* WooCommerce Email Diagnostics.
* WordPress Site Health integration.

== Upgrade Notice ==

= 1.0.0 =

Initial release of Mail Inspector.
