# AI Smart Travel Planner — Audit Report

## Executive summary

The project is a small PHP/FastAPI/SQLite university MVP. Core planning and persistence logic is compact and the existing Python tests passed before changes. The main security gap was the placement of the saved-plans SQLite file beneath a web-linked project directory, combined with unprotected API routes that could list or delete plans if FastAPI were exposed. The shared PHP header also required authentication for every page, preventing public destination/project pages from being crawled.

The audit added loopback-or-token API protection, a data-preserving move of the Python database outside the web tree, Apache/ignore protections, safer errors, a public SEO path, deployment configuration for a Railway volume, and focused regression tests. The stale plain-text project outline was also corrected to remove a reference to a nonexistent `costs.json`. No deployment, DNS change, cloud resource, or production database migration was run.

**Assessment:** suitable for local testing and a controlled student demo after deployment configuration. It is **not certified production-ready**: the container was not built, the live PHP-to-FastAPI flow was not run end-to-end, hosting has not been deployed, and operational backups/uptime remain the user's responsibility.

## Findings and disposition

| ID | Severity | Location | Root cause and impact | Disposition / verification |
|---|---|---|---|---|
| SEC-01 | Medium | `backend/modules/database.py`; project root and `backend/.htaccess` | The plans database was stored inside `backend/`. README linked the project under XAMPP `htdocs`, making direct static access to the database and Python source possible if the web root exposed the project tree. | Fixed: default DB now lives outside the project/web root; startup copies the legacy DB using SQLite backup, validates integrity, never overwrites an existing destination, and leaves the original intact. Root/backend deny rules and ignore files add defense in depth. Migration tests pass. |
| SEC-02 | Medium | `backend/api.py`; `frontend/config.php`; `frontend/api_client.php` | Plan list/save/delete endpoints had no access check. A publicly reachable FastAPI port could expose or destroy all saved plans, bypassing PHP account filtering. | Fixed: protected API routes require a constant-time-checked bearer token when configured, otherwise accept loopback clients only. PHP sends the configured token. Auth tests and route-dependency checks pass. |
| SEC-03 | Low, conditional | `backend/main.py`; README | The separate Streamlit prototype has no login or per-user ownership; if exposed publicly, visitors can manage the shared plan database. | Not made public: README now specifies loopback-only startup, and the cloud Docker image does not run Streamlit. The code itself remains an unauthenticated local prototype. |
| SEC-04 | Low | `backend/api.py`; `frontend/results.php`; `frontend/destinations.php`; `frontend/api_client.php` | Several exception paths included internal filesystem/SQLite/cURL details in responses. | Fixed for the PHP/FastAPI application paths: server-side errors are logged and generic user messages are returned. Invalid saved-budget values now return 422. |
| SEC-05 | Low | `frontend/_auth.php` | Rate limiting trusted `CF-Connecting-IP` from any requester, so a direct client could forge the header to rotate rate-limit identities. | Fixed: the forwarded IP is used only when `REMOTE_ADDR` is explicitly listed in `TRAVEL_TRUSTED_PROXY_IPS`; otherwise the socket peer is used. |
| FUNC-01 | Low | `backend/modules/itinerary.py` | For a one-day trip, the first-day branch took precedence over the last-day branch, so the itinerary omitted a return/final-evening suggestion. | Fixed with a one-day branch and a focused regression test. |
| FUNC-02 | Low | `frontend/index.php`; `frontend/results.php` | The browser form did not cap budget at the API's 10,000,000 PKR validation limit, causing avoidable API rejections. | Fixed: the field has `max=10000000` and PHP validates the same upper bound. |
| DATA-01 | Low | `frontend/save_plan.php` | Saving a plan in the Python DB and then failing to create its PHP account-ownership row could leave an inaccessible orphan plan. | Fixed with a compensating API delete and explicit logging if cleanup fails. PHP integration coverage is still manual. |
| SEO-01 | Medium | `frontend/_header.php`, `frontend/index.php`, `frontend/destinations.php`, `frontend/about.php` | The shared header required a login for all pages; no public crawlable destination/project pages or metadata existed. | Fixed: guest landing, destinations, and About are public; private pages remain authenticated and `noindex`; title/description, canonical, Open Graph, schema, robots, and sitemap support were added. DNS and Search Console remain unverified. |
| PRIV-01 | Low | `frontend/about.php`; `frontend/_footer.php` | Student roll numbers appeared on pages now made public for SEO. | Fixed: team names remain; student IDs were removed from the public pages/footer. |
| CFG-01 | Low | project root | No root ignore rules protected SQLite files, local environment files, or Python virtual environments from source-control/container uploads. | Fixed with `.gitignore` and `.dockerignore`; verify staged files before publishing. |
| OPS-01 | Informational | SQLite data and deployment | The app has separate PHP auth/ownership and Python plan databases; a move must preserve both together. Free hosting also has no guaranteed uptime. | Guide documents paired database backup/import, a persistent Railway volume, cold starts, usage limits, and manual backups. |

