# Google Search Console checklist

Do this **after** the www release is live.

## On release day
- [ ] Open `https://aaochaletaxi.com/` in a private window. The address must change to `https://www.aaochaletaxi.com/`.
- [ ] Best: add a **Domain** property `aaochaletaxi.com` (DNS TXT record in Hostinger → DNS). It covers http, https, www and non-www together.
- [ ] Or add a **URL prefix** property `https://www.aaochaletaxi.com/`: choose "HTML tag", paste the tag in Admin → Settings → Google & social, save, press Verify.
- [ ] Sitemaps → submit `https://www.aaochaletaxi.com/sitemap.xml`. Expected: Success, 100+ URLs.
- [ ] Keep the old property and its verification. Remove only the old sitemap entry.
- [ ] URL inspection → `https://www.aaochaletaxi.com/` → Test live URL → Request indexing.
- [ ] Request indexing for the new pages (about 10 a day is possible): `/taxi-billing-software`, `/truck-fleet-management`, `/jcb-fleet-management`,
      `/vehicle-expense-management`, `/taxi-driver-management`, `/vehicle-contract-billing-software`, `/blog`, `/blog/best-taxi-management-software-india`.
- **Do not use "Change of address".** It is for moving to another domain, not for www.

## After 1–2 weeks
- [ ] URL inspection of the home page: "User-declared canonical" and "Google-selected canonical" are both `https://www.aaochaletaxi.com/`.
- [ ] Pages report: non-www addresses under "Page with redirect". This is **correct**, not an error.
- [ ] `/login` and `/register` under "Excluded by noindex". Also correct.
- [ ] A small rise and fall in positions in the first weeks is normal after a host change.

## Every month
- [ ] Performance → Queries: searches with many impressions and few clicks → improve that page's title and description.
- [ ] Core Web Vitals: LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1.
- [ ] Manual actions and Security issues: empty.

## Other places that should show the www address
- [ ] Google Business Profile (only if you meet customers in person), YouTube, Facebook, Instagram, LinkedIn, IndiaMART, Justdial.
- [ ] Bing Webmaster Tools → Import from Google Search Console.
