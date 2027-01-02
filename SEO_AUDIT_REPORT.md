# SEO audit: aaochaletaxi.com

Date: 2027-01-02. Method: code review, live crawl (190 URLs), local crawl of the changed site (223 URLs), Lighthouse, server configuration (read only).

**Stack found:** Laravel 12 (server-rendered Blade), Bootstrap 5, Alpine.js, Vite; Hostinger shared hosting behind Hostinger CDN. Nothing was rebuilt.

## Main finding

`https://aaochaletaxi.com` and `https://www.aaochaletaxi.com` both answered **200 with the same page, and each named itself as canonical**
(canonical, hreflang, Open Graph and sitemap URLs were built from whichever host was asked). Google therefore had two complete copies
and chose www by itself. That is the mismatch shown in Search Console.

## Issues

| # | Issue | Severity | Status |
|---|---|---|---|
| 1 | Two live hosts, each self-canonical | High | Fixed in code: 301 to www |
| 2 | `/index.php` and `/index.php/about` returned 200 (third copy of every page) | Medium | Fixed: 301 |
| 3 | Trailing slash and host would have needed two redirects | Low | Fixed: one 301 |
| 4 | `robots.txt` blocked `/login`, `/register`, `/b/`, so Google could never see their `noindex` | Medium | Fixed |
| 5 | Ride request page `/cabs/requests/{token}` had no `noindex` | Medium | Fixed |
| 6 | Booking page of the made-up demo business was indexable | Medium | Fixed |
| 7 | No `X-Robots-Tag` on private areas and PDFs | Low | Fixed |
| 8 | Hindi pages were reachable only by hreflang, sitemap and the language menu, not by normal links | Medium | Fixed: links on Hindi pages lead to Hindi pages |
| 9 | Home title and description did not contain "management software" | Medium | Fixed |
| 10 | No pages for billing, expense, driver, truck and JCB searches | Medium | Fixed: 5 pages in 2 languages |
| 11 | Structured data was not connected; articles had no publish date | Low | Fixed |
| 12 | `X-Powered-By: PHP/8.3` shown | Low | Fixed |
| 13 | `http://aaochaletaxi.com` needs two hops (http → https by the host, then www) | Low | Hosting level, see implementation report |

## Already good

- 190 of 190 crawled URLs answered 200; no broken links, orphan pages, mixed content, duplicate titles or images without `alt`.
- One H1 on every sitemap page and no skipped heading levels. HTTPS, HSTS, nosniff, frame and referrer headers present.
- WebP images in two sizes, lazy loading, preloaded fonts, fingerprinted CSS/JS cached for one year.

## Speed on the live site (Lighthouse, mobile, lab test, before this change)

| Page | Score | LCP | CLS | Blocking time |
|---|---|---|---|---|
| Home | 95 | 1.5 s | 0 | 250 ms |
| Taxi booking software | 100 | 1.3 s | 0 | 80 ms |

LCP and CLS are inside the targets. INP (≤ 200 ms) can only be measured with real visitors; see Search Console → Core Web Vitals once there is enough traffic.

## Risk outside this project

The same web folder holds other, unrelated apps (`/rsgroup/`, `/fleetedgeplus/` and others). They belong to other projects and were not touched.
Google may still see them as part of this domain. Moving them to their own subdomain or domain would be better in the long run.
