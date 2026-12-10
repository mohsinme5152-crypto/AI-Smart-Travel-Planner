# SEO and Google Search checklist

## Implemented

- [x] A guest can open the landing page at `/`; it presents public project information and sign-up/sign-in links.
- [x] `/destinations.php` and `/about.php` are public and include descriptive content.
- [x] Authenticated planner pages continue to require login; account pages, generated results, and saved plans default to `noindex,nofollow`.
- [x] Sign-in, sign-up, recovery, and reset pages include `noindex,nofollow`.
- [x] Search-result variants of the destinations page use `noindex,follow`; the unfiltered page is indexable.
- [x] Public page titles and meta descriptions are distinct.
- [x] Canonical and Open Graph URLs are emitted only when `TRAVEL_PUBLIC_BASE_URL` is a valid HTTPS origin.
- [x] `frontend/robots.txt` names public crawler instructions and a sitemap endpoint.
- [x] `/sitemap.xml` rewrites to a PHP-generated sitemap containing only the landing, destinations, and About pages. It returns an explicit 503 until the public HTTPS origin is configured.
- [x] The About page includes conservative `SoftwareApplication` structured data without fabricated reviews, ratings, or prices.
- [x] Destination photos have descriptive alt text, attribution/license links, and lazy loading.
- [x] The team list no longer publishes student IDs.
- [x] The results page retains the indicative-cost disclaimer.

## Before submitting to Google

1. Deploy the site and confirm the exact HTTPS origin.
2. Set `TRAVEL_PUBLIC_BASE_URL` to that exact origin, such as `https://example.up.railway.app`, without a trailing slash or page path.
3. Edit the `Sitemap:` line in `frontend/robots.txt` to the deployed origin and redeploy. The current line uses `smarttravelplanner.mooo.com`; that hostname has not been verified or connected.
4. Open `/robots.txt` and `/sitemap.xml` in a browser. Confirm HTTP 200 and XML for the sitemap.
5. Add a URL-prefix property in Google Search Console and verify it using Google's HTML meta tag. Add the provided tag to `frontend/_header.php`, then redeploy.
6. Submit the sitemap URL and use URL Inspection for the landing and destination pages.
7. Revisit Search Console after Google has had time to crawl. Fix reported availability, mobile, or indexing errors.

## Not guaranteed / not yet verified

- Google decides whether and when to index or rank a URL; these changes do not guarantee either.
- DNS for `smarttravelplanner.mooo.com`, Railway availability, HTTPS on that domain, and Google Search Console ownership are not verified.
- Mobile/tablet screenshots, Lighthouse/Core Web Vitals, real-browser console, structured-data validator, and Search Console reports have not been run.
- The dataset is small and curated. Add useful, accurate destination details only when the project owner verifies them; do not generate fake travel prices or claims.
- `robots.txt` is a crawler hint, not a security boundary. Private pages remain protected by authentication and server-side ownership checks.
