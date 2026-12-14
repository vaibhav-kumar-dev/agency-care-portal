# Agency Care Portal

A white-label client portal inside WordPress for agencies that sell monthly care plans (maintenance, SEO, content).

Clients log in to their own site and see the hours used this month, every task done, estimates to approve, blog posts to approve and a monthly report with the agency's name and colour. No extra app, no outside service.

**[Try the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/vaibhav-kumar-dev/agency-care-portal/main/blueprint.json)** in WordPress Playground. It runs WordPress in your browser with sample data, nothing is installed and nothing is saved.

**[Watch the 100-second demo video](screenshots/agency-care-portal-demo.mp4)** (silent, with captions).

![Agency Care Portal](screenshots/cover.jpg)

## What the client sees

- **This month:** hours used, split by type of work (SEO, content, maintenance, design, support), the hours left and last month for comparison.
- **Work log:** every task in plain words, with the time it took.
- **Requests:** the client asks for a change, the agency replies with a written estimate, and work starts only after the client approves it.
- **Content approvals:** blog posts set to Pending Review show up with an 8-point quality check (length, keyword in title and intro, meta description, subheadings, internal links, images and alt text, sentence length). It reads Yoast SEO or Rank Math fields when they are there. The client approves for the next publishing slot, publishes now, or sends the post back with a note.
- **Monthly report:** hours by type of work, results, top searches, the work log, published posts and the plan for next month. Print it or save it as PDF and only the report is printed, in the agency's colours.

## What the agency gets

- A quick "Log time" form, linked to a request when the work is part of one.
- **See it as your client:** one click shows the portal exactly as the client sees it.
- Settings for agency name, website, brand colour, plan hours, hourly rate and currency. Text on the brand colour switches between light and dark for contrast.
- Short emails when a request, an estimate or a content decision needs a reply (can be turned off).
- A "Client (care plan)" role: editor rights plus the portal, without agency controls. Clients land on the portal after they log in.
- A dashboard widget and menu counts for anything waiting.
- A "Load sample data" button for demos to prospects.

## Screenshots

| This month (agency view) | Requests (client view) |
| --- | --- |
| ![This month](screenshots/overview-desktop.png) | ![Requests in the client view](screenshots/requests-client-view.png) |

| Content approvals | Monthly report |
| --- | --- |
| ![Content approvals with quality check](screenshots/approvals-desktop.png) | ![Monthly report](screenshots/report-desktop.png) |

| Phone | Phone |
| --- | --- |
| ![This month on a phone](screenshots/overview-phone.png) | ![Approvals on a phone](screenshots/approvals-phone.png) |

## How it is built

- Plain PHP for WordPress 6.4+ and PHP 7.4+. No build step, no Composer, no npm. One small JavaScript file with no dependencies.
- Requests and work logs are private custom post types, so normal backups, exports and migrations include them.
- Every action checks a nonce and a capability, cleans its input, escapes its output and redirects after the post, so a reload never repeats an action.
- Dates are stored and shown in the site's time zone.
- Accessible: real buttons and form labels, visible focus, states shown with text and icons (not colour alone), category colours checked for colour-vision deficiency, reduced motion respected.
- Works on phones and tablets.
- `uninstall.php` removes the plugin's own data when it is deleted. Blog posts and users are left alone.
- The font (Schibsted Grotesk) is bundled, so nothing loads from Google.

```
agency-care-portal.php     Plugin header and hooks
includes/
  class-settings.php       Agency, client and plan settings
  class-data.php           Post types, queries and formatting
  class-roles.php          Client role and capabilities
  class-actions.php        Form handlers (nonce, capability, sanitising)
  class-admin.php          Menu, header, meters, dashboard widget
  class-seo-check.php      The 8-point quality check
  class-notify.php         Emails
  class-demo.php           Sample data, dated relative to today
views/                     The five screens
assets/                    CSS, JS and the font
uninstall.php              Clean removal
blueprint.json             WordPress Playground demo
dist/                      Installable zip
```

## Install

1. Download [`dist/agency-care-portal.zip`](dist/agency-care-portal.zip).
2. In WordPress go to Plugins > Add New > Upload Plugin, choose the zip and activate it.
3. Open **Care plan > Settings** and add your agency name, colour, the client name and the hours in the plan.
4. Give the client's user the **Client (care plan)** role.
5. Log your first task on **This month**, or use **Settings > Load sample data** to look around first.

## Notes

- All names, numbers and posts in the demo are fictional sample data.
- Results and top searches in the report are typed in Settings (copied from Search Console, GA4 or call tracking). The plugin does not connect to Google, so there are no keys to manage.

## License

GPL-2.0-or-later. The bundled font is under the SIL Open Font License 1.1 (see `assets/fonts/OFL.txt`).

Built by [Vaibhav Kumar](https://github.com/vaibhav-kumar-dev), WordPress and full-stack developer.
