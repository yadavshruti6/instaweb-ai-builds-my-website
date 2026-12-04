# DECISIONS.md — AI Builds My Website (InstaWeb Labs take-home)

## Key choices

### 1. Two generators behind one interface — template first, Gemini optional
`SiteGeneratorInterface` has two implementations: `TemplateSiteGenerator`
(deterministic, no key) and `GeminiSiteGenerator` (Gemini 2.0 Flash via REST).
`SiteGeneratorFactory` picks Gemini only when `GEMINI_API_KEY` is set; any
Gemini failure falls back to the template and the fallback is recorded on the
site (`generation_note`). Rationale: the assignment must be demonstrable
without a key, and a demo must never fail because an AI call failed. Both
demo sites were built with the **template** generator — no Gemini key was
available at build time — and the UI labels each site with its generator.

### 2. Golden rule enforced in data, not just in the prompt
Facts live in structured columns on `businesses` (address, phone, hours,
services as JSON). A fact that is `NULL` is unverified by construction, and
the template generator renders it as “To be confirmed with the owner”.
The Gemini prompt repeats the rule and the model must return
`verified: false` for anything unsourced; the editor also lets a human flip
the verified flag per section. This makes “never invent facts” a property of
the pipeline, not a hope about model behaviour.

### 3. Sources are first-class records
`source_materials` stores every input (social link, Google listing, website,
PDF, price list, photo, web search) with `fetch_status` (`ok | blocked |
unreachable | pending`) and a note. Sections carry `source_refs` (label +
URL) shown on the editor and the public page, so a visitor can check where
each fact came from.

### 4. MySQL via migrations, no MySQL-only SQL
Migrations use plain Blueprint columns (JSON columns included) so the same
migrations run on MySQL for the app and on SQLite in-memory for tests.
`phpunit.xml` uses SQLite; the app itself runs on MariaDB/MySQL
(`DB_DATABASE=instaweb`).

### 5. No frontend build step
Blade + one plain CSS file. The assignment is about the intake → AI →
publish pipeline; a Vite/Tailwind build would add fragility (and the VM had
no reliable Node toolchain for it) for no user-visible gain. The public
pages are responsive with plain CSS.

### 6. Search backend: Bing, not DuckDuckGo
DuckDuckGo's HTML endpoint returns a bot-check (“anomaly”) page from this
server, and its Lite endpoint does the same. Bing's HTML results work and
are parsed (including unwrapping Bing's `/ck/a` redirect links, whose target
is a literal `a1` prefix + base64 URL). Search is a verification aid only —
facts still come from the business's own sources.

### 7. Instagram/Facebook return a login wall — recorded, not faked
Fetching instagram.com returns HTTP 200 with the profile header
(“Blue Tokai Coffee Roasters (@bluetokaicoffee) • Instagram photos and
videos”) plus a login wall. The fetcher strips `<script>`/`<style>` before
reading text and flags a page as `blocked` when only a login wall is
visible. The link is still kept as a source reference.

## Edge cases handled
- **Same name, several businesses** (Blue Tokai has two Koramangala
  branches with different phones; Enrich has 100+ branches): the demo pins
  one branch by full address + its own listing URL, and the seeder documents
  the other branch's conflicting phone instead of silently picking one.
- **Sources disagree** (two phone numbers): intake keeps both as separate
  source materials; the business record holds the phone from the pinned
  listing, and the conflict is documented in the seeder/README.
- **Social sites block scraping**: recorded as `blocked` with a note; the
  flow continues.
- **PDF with no extractable text** (scanned image PDF): recorded as
  `unreachable` with a note; the flow continues.
- **No prices published** (Blue Tokai branch): the pricing section renders
  “To be confirmed with the owner” instead of inventing prices.
- **Draft vs published**: drafts return 404 on the public URL; publish /
  unpublish are explicit actions.
- **Duplicate slugs**: `SiteBuilder` appends `-2`, `-3`, … automatically.

## What was cut
- **User accounts / auth**: single-user demo; the assignment has no
  multi-user requirement. (Would be Laravel Breeze + per-user businesses.)
- **Photo gallery section**: uploads are stored and listed as source
  materials, but no gallery rendering — the demo businesses had no
  owner-supplied photos, and hot-linking photos from other sites would be
  a licensing/consent problem.
- **In-app “ask the owner” flow**: the golden rule says “if unsure, ask the
  user”. This build surfaces every unverified fact as “To be confirmed with
  the owner” on the site and in the editor, but there is no email/WhatsApp
  nudge to the owner yet — that is the first “what's next”.
- **Real Gemini run in the demo video**: no API key was available, so the
  video shows the template path and the UI state that switches to Gemini
  when a key is added. The Gemini code path is implemented and unit-covered
  only by its fallback behaviour (template used when the key is absent).
- **Custom domains / deployment**: publish is to `/sites/{slug}` on the app
  itself; no DNS/SSL provisioning.
- **WYSIWYG editor**: sections are edited as simple HTML in a textarea
  (sanitised to a safe allow-list).

## What's next
1. “Ask the owner” — collect the unverified facts per site and send the
   owner one message/email with exactly those questions; apply their
   answers back into the business record.
2. Gemini live run + a side-by-side quality comparison (template vs Gemini)
   on the same business.
3. Photo gallery with owner-uploaded images + image optimisation.
4. Multi-user auth, per-business ownership, and publish to a custom domain.
5. Scheduled re-verification: re-fetch sources weekly and flag facts that
   changed (e.g. hours or prices) for owner review.
6. RFQ / lead capture on published sites (the assignment mentions RFQ state;
   the tables for sites/sections exist, lead capture is not built yet).

## Demo fact sources (verified 4 Dec 2026)
- Blue Tokai, Koramangala 5th Block: https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-5th-block-cafe-koramangala-bengaluru-447663/Home
  (address, phone +91 97177 65218, hours 8 AM–11 PM daily, description,
  menu items). 8th Block branch (different phone +91 93199 70404):
  https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-cafe-koramangala-bengaluru-436794/Home
- Enrich Salon, Vile Parle West: https://www.enrichbeauty.com/stores/mumbai/vile-parle-w-s-v-road
  (address, phone +91 88793 93000, hours 10 AM–10 PM daily, email
  customercare@enrichbeauty.com, services + prices exactly as published,
  4.6 rating from 4,931 Google reviews).
