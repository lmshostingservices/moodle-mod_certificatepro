# Certificate Pro (`mod_certificatepro`) — plugin notes

Working notes for whoever touches this plugin next (Claude session or Jamie). Kept in
the repo so it travels with the code; durable decisions and release evidence live in
the Claude Project's `claude/certificate-pro-*.md` docs instead.

## What it does

A Moodle activity module: design a certificate on a drag-and-drop canvas (zones,
guides, 30 element types), issue it automatically on criteria or by hand, and let
anyone verify it from a public page without an account. Not a fork of `mod_customcert`
— original code, same problem space, built specifically to answer its open bugs and
CVE history (see the Project's `certificate-pro-research-synthesis.md`).

## Architecture, in brief

- `edit.php` — the designer page. Also handles `action=editelement` (opens the
  element-settings form for one element) and `action=editpage`/others — read the
  top of the file for the full action list before changing it.
- `classes/output/renderer.php` — renders the designer shell: toolbar, canvas,
  inspector panel, layers panel. The inspector's "Element Settings" button lives here
  (`renderer.php`, search `editelementlink`).
- `amd/src/designer.js` (built to `amd/build/designer.min.js`) — the `Designer` class
  that owns the whole canvas: selection, drag/resize/rotate, zone snapping, guides,
  undo/redo, keyboard operation, and `renderInspector()` which redraws the inspector
  panel (position/size fields, zone label, name, and — since 2.0.10 — the "Element
  Settings" link's href) whenever the selection changes.
- `classes/form/element_form.php` — the per-element settings form opened by
  `edit.php?action=editelement&elementid=N`. Varies per element type.
- `classes/local/zone/zone_library.php` — the 26-zone layout system, as fractions of
  the page so one definition serves every supported paper size.
- Data model: seven `certificatepro_*` tables (`certificatepro`, `_templates`,
  `_pages`, `_elements`, `_issues` — the immutability table, `_fonts`, `_backgrounds`,
  `_serials`). See the Project's `certificate-pro-architecture.md` §3 for the full
  column-level description.
- `fonts.php`, `media.php` — the font manager and shared media library admin tools.
- `verify.php` — the public, unauthenticated certificate-verification page.
- `cli/verify.php` — the CLI harness used for release verification (257+ checks).

## Gotchas and past fixes

- **2.0.10 — "Element Settings" did nothing** (fixed, see CHANGELOG). The inspector's
  "Element Settings" button's href never carried `elementid`, for any element, since
  the button was introduced — so `edit.php`'s `action === 'editelement' && elementid
  > 0` check never passed and every click just reloaded the designer. Found by a
  client, not by any of the 1.3.0/1.4.x/2.0.x release-verification passes, because
  those exercised the backend form and web services directly rather than clicking the
  actual button. **Lesson: the release checklist should include actually clicking
  every button in the designer once, not just exercising the APIs it calls.**
  `renderInspector()` now owns the button's enabled/disabled state and its href via
  `enableEditLink(elementid)` / `disableEditLink()` / `bindInspector()` — if you add
  another inspector action that navigates to a per-element page, follow that pattern
  (disabled by default, href rebuilt from a stored `data-base-href` on every
  selection change) rather than a plain static link.
- **1.4.1** — `PARAM_FLOAT` turns an empty form field into `0` before save code can
  tell it was left blank; this has bitten the element font-size field once already
  (set it to zero on save) and a very similar-shaped bug is still dormant in
  `mod_form.php` line ~198 (`requiregrade === ''`) — harmless today only because
  `issue_service` guards with `> 0`, but worth fixing properly rather than leaving a
  second copy of the same trap.
- **`$pdf->setAltText()` does not exist in TCPDF** and **`create_file_from_stored_file()`
  does not exist** (`create_file_from_storedfile()` is correct) — both silently broke
  rendering/duplication in earlier releases; grep for either before assuming a TCPDF
  or Moodle filestorage method name without checking it.
- `json_encode()` drops the fractional part of whole floats (`12.0` → `12`) unless
  called with `JSON_PRESERVE_ZERO_FRACTION` — relevant anywhere element style/geometry
  round-trips through JSON.
- Full defect history (26 items from the 1.3.0 line, plus every 1.4.x/2.0.x regression
  and its root cause) is in the Project's `certificate-pro-release-state.md` — read it
  before assuming a bug is new.

## How to test

- `php cli/verify.php` against a real Moodle (not a mock) — install, all 30 element
  types, rendering, issuing, immutability, verification, media library, privacy,
  teardown. Last known-good: 309 checks, 0 failures on Moodle 5.2.4+/PostgreSQL 16.
- Jamie's demo/test site: `moodle.cbplugins.com` (Premium view; the Boost view's
  filepicker gets stuck installing a plugin ZIP — use `?lmsw=lmslabs`). Install the
  **official downloaded ZIP**, never a local build, run through Notifications to
  upgrade, purge caches, then actually open a certificate design and click every
  button that changed — API-level testing alone missed the 2.0.10 bug above.
- `phpcs --standard=moodle` and `--standard=moodle-extra` (install moodle-cs per the
  `lms-labs-plugin-release` skill) — both clean as of 2.0.10.
- No PHPUnit suite run from this session (no Moodle core checkout available); run it
  before release if at all possible.

## Client sites on this plugin

None recorded here yet. If you learn of one (support request, install log), add it
here with the version they're on, so a future release knows who to flag for an update.

## Release quirks

- `amd/build/designer.min.js` must be rebuilt from `amd/src/designer.js` after any JS
  change, from the Moodle root (see `lms-labs-plugin-release` skill) — a stale build
  means the fix never actually reaches a browser even though the source is correct.
  If no Moodle core checkout is available, a hand-built terser output (module id
  injected manually, JSDoc banner preserved, comments stripped, source map with
  `includeSources`) is a workable stopgap but should be replaced with a real grunt
  build before anyone relies on it long-term.
- `version.php`: `$plugin->version` is `YYYYMMDDXX`, must rise; `$plugin->release` is
  the human string; `$plugin->supported` currently declares `[405, 503]` (Moodle 4.5
  to 5.3) — keep this in sync with what has actually been tested, not just what's
  believed to work.
- Price on lms-labs.com: one-time unlock, 50 credits ($5 USD), unchanged by 2.0.10.