## Architecture and behavior reviewed

- **API:** health, destinations, trip generation, save, list, and delete routes; request constraints; API error paths; local-only API binding in development tasks.
- **Planning:** destination ranking by interests/duration/budget, travel-style multipliers, cost category arithmetic, and itinerary length/edge case.
- **SQLite:** parameterized SQL, separate per-operation connections, transaction context, primary key behavior, path and legacy migration handling.
- **Authentication:** password hashing/verification, session ID regeneration, strict/HTTP-only/SameSite cookies, CSRF, recovery-key flow, rate limiting, ownership mapping, and sign-out.
- **PHP:** API cURL timeout/JSON/status handling, output escaping in rendered user/destination data, POST/CSRF checks for save/delete, and plan ownership checks.
- **Weather/maps:** bounded Open-Meteo request timeout and session cache, required response fields, encoded Google Maps URLs, `noopener`, and a no-referrer map iframe.
- **SEO/accessibility:** public/private page separation, responsive layout already present, image alt text/lazy loading, semantic headings, unique descriptions, and crawl controls.

No confirmed SQL injection, password plaintext storage, or output-escaping/XSS defect was found in the reviewed paths. This is a source review, not a penetration test.

## Remaining limitations

1. FastAPI's admin-like plan operations are protected by one shared service token, not per-user API authorization. Keep that token server-side and never expose the FastAPI port.
2. PHP and Python data are in separate SQLite files; they cannot share one atomic transaction. Compensating deletion reduces orphan records but does not replace a relational ownership design.
3. There is no email verification or email-based password recovery. Users must keep their one-time recovery key.
4. The Streamlit prototype has no account boundary and must remain local-only.
5. SQLite is appropriate for this small MVP. High write concurrency, large public traffic, and multi-instance scaling have not been tested.
6. Public pages use `TRAVEL_PUBLIC_BASE_URL` for canonical and sitemap URLs. Search Console verification and the custom domain are not completed.
7. Railway Free sleeps and can stop at its usage allowance; a genuinely free 24/7 guarantee is not available in the selected architecture.
8. The provider does not allow custom domains on Railway Free. The free Railway subdomain is the practical zero-cost public URL.
9. Automated cloud backups, live uptime monitoring, deployment, DNS, browser-console review, and mobile/device testing have not been performed.

Final verification: 13 Python tests passed, all 22 PHP files passed syntax lint, and focused SEO, proxy-trust, and API authorization smoke checks passed. Docker build and production end-to-end checks remain unverified; see [TEST_REPORT.md](./TEST_REPORT.md).

See [SECURITY_REPORT.md](./SECURITY_REPORT.md), [SEO_CHECKLIST.md](./SEO_CHECKLIST.md), and [DEPLOYMENT_GUIDE.md](./DEPLOYMENT_GUIDE.md).
