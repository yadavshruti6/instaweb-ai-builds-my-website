# AI Builds My Website

Take-home assignment for **InstaWeb Labs (Websites.co.in)** — built by Shruti Yadav.

A business owner shares what they have — a name and city, social links, a Google Business listing, PDFs, a price list, photos — and the app turns it into a ready-to-publish website. The owner can edit any section, regenerate a single section, and publish to a public URL.

**Golden rule: never invent facts.** Every fact on a generated site is traced to a source. Anything that cannot be verified renders as **“To be confirmed with the owner”** — never an invented phone number, address, price or opening hour.

## Tech stack

- **Laravel 13** (PHP 8.3) + **MySQL / MariaDB**
- **Blade** views, plain CSS (no frontend build step)
- **Google Gemini 2.0 Flash** (optional, via `GEMINI_API_KEY`) with a deterministic **template generator** fallback that needs no API key
- PDF text extraction via `smalot/pdfparser` (with `pdftotext` fallback)
- Keyless web search via Bing HTML (DuckDuckGo's HTML endpoint returns a bot-check page from servers, so Bing is the search backend)

## Setup

```bash
# 1. Requirements: PHP 8.3 (+ mbstring, xml, curl, zip, gd, mysql, sqlite3),
#    Composer, MariaDB/MySQL, Node optional.
composer install

# 2. Configure
cp .env.example .env
php artisan key:generate
# Edit .env: DB_DATABASE / DB_USERNAME / DB_PASSWORD for your MySQL.
# Optional: set GEMINI_API_KEY for AI generation (leave empty for template mode).

# 3. Migrate + load the two demo businesses
php artisan migrate
php artisan db:seed --class=DemoBusinessSeeder

# 4. Run
php artisan serve
# Open http://localhost:8000
```

## How it works

### 1. Intake — `POST /businesses`
The form collects: business name + city, category, address, phone, hours, website, email, about text, a pasted services/price list, Google Business listing URL/text, social links, and file uploads (PDF, price list, photos).

Server-side, `App\Services\IntakeService`:
- extracts text from uploaded PDFs (`PdfTextExtractor`),
- fetches public URLs server-side (`UrlFetcher`) — a 403/429 or a login wall is recorded as **“source blocked”**, never faked as content,
- runs a keyless web search (`WebSearcher`) to verify the business and disambiguate same-name businesses,
- fills an empty phone/email from extracted text only (never overwrites owner input).

Everything is stored in `businesses` + `source_materials` (with fetch status + note).

### 2. Generation — `POST /businesses/{business}/generate`
`App\Services\SiteBuilder` picks a generator through `SiteGeneratorFactory`:
- **Gemini** (`App\Services\Generation\GeminiSiteGenerator`) when `GEMINI_API_KEY` is set — the prompt carries only verified facts and instructs the model to return JSON sections, marking anything unsourced `verified: false`. An API failure falls back to the template generator and the fallback is recorded on the site.
- **Template** (`App\Services\Generation\TemplateSiteGenerator`) — deterministic, no AI key needed. Builds hero / about / services / pricing / hours / contact sections purely from stored facts. Missing facts render as “To be confirmed with the owner”.

Both implement `SiteGeneratorInterface`, so swapping providers is one class. Each section stores `source_refs` (label + URL) and a `verified` flag, shown on the editor and public page.

### 3. Edit, regenerate, publish
- Editor at `/sites/{id}/edit` — edit any section's title/body, toggle “verified”, or **regenerate a single section** from the latest facts.
- **Publish** sets the site live at `/sites/{slug}` (drafts return 404). Unpublish returns it to draft.

### 4. Public site
Clean, responsive pages at `/sites/{slug}` with a hero, about, services, prices, hours and contact sections, plus a source list under each section.

## Demo businesses (real, publicly verifiable)

Both sites are generated with the **template generator** (no Gemini key was available) and published by the seeder. Every fact was verified on 4 Dec 2026 from the source listed; nothing is invented.

### 1. Blue Tokai Coffee Roasters — Koramangala 5th Block, Bengaluru (cafe)
- Public URL (local): `/sites/blue-tokai-coffee-roasters-bengaluru`
- Address: No 136, 1st Floor, 1st Cross Road, 5th Block, KHB Colony, Koramangala, Bengaluru 560034
- Phone: +91 97177 65218 · Hours: Mon–Sun, 8:00 AM – 11:00 PM
- Source: <https://stores.bluetokaicoffee.com/blue-tokai-coffee-roasters-koramangala-5th-block-cafe-koramangala-bengaluru-447663/Home>
- Menu items listed (Vietnamese iced coffee, Spanish latte, Dirty matcha, Vanilla bean latte, Cinnamon pancakes) — **no prices were published for this branch, so the pricing section honestly says “To be confirmed with the owner”**.
- Edge case: a second Blue Tokai in Koramangala 8th Block has a different phone (+91 93199 70404). The demo pins the 5th Block branch explicitly.

### 2. Enrich Salon — Vile Parle West, S V Road, Mumbai (salon)
- Public URL (local): `/sites/enrich-salon-mumbai`
- Address: Shop No. 1 & 2, Ground & First Floor, New Shanker Niwas, S V Road, Vile Parle West, Mumbai 400056
- Phone: +91 88793 93000 · Hours: Mon–Sun, 10:00 AM – 10:00 PM · Email: customercare@enrichbeauty.com
- Services + prices as published: Haircut from ₹1,548.75 (45 min), Fringe Cut ₹761.25 (20 min), Special Haircut ₹1,286.25 (45 min), Hair Wash from ₹761.25 (30 min), Head Massage ₹1,417.50 (45 min)
- Source: <https://www.enrichbeauty.com/stores/mumbai/vile-parle-w-s-v-road>
- Edge case: Enrich has 100+ branches with the same name; the demo pins the Vile Parle West branch only.

## Tests

```bash
php artisan test
```

`tests/Feature/IntakeGeneratePublishTest.php` covers the full flow — intake (form + file upload) → generate → draft returns 404 → edit a section → regenerate one section → publish → public page returns 200 with the business name, address, services and the “To be confirmed” line for the missing phone — plus a seeder test that both demo sites publish and render. 4 tests, 34 assertions, all passing.

## Demo video

`demo/ai-builds-my-website-demo.mp4` (~5 min) — a captioned walkthrough of the app building both demo sites end to end (intake → sources → generation → edit/regenerate → publish → public URLs).

## Project structure

```
app/Http/Controllers/   BusinessController (intake, generate), SiteController (edit, publish, public)
app/Models/             Business, SourceMaterial, GeneratedSite, Section
app/Services/           IntakeService, SiteBuilder
app/Services/Intake/    PdfTextExtractor, UrlFetcher, WebSearcher
app/Services/Generation/ SiteGeneratorInterface, TemplateSiteGenerator,
                        GeminiSiteGenerator, SiteGeneratorFactory
database/migrations/    businesses, source_materials, generated_sites, sections
database/seeders/       DemoBusinessSeeder (the 2 real demo businesses)
resources/views/        layouts, businesses (index/create/show),
                        sites (edit, public)
tests/Feature/          IntakeGeneratePublishTest
```

## Decisions & what was cut

See [DECISIONS.md](DECISIONS.md) — key choices, edge-case handling, what was cut, and what's next.

## Security notes

- No API keys in the repo: `GEMINI_API_KEY` lives only in `.env` (gitignored); `.env.example` carries placeholders.
- Uploaded files are stored under `storage/app/uploads` (not public), max 10 MB, restricted mime types.
- Section HTML is sanitised to a safe allow-list on save and on Gemini output.
