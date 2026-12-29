# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the versioning follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.19] - 2026-12-29

### Fixed

- **Products on backorder are sent with their availability date.** Google rejects a
  backorder offer without `availability_date`, and the module never sent one. The date
  comes from the "Availability date" field: a combination's own date first, the product's
  date when the combination has none. A date that has passed is not sent. The date goes
  with price and availability in the quick update, so Google drops it once the product is
  back in stock. Offers already in Merchant Center get the date with the next full sync
  ("Sync now").

## [0.1.18] - 2026-12-14

### Added

- **Latvian and Estonian translations.** The module now ships in Polish and eleven more
  languages.

### Fixed

- **Admin menu tab names follow the shop languages.** The tab now has a translatable
  name, and the upgrade re-translates tab names in every installed language.
- **Screen titles are translated.** The title passed to the panel was plain English text.
- **Texts that never reached the translator now do** (Search Console and Merchant Center hints).

## [0.1.17] - 2026-12-10

### Added

- **Translations in nine languages**: French, Spanish, Italian, German, Czech, Portuguese
  (Portugal), Ukrainian, Lithuanian and Slovak, in `translations/<locale>/`.

### Fixed

- **Counters in the panel show their label again in Polish.** A translation that began
  with a single word and a colon ("Produkty: 7") was cut down to the number by the
  translator; these now read "Produkty (7)".

## [0.1.16] - 2026-12-10

### Changed

- **Event log**: page events (page view, product list, product view, cart, checkout,
  purchase) are logged by the storefront script after it pushes them to the dataLayer,
  in one request per page. Before, the server logged them while rendering the page, so
  every visit by a bot without JavaScript added rows. On a shop with heavily crawled filter
  pages the log table grew to hundreds of megabytes in a week. The log now shows only
  events that really reached the dataLayer, and the "Events reach the dataLayer" check
  reads exactly that.
- **Event log**: page events are stored like the cart events: known fields only, up to
  about 2 kB per event. Customer data hashes are not stored.

## [0.1.15] - 2026-12-08

### Changed

- **Merchant Center, Products**: rows are selected with a checkbox instead of a switch. The
  switch looked like turning the product off in the feed, while it only selected the row
  for "Send again" and "Exclude from feed".

### Added

- **Merchant Center, Products**: a checkbox in the column header selects all products on
  the page. With the whole page selected, the bar offers "Select all N matching the filter",
  which runs the action on every product matching the current status and search, on all
  pages (up to 5000 at once).

## [0.1.14] - 2026-12-05

### Fixed

- **Help screen**: the opened System information block no longer stretches the page
  sideways. Long lines scroll inside the block.
- **Merchant Center, promotions**: promotion statuses are read from Google only when the
  shop has sent at least one promotion. An account outside the Promotions program got a
  403 on every run and the log filled with errors.

## [0.1.13] - 2026-12-05

### Changed

- The Settings and Help screens use the full width of the panel, like the other screens.

## [0.1.12] - 2026-12-03

### Added

- **Merchant Center, products**: a product limited to its own carriers (the Shipping tab
  of the product) gets its shipping cost in the feed. The cost follows the cart: the
  carrier's price for the product's weight or price, the handling fee, the product's
  additional shipping cost, the carrier's tax and the feed currency; the cheapest carrier
  wins. Google uses it instead of the account's shipping settings, so heavy goods sent
  only by a special transport with a per-product cost show that cost. Products that any
  carrier may ship, or that a module carrier (such as DPD) ships, are sent as before.

## [0.1.11] - 2026-12-03

### Fixed

- **Setup, Search Console step**: the sitemap goes to Google when setup finishes, not
  right after it is built. Its address answers only once setup is complete, so Google
  fetched it at once and got a 404 ("Couldn't fetch" in Search Console).
