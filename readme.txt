=== Agency Care Portal ===
Tags: client portal, agency, care plan, approvals, white label
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A white-label client portal inside WordPress for agencies on monthly care plans: hours used, change requests with estimates, blog post approvals and a monthly report.

== Description ==

Agencies that sell monthly care plans (maintenance, SEO, content) spend a lot of time answering the same questions: how many hours are left, what did you do this month, can you change this, is my blog post ready. Agency Care Portal answers them inside the client's own WordPress dashboard.

What the client sees:

* Hours used this month, split by type of work, with the hours left and last month for comparison.
* Every task the agency logged, in plain words, with the time it took.
* Change requests. The client asks, the agency replies with a written estimate, and work starts only after the client approves it.
* Blog posts waiting for approval, each with an 8-point quality check: length, keyword in title and intro, meta description, subheadings, internal links, images and alt text, sentence length. Reads Yoast SEO or Rank Math fields when they are there.
* A white-label monthly report with hours by type of work, results, top searches, the work log, published posts and the plan for next month. Print it or save it as PDF.

What the agency gets:

* A quick "Log time" form, linked to a request when the work is part of one.
* "See it as your client": one click shows the portal exactly as the client sees it.
* Agency name, brand colour, plan hours, hourly rate and currency in Settings. Text on the brand colour switches between light and dark for contrast.
* Short emails when a request, an estimate or a content decision needs a reply. Can be turned off.
* A "Client (care plan)" role with editor rights plus the portal. Agency controls stay hidden from clients.
* A "Load sample data" button to show the portal to a prospect.

No outside services, no API keys and no tracking. Requests and work logs are private post types, so normal backups and exports include them.

== Installation ==

1. Upload the plugin zip in Plugins > Add New > Upload Plugin, then activate it.
2. Open Care plan > Settings and add your agency name, colour, the client name and the hours in the plan.
3. Give the client's login the "Client (care plan)" role, or keep their current role and they will not see the portal.
4. Log your first task on the "This month" screen. To look around first, use Settings > Load sample data.

== Frequently Asked Questions ==

= Does the client need a new login? =

No. The portal lives in the client's own WordPress admin. Give their user the "Client (care plan)" role.

= Where do the report results come from? =

You paste them from Search Console, GA4 or your call tracking in Settings, one line per figure. The plugin does not connect to Google, so there are no keys to manage.

= What happens to the data if I delete the plugin? =

Deleting the plugin from the Plugins screen removes its requests, work log, settings and the client role. Blog posts and users are left alone.

== Screenshots ==

1. This month: hours used by type of work, what is waiting for the client, and the work log.
2. Requests in the client view, with written estimates to approve.
3. Content approvals with the quality check.
4. The white-label monthly report.

== Changelog ==

= 1.0.0 =
* First release.
