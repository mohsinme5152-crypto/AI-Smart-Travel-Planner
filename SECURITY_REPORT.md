# Security review

## Summary

The original deployment setup could expose the Python SQLite database because the project directory was linked under XAMPP `htdocs`. The FastAPI saved-plan endpoints also had no authentication, relying only on the documented local bind. A public binding or proxy would therefore bypass the PHP account-to-plan filtering. Both are addressed in code and deployment configuration.

No confirmed critical or high-severity issue was found in the reviewed source. The fixes below reduce known exposure, but this remains a student MVP and has not undergone a live penetration test or external security assessment.

## Findings

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|---|---|---|---|---|
| 1 | 🟡 MEDIUM | `backend/modules/database.py` | 32–75 | Legacy plans DB was inside the XAMPP-linked project tree; direct static download could expose saved plans and bypass PHP ownership filtering. | 9/10 |
| 2 | 🟡 MEDIUM | `backend/api.py` | 28–45, 118–281 | Saved-plan and planning API routes had no access guard; a reachable FastAPI port could list or delete plans across accounts. | 9/10 |
| 3 | ⚪ LOW | `backend/main.py` | 249–321 | Streamlit plan management has no user authentication or ownership checks if someone deliberately exposes it publicly. | 9/10 |
| 4 | ⚪ LOW | `frontend/_auth.php` | 132–148 | The rate limiter previously trusted `CF-Connecting-IP` even when no trusted proxy was established, allowing a direct requester to spoof the rate-limit identity. | 9/10 |
| 5 | ⚪ LOW | `backend/api.py`, `frontend/results.php`, `frontend/destinations.php`, `frontend/api_client.php` | `api.py` 118–281; PHP catch/error paths | Some errors could include internal filesystem, database, or cURL details in responses. | 8/10 |
| 6 | ⚪ LOW | `frontend/about.php`, `frontend/_footer.php` | Previous team-list entries | Student IDs were included in pages that are now public for search indexing. | 8/10 |

## Remediation

1. **Database exposure:** the Python database now defaults to the user's application-data directory (or an explicit `TRAVEL_PLANS_DB_PATH`). If the old `backend/travel_planner.db` exists, startup uses SQLite's backup API, checks integrity, and atomically creates the new file without overwriting an existing target. The original is retained. The root and backend Apache rules deny access outside `frontend/`; frontend rules deny database/config/source extensions; `.gitignore` and `.dockerignore` exclude databases.
2. **API authorization:** `/destinations`, `/plan`, `/plans` GET/POST/DELETE require a dependency guard. With `TRAVEL_API_TOKEN`, a bearer token is compared using `hmac.compare_digest`; without it, only loopback clients are accepted. PHP cURL sends the configured token. The health endpoint remains public and exposes only service status. The Docker configuration binds Uvicorn to `127.0.0.1`.
3. **Streamlit:** it remains a local-only prototype and is not included in the Railway container startup. README binds it to `127.0.0.1`.
4. **Proxy-aware limiting:** `CF-Connecting-IP` is accepted only when the immediate `REMOTE_ADDR` is listed in `TRAVEL_TRUSTED_PROXY_IPS`; otherwise the immediate peer is rate-limited.
5. **Error handling:** server exceptions are logged and generic responses are returned. The PHP cURL failure message no longer includes raw cURL details. Invalid saved budget values are returned as 422 validation errors rather than an uncaught conversion exception.
6. **Public privacy:** team names remain available, but student IDs have been removed from the public About page and footer.

## Security controls observed

- Passwords and recovery keys are hashed; plaintext passwords are not stored.
- Authentication uses strict-mode, HTTP-only, SameSite cookies; HTTPS requests receive Secure cookies.
- Session IDs regenerate on login and password reset.
- State-changing forms use CSRF tokens; deletion checks plan ownership and requires POST.
- SQL uses prepared statements; HTML output uses `htmlspecialchars`.
- The API cURL request uses bounded connect/total timeouts and validates JSON/status responses.
- Map links use encoded query values and `noopener noreferrer`; the embedded map sends no referrer.
- Public pages set `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and HSTS only when the request is HTTPS.

## Residual risks and conditions

- Keep `TRAVEL_API_TOKEN` only in the service environment. Anyone with that token can access the service-level plan API; the PHP application enforces account-to-plan mapping, while the API is not independently multi-tenant.
- Never publicly bind or proxy the FastAPI port without a token. Do not expose Streamlit to the internet.
- The default API health route `/` is public by design and returns only a status/service name.
- `TRAVEL_TRUSTED_PROXY_IPS` must contain exact trusted proxy peer IPs; do not set it to `0.0.0.0`, `*`, or an untrusted internet range.
- The PHP auth database and Python plan database are separate files. The app uses compensating deletion if account assignment fails, but the operation cannot be made fully atomic across both files.
- The local account database's default path is XAMPP-specific; cloud deployment must set `TRAVEL_AUTH_DB` to a persistent, non-web directory.
- User sessions can expire on container restarts; persistent account and plan databases do not make a browser session permanent.
- Apache access protection depends on the site's document root and `.htaccess` policy. If XAMPP does not honor `.htaccess`, point the document root directly to `frontend/`.
- The Streamlit UI still has no login layer. Keep it on loopback.
- No email verification, email recovery, MFA, content-security policy, live abuse monitoring, or automated security alerting is implemented.
- Railway Free sleeps and has a 0.5 GB volume and usage cap. Hosting security does not imply availability or a 24/7 guarantee.
- DNS, provider accounts, deployment, and Search Console have not been configured or verified.

## Verification

- All 13 Python regression tests pass, covering API token/loopback checks, guarded route registration, invalid budget input, database migration/no-overwrite behavior, one-day itinerary behavior, and plan save/list/delete.
- All 22 PHP files pass syntax lint. Focused sitemap/metadata, trusted-proxy, and direct ASGI authorization smoke checks pass.
- No live hostile traffic test, browser-based authentication test, Docker build, or cloud deployment was performed. See [TEST_REPORT.md](./TEST_REPORT.md).