- **Setup, Tag Manager step**: the first progress line ("Preparing workspace… about 3–4
  minutes") is translated. The number of minutes sat inside the sentence, so the
  translation did not match it.
- **Breadcrumbs**: module screens show their names in the back office language
  ("Konfiguracja" instead of "Setup"). The menu entries were saved in English for every
  language; the update renames them.

## [0.1.10] - 2026-11-27

### Changed

- **Support**: the screen opens with a link to the project on Ko-fi and a block that
  invites you to report bugs, suggestions and remarks in the module's GitHub
  repository, with a link to the project website. The "Buy me a coffee" button is gone.

## [0.1.9] - 2026-11-26

### Fixed

- **Merchant Center: registering the Cloud project no longer ends with "connect the
  Google account again".** Before the project is registered, Merchant API answers every
  call with 401. The module read that answer as an expired sign-in when Google did not
  name the reason in the expected field, and it also asked Google for the account's name
  before registering, which cannot work. The Merchant ID is now saved without asking
  Google first, and a project that is not registered yet is recognised by the text of
  Google's answer too.
- **Merchant Center step: errors of "Register", "Claim" and the account choice appear at
  the top of the step**, where the step's other messages are, instead of only in a toast
  at the bottom of the page.
- When Google refuses access after the sign-in was refreshed, the message now also
  shows Google's own text, so the real reason is visible.

## [0.1.8] - 2026-11-26

### Fixed

- **Tag Manager: the new "Google Analytics" tag type is recognised as the container's
  Google tag.** Tag Manager now adds a "Google Analytics" tag for a measurement ID, and it
  conflicts with a second Google tag the same way an older "Google tag" did. 0.1.7 only
  looked for the "Google tag" type, so the module still created "QI - Google tag" next to
  it and the version was refused again. The module now recognises any Google tag or
  Google product tag for the same measurement ID, does not create its own (and removes
  one it created before), and leaves that tag unchanged. Because that tag sends page
  views itself, the module also stops adding its own `page_view` event tag there, so page
  views are not counted twice; they are sent without the page category parameter.

## [0.1.7] - 2026-11-26

### Fixed

- **Tag Manager: no second Google tag when the container already has one.** When the
  container already holds a Google tag for the same measurement ID (for example one Tag
  Manager added for the linked Analytics property), the module no longer creates its own
  "QI - Google tag": Tag Manager refused to create a version with two Google tags for one
  destination ("Conflicting Google tag"). The module now uses the existing tag, only adds
  `send_page_view: false` to it so page views are not counted twice, and removes its own
  Google tag if it had already created one. The existing tag is never deleted by the
  module. The list of changes shows it as "Will be updated".

## [0.1.6] - 2026-11-26

### Changed

- **Tag Manager: the list of container changes says what the module will do.** The column
  is called "Action" instead of "Change", and its labels read "Will be created", "Will be
  updated", "Will be removed" and "No change" instead of "Create", "Update", "Remove" and
  "Unchanged", which looked like buttons to click. In the wizard and on the Events screen.

## [0.1.5] - 2026-11-26

### Fixed

- **Tag Manager: the reason why a container version was not created is now shown.**
  When Tag Manager does not return the new version, the wizard and the Events screen
  show what Google answered (compiler error, workspace conflict, which fields came
  back) and the module writes it to its log. Before, the message only said to open the
  workspace, which did not help when the workspace had no errors.
- **Tag Manager: a version returned without its path is no longer reported as a
  failure.** The module builds the path from the container and the version number, or
  finds the new version by its name when Google already replaced the workspace.

## [0.1.4] - 2026-11-16

### Changed

- New module logo: the letter Q in the project gradient.
- Files in `src/` stop when opened directly instead of through PrestaShop.

## [0.1.3] - 2026-11-15

### Security

- **Stored secrets are tied to the place they belong to.** The Google client secret, API
  key, tokens and the Measurement Protocol secret are encrypted together with the
  connection or shop and the field they are stored in. A value copied in the database
  to another connection, field or shop can no longer be read. The update re-encrypts
  the secrets saved by earlier versions.
- **"Another tool" consent source: categories listed as refused are no longer read as
  granted.** A consent cookie such as `{"accepted":["necessary"],"rejected":["analytics"]}`
  used to grant analytics. Branches named `rejected`, `denied`, `declined`, `refused`,
  `disallowed` or `opt_out` are now skipped.

## [0.1.2] - 2026-11-15

### Security

- **Google sign-in finishes only in the browser that started it.** Starting the
  sign-in sets a short-lived cookie, and the return from Google is refused without it.
  Before, anyone who got hold of the sign-in link within its ten minutes (pasted in a
  chat, on a screenshot) could finish the sign-in with their own Google account and
  connect the shop to it.

## [0.1.1] - 2026-11-15

### Security

- **In a multistore, an employee limited to some shops cannot reach the others
  through the setup wizard**: the wizard lists, accepts and keeps only shops the
  employee may manage, and only Google connections used by those shops.
- **The public event endpoint stores only the e-commerce fields the shop's script
  sends**, up to about 2 KB per event, with a limit of 600 events a minute per shop.
  Before, it accepted any content up to 16 KB.
- **The event log no longer stores secret parameters of the page address**, such as
  the order key on the order confirmation page.

## [0.1.0] - 2026-11-13

First version, for testing on a real Google account.

### Added

- Setup wizard: Google Cloud project, Google sign-in with the granted permissions,
  service steps, site verification, summary with the cron addresses. One shop, several
  shops at once, or a shop added later (with "Copy settings from another shop").
- Overview: what needs attention, one card per service, the Google connection,
  information left after a deleted shop, and a card per shop in the "All shops" context.
- Analytics: GA4 property, web stream, Measurement Protocol secret, key events, data
  retention, Google Ads link (read only); Overview, Traffic, Funnel and Property tabs.
- Events: Consent Mode v2 defaults, consent source (Quince CMP, another tool, none),
  Tag Manager snippet, `dataLayer` for 15 e-commerce events, server-side purchases and
  refunds, order log, event log, missing orders sent automatically, Google Customer
  Reviews opt-in.
- Tag Manager: container plan, change preview, apply and publish in the background,
  Google Ads conversion, remarketing and enhanced conversions, shared container across
  shops, "I manage the container myself".
- Merchant Center: account, developer registration, website claim, feeds per country
  and language, product data with the feed currency and tax, filters, queue and
  synchronisation, product statuses; Mapping, Rules, Promotions, Shipping and Reports.
- Search Console: property, daily search data, sitemap generated by the module
  (products, categories, CMS pages, brands, suppliers, Quince Blog) with hreflang,
  submission and status from Google, optional `Sitemap:` line in robots.txt.
- Page speed: Core Web Vitals from the Chrome UX Report and PageSpeed Insights tests of
  up to 5 pages, on a schedule.
- Structured data: scan of the shop pages and JSON-LD types added by the module.
- Settings (connection, shops, services, cron, module log) and Support (diagnostics,
  changelog).
- Five scheduled task groups with recommended frequencies, plus one address for
  everything.
- Polish translation.
