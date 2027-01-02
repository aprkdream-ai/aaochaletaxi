# SEO implementation report

Date: 2027-01-02. **Status: live since 2027-01-02, release `20270102083101-e164664`, approved by the owner.**

## What changed

**One address.** Every public page lives at `https://www.aaochaletaxi.com/...`. The bare domain, `/index.php/...` and a trailing slash go there
with one 301. Canonical, hreflang, Open Graph, JSON-LD, sitemap and internal links follow automatically.

**Not redirected, on purpose:** login, register, admin, operator, driver and customer panels, `/open` (start address of the installed Android app),
webhooks, `/up`, and real files such as `robots.txt`, images and the other apps in sub-folders. The pages among them are `noindex`.

**Content.** 5 software pages and 3 articles, each in English and Hindi, describing only features that exist in the code.
New home title and description. See `SEO_KEYWORD_MAPPING.md`.

**Crawling.** Sitemap of canonical URLs with real `lastmod` dates (only where a date is kept). `robots.txt` lets Google see `noindex` pages.
Hindi pages link to Hindi pages. Software pages link to each other and to matching articles.

**Structured data.** Organization, WebSite, SoftwareApplication with the real price range of the active plans, BreadcrumbList, BlogPosting, FAQPage, HowTo, VideoObject.
`Product`, `LocalBusiness` and ratings were left out: software already has its own type, no customer-facing office is published, and there are no published reviews.
Google shows star or price results for software only when genuine reviews exist, and no longer shows HowTo results. The markup still helps it understand the pages.

**Bug found while testing (not SEO).** A business whose bill prefix ends in C ("Raj Cabs" → `RAJC`) could not cancel a bill. Fixed, with a test.

## Modified files

| Area | Files |
|---|---|
| Redirect, headers | `app/Http/Middleware/CanonicalHost.php` (new), `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php`, `deploy/public_html/{.htaccess,index.php}`, `public/.htaccess` |
| SEO helper, sitemap, robots | `app/Support/Seo.php` (new), `app/Http/Controllers/Public/{SitemapController,PageController}.php`, `resources/views/public/sitemap.blade.php`, `public/robots.txt`, `routes/web.php` |
| Views | `resources/views/components/{seo,brand,breadcrumbs,article-card}.blade.php`, `components/layouts/public.blade.php`, `public/{home,partner,solution,microsite}.blade.php`, `public/articles/show`, `public/help/{index,show}`, `public/marketplace/lead`, `driver/sw` |
| Content | `resources/content/{en,hi}/{solutions,articles}.php`, `lang/hi.json` |
| Other | `app/Models/Tenant.php` (`isSample`), `app/Services/Finance/InvoiceService.php`, `.env.production.example`, `deploy/smoke.php`, `.github/workflows/ci-cd.yml` |
| Tests | `tests/Feature/SeoTest.php`, `tests/Feature/FinanceTest.php` |

No new packages. No database change. The old version is in git (`b6e783c`), and the server keeps the last releases for rollback.

## Verification (local copy running with a www and a bare host)

| Check | Result |
|---|---|
| Bare host `/`, `/?lang=hi`, `/about/`, `/index.php/about`, `/sitemap.xml` | one 301 to the www address |
| www host `/` | 200, no loop |
| Bare host `/login`, `/open`, `/up`, webhooks | work without a redirect to www |
| Canonical = own www address, in both languages | pass (automatic test) |
| Sitemap | valid XML, 108 URLs locally (about 102 live, sample cities are hidden there), all 200, all canonical |
| hreflang | en-IN, hi-IN, x-default; reciprocal; same in page and sitemap |
| Crawl | 223 URLs, 0 broken links, 0 orphans, 0 broken images, 0 duplicate titles |
| Structured data | valid JSON, required fields present on all sitemap pages (own check; Google's Rich Results Test needs the live site) |
| Phone and desktop | no sideways scrolling, no script errors on the pages checked |
| Lighthouse mobile | home 99, `/taxi-billing-software` 100, Hindi article 98; SEO and accessibility 100; LCP 1.3–1.8 s; CLS 0 |
| Full test suite | 291 tests pass on SQLite and on MariaDB |

Live site after release: bare host, trailing slash and `/index.php` → one 301 to www; `http://aaochaletaxi.com/` takes two (the host does http → https first). 213 pages crawled, 0 broken links, 0 orphans; sitemap 102 URLs, all www; login form works on both hosts; the other apps in the folder answer as before; no new errors in the log. Lighthouse mobile: home 98, billing page 100, SEO 100.

Backups on the server in `deploy_backups/`: `db-before-www-20270102-082942.sql.gz`, `env-before-www-20270102-082943`.

## Release steps (done on 2027-01-02)

1. Back up the database and `shared/.env`.
2. In `aaochaletaxi_app/shared/.env` change `APP_URL=https://aaochaletaxi.com` to `APP_URL=https://www.aaochaletaxi.com`.
   **This must be done first.** With the old value the new code would redirect www → bare domain, the opposite of what is wanted.
3. Deploy with `deploy/release.sh` (it rebuilds the config cache and runs the smoke test).
4. Run the checks of the table above on the live site, then follow `GOOGLE_SEARCH_CONSOLE_CHECKLIST.md`.

Rollback: put the old `APP_URL` back, then run `deploy/rollback.sh`. Browsers remember a 301, so go back only if it is really necessary.

## What people will notice

- Anyone who logged in on the bare domain and next opens the public site on www has to log in there **once**.
- The installed Android app keeps its login. If a public page (for example the guide) is opened from inside the app, the phone may show an address bar on top.
- Old links, QR codes and WhatsApp messages keep working.
- The Razorpay webhook may keep its old address; both work.

## Pending

- [ ] Owner: approve the release, then Search Console steps.
- [ ] Hosting: `http://aaochaletaxi.com` takes two hops because Hostinger itself first redirects http → https. Google follows this without trouble. One hop would mean switching off "Force HTTPS" in hPanel for the whole folder, which also affects the other apps. Not recommended.
- [ ] Optional: an Android app update that opens www directly (removes the address bar case).
- [ ] Optional: move the unrelated apps out of this domain.
- [ ] Owner: genuine customer reviews. Rating markup can be added when there are some.
- [ ] A CA should read the GST, TDS and contract articles.
