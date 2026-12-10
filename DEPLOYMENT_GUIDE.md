# Free hosting and deployment guide

## Recommendation in one sentence

For a genuinely $0, no-card deployment of the **existing PHP + FastAPI + SQLite** architecture, use one Railway Free Docker service with a 0.5 GB persistent volume mounted at `/data`. Railway provides a free `*.up.railway.app` URL and HTTPS, but the service sleeps when idle, can stop when its monthly resource allowance is exhausted, and the Free plan does **not** allow a custom domain. It is not a 24/7 uptime promise.

No hosting account, GitHub repository, DNS record, or cloud resource has been created or changed for you. The domain `smarttravelplanner.mooo.com` has not been verified or connected.

## Current free-host comparison

Limits below are based on the providers' official documentation checked for this guide. Free plans can change.

| Provider | PHP + FastAPI | Persistent SQLite | Free-plan limits relevant here | Domain / HTTPS | Verdict |
|---|---|---|---|---|---|
| **Railway Free** | Yes, together in the included Docker container | Yes, on a volume mounted at `/data` | $0 plan includes $5 of usage each month, no card, one 0.5 GB volume, up to 3 services; services sleep after 5–10 minutes without outbound activity and stop when monthly credits run out | Free `*.up.railway.app` domain and HTTPS; **0 custom domains** on Free | Best fit for this architecture if a cold start and Railway subdomain are acceptable |
| **Render Free** | PHP can be containerized; Python web services are supported | **No persistent disk** for free web services; SQLite files are lost on restart/redeploy. Free Postgres expires after 30 days | Sleeps after 15 minutes without inbound traffic; 750 free instance hours per workspace/month; bandwidth/build limits apply | Custom domains and managed TLS are supported | Not suitable for persistent SQLite on the free web service |
| **Alwaysdata Free** | Official docs describe PHP and Python ASGI/Uvicorn sites | A database can live in the account's persistent home storage | Free for personal use, 1 GB disk, 256 MB RAM, ¼ CPU, 3-day backups; site processes stop after 30 minutes idle by default and restart on the next request; no 24/7 guarantee | Free offer lists an `alwaysdata.net` site address; it does not list a custom site domain as included | Potential alternative, but verify signup/payment conditions and resource fit before relying on it |
| **Vercel Hobby** | Python/FastAPI is supported; a beta OCI container runtime can run custom code such as PHP and FastAPI together | Function/container filesystems are read-only except temporary storage; not suitable for persistent SQLite | Instances scale down after inactivity; usage and execution limits apply | Provider URL and HTTPS | Could host the code in a container, but SQLite persistence would require a data-store rewrite or another persistent service |
| **Netlify** | Netlify Server is an early-access Node.js server; Functions are request/event handlers, not a way to run this PHP + FastAPI service unchanged | Netlify Blobs can persist data, but it does not provide durable local SQLite files | Server scales to zero; early-access features/pricing can change; function/build quotas apply | Provider URL and HTTPS | Requires an application/runtime and persistence redesign; not a drop-in deployment |
| **Azure for Students / Oracle Free Tier** | A VM can run both apps | Technically possible on a VM | Azure VM creation was already blocked by the region policy shown in your error. Oracle's free VM capacity and account-verification rules are not a no-card guarantee | Depends on VM/DNS setup | Not the no-payment, beginner-friendly recommendation |

### Official policy references

- [Railway Free plan](https://docs.railway.com/pricing/free-plan), [Railway volumes](https://docs.railway.com/volumes), [volume limits](https://docs.railway.com/volumes/reference), [public networking](https://docs.railway.com/networking/public-networking), and [SSH/file transfer](https://docs.railway.com/cli/ssh).
- [Render free services](https://render.com/docs/free).
- [Alwaysdata Free offer](https://www.alwaysdata.com/en/offers/), [PHP sites](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/), [Python/ASGI sites](https://help.alwaysdata.com/en/docs/web-hosting/languages/python/configuration/), [idle time](https://help.alwaysdata.com/en/docs/web-hosting/sites/misc/), and [automatic HTTPS](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/lets-encrypt/).
- [Vercel runtimes](https://vercel.com/docs/functions/runtimes), [Container Runtime](https://vercel.com/docs/functions/runtimes/container), and [Python/FastAPI runtime](https://vercel.com/docs/functions/runtimes/python); [Netlify Server](https://docs.netlify.com/build/server/), [Functions](https://docs.netlify.com/build/functions/overview/), and [Blobs](https://docs.netlify.com/build/data-and-storage/netlify-blobs/).

## What this deployment runs

The root `Dockerfile` builds one service containing:

- Apache/PHP serving only `frontend/`.
- FastAPI/Uvicorn listening only on `127.0.0.1:8000` inside the container.
- Supervisor restarting the two application processes.
- PHP authentication SQLite and Python plans SQLite stored on the same persistent `/data` volume.
- A shared bearer token for PHP-to-FastAPI requests.

The Streamlit demonstration is not started in the cloud. It remains local-only because it does not implement the PHP account ownership controls. The entrypoint gives Apache/PHP access to the mounted `/data` volume and its auth SQLite files. The app has no background job/worker requirement.

## Before starting

1. Make a separate backup of both local databases. Do not put database files, `.env` files, API tokens, passwords, or recovery keys in GitHub.
2. The new `.gitignore` and `.dockerignore` exclude local databases and environment files. Check **GitHub Desktop → Changes** before publishing; do not stage `.db`, `.sqlite`, `.env`, or `.venv` files.
3. Use a private GitHub repository unless you intentionally want the source code public.
4. You need access to the project folder, a GitHub account, and a Railway account. No one can accept provider terms or create an account on your behalf.

## Step 1 — Create a private GitHub repository from Windows

If Git is unfamiliar, install GitHub Desktop, sign in, and use **File → Add Local Repository** to select this project. If it says the folder is not a repository, choose **Create a New Repository**, use this folder as the local path, and keep the existing `.gitignore`. Review the changes and publish it as a **private** repository.

Before the first commit, verify that `backend\travel_planner.db`, the XAMPP private account database, `.venv`, and any `.env` file are absent from the staged changes. The XAMPP account database is normally outside this project folder.

## Step 2 — Create the Railway Free service

1. Sign up at [Railway](https://railway.com/) using GitHub. Railway documents its Free plan as $0 with no credit card and $5 of resource use per billing cycle.
2. New accounts receive a separate one-time 30-day trial. That trial is **not** permanent free hosting. Before the trial ends, switch the workspace to the Free plan in **Plans**; otherwise deployments may stop when the trial expires.
3. Create a project using **Deploy from GitHub Repo** and select the private repository.
4. Railway should detect the root `Dockerfile`. Wait for the first build/deploy. If a custom start command is set, remove it so the Dockerfile entrypoint runs.
5. In the project canvas, create one volume attached to the app service and set its mount path to exactly `/data`. Do this before using the live app. Railway Free permits one volume per project with a 0.5 GB size limit.
6. Add these service variables in **Variables**:

   | Variable | Value |
   |---|---|
   | `TRAVEL_API_BASE_URL` | `http://127.0.0.1:8000` |
   | `TRAVEL_AUTH_DB` | `/data/travel_planner_auth.sqlite` |
   | `TRAVEL_PLANS_DB_PATH` | `/data/travel_planner.db` |
   | `TRAVEL_API_TOKEN` | A new random token (same service environment is shared by PHP and FastAPI) |
   | `TRAVEL_API_TIMEOUT` | `30` |
   | `TRAVEL_PUBLIC_BASE_URL` | `https://YOUR-SERVICE.up.railway.app` after the domain is generated |

   Generate a token locally in PowerShell with:

   ```powershell
   py -c "import secrets; print(secrets.token_urlsafe(32))"
   ```

   Paste it directly into Railway's variable editor. Do not put the token in source code, this chat, a GitHub commit, or a public screenshot.

7. In **Settings → Networking**, generate the service's free Railway domain. The container listens on Railway's injected `PORT`; do not set a different port in the dashboard.
8. Once the service is live, set `TRAVEL_PUBLIC_BASE_URL` to the exact `https://...up.railway.app` origin, without a trailing path, then redeploy.

Railway's edge provides HTTPS certificates for Railway domains. Incoming public traffic is HTTPS; requests to the local FastAPI service stay inside the container.

## Step 3 — Move existing accounts and saved plans safely

This step is optional if you are comfortable starting with an empty cloud database. It is necessary if existing accounts and their saved-plan ownership links should appear online.

1. Stop FastAPI with `Ctrl+C` and stop Apache in the XAMPP Control Panel so both SQLite files are closed.
2. Make copies in a private backup folder outside the project. Example:

   ```powershell
   New-Item -ItemType Directory -Force "$HOME\Documents\TravelPlannerBackup" | Out-Null
   Copy-Item ".\backend\travel_planner.db" "$HOME\Documents\TravelPlannerBackup\travel_planner.db"
   Copy-Item "C:\xampp\private\travel_planner_auth.sqlite" "$HOME\Documents\TravelPlannerBackup\travel_planner_auth.sqlite"
   ```

   If the auth database is at a different `TRAVEL_AUTH_DB` path, copy that file instead. Keep the originals and backups. These two databases must be transferred as a pair so account ownership IDs still match saved-plan IDs.

3. Install Node.js LTS if needed, open PowerShell in the project folder, install and sign in to the Railway CLI, then link it to the deployed project/service:

   ```powershell
   npm install --global @railway/cli
   railway login
   railway link
   ```

   Select the correct project, environment, and app service when prompted.

4. Upload the backups to **new filenames** on the mounted volume. This avoids overwriting the empty database files already created by the running service:

   ```powershell
   railway volume files upload "$HOME\Documents\TravelPlannerBackup\travel_planner.db" /travel_planner.import.db
   railway volume files upload "$HOME\Documents\TravelPlannerBackup\travel_planner_auth.sqlite" /travel_planner_auth.import.sqlite
   ```

5. In Railway Variables, change the two active paths to:

   ```text
   TRAVEL_PLANS_DB_PATH=/data/travel_planner.import.db
   TRAVEL_AUTH_DB=/data/travel_planner_auth.import.sqlite
   ```

   Save/redeploy. This makes the app use the uploaded copies without deleting or replacing the original cloud files. Keep the Windows originals until sign-in, plan listing, saving, and deletion are verified.

If the volume upload command asks for a service, link/select the app service that owns the volume. Railway's CLI also offers `railway volume browse` to inspect and upload volume files interactively.

## Step 4 — Smoke-test the deployed app

1. Open `https://YOUR-SERVICE.up.railway.app/`. The public project landing page should load.
2. Open `/destinations.php` and `/about.php`; both are public. Confirm images and links render.
3. Open `/robots.txt` and `/sitemap.xml`. The sitemap should return XML and contain only public pages.
4. Create an account and securely save the one-time recovery key.
5. Generate a trip, save it, open **My Plans**, and delete the test plan.
6. Restart/redeploy the service, then sign in again and confirm account and plan data remain. A login session may expire across container restarts; logging in again is normal.
7. Check Railway logs if any step fails. Do not make FastAPI publicly accessible or add a public domain to port 8000.

## Custom domain and HTTPS

Railway Free allows **zero custom domains**, so `smarttravelplanner.mooo.com` cannot be connected to this selected free architecture. Use the generated Railway subdomain and its HTTPS certificate. Do not change FreeDNS records for this Railway Free deployment.

If you later choose a host/plan that permits custom domains, add the domain at that provider first and copy the exact DNS values it gives you. Only then change the FreeDNS record. Do not guess an IP address or point the domain at an uncreated Azure VM. This audit has not verified the current FreeDNS zone or changed its DNS.

## Search Console and indexing

1. Update `frontend/robots.txt`'s `Sitemap:` line to the generated Railway origin and redeploy. The current file names your supplied `smarttravelplanner.mooo.com`; it is not evidence that the hostname is connected.
2. Confirm `TRAVEL_PUBLIC_BASE_URL` matches the deployed HTTPS origin. It controls canonical URLs and the generated sitemap.
3. In [Google Search Console](https://search.google.com/search-console), add a **URL-prefix property** for the exact Railway HTTPS URL.
4. Choose HTML-tag verification. Add the verification `<meta>` tag Google provides to `frontend/_header.php`, commit, and redeploy. After Google verifies the page, the tag can remain.
5. Submit `https://YOUR-SERVICE.up.railway.app/sitemap.xml`.
6. Use **URL Inspection** for the homepage and `/destinations.php`, then request indexing if the pages are crawlable.

Search engines decide whether and when to index a site; sitemap submission and these changes do not guarantee indexing or rankings. Account pages are marked `noindex`; robots rules are not an access-control mechanism.

## Troubleshooting

| Symptom | Check |
|---|---|
| Railway reports no open port / health check fails | Keep the Dockerfile and `PORT` variable unchanged. Check build/start logs for Apache or Supervisor errors. The service root `/` is the health endpoint. |
| Pages load but planning says API unavailable | Confirm `TRAVEL_API_BASE_URL=http://127.0.0.1:8000`, confirm the API process is running in logs, and verify `TRAVEL_API_TOKEN` is present in the service variables. |
| API returns 401 | PHP and FastAPI must receive the exact same `TRAVEL_API_TOKEN`. Re-save the variable and redeploy. |
| Sign-in, sign-up, or recovery says the service is unavailable | Confirm `TRAVEL_AUTH_DB` points inside the mounted `/data` volume and redeploy so the entrypoint can set the auth database permissions. Check startup logs if it still fails. |
| Saved plans vanish after redeploy | Confirm the volume is attached at `/data` and both database environment paths begin with `/data/`. |
| Old user accounts exist but no saved plans appear | Upload both local databases as a pair; `user_plans` ownership rows live in the PHP auth database, while the actual plan payloads live in the Python database. |
| First request is slow | Railway Free sleeps when idle. Wait for the cold start; the service resumes on the next request. The API cURL timeout is set to 30 seconds for this reason. |
| Service stops later in the month | Check Railway resource usage. When the included $5 is exhausted, Free services stop until the next billing cycle; do not add a payment method if you must keep the account at $0. |
| Volume fills up | Free volume capacity is 0.5 GB. Download backups and remove only data you explicitly choose to delete. |
| A local Apache URL exposes an error or backend path | Use the project `frontend` folder as Apache's document root and ensure `.htaccess` is honored. Never expose the FastAPI port. |
| Domain or certificate does not work | Railway Free does not accept a custom domain. For a Railway domain, wait for automatic TLS provisioning and use the exact generated HTTPS hostname. |

## Zero-cost limits to accept

- No uptime/SLA promise; Free services sleep when idle and cold-start on the next request.
- The $5 monthly resource allowance can be consumed by CPU, RAM, outbound bandwidth, and storage usage; services stop at the limit. The balance resets each billing cycle and does not roll over.
- One 0.5 GB persistent volume is enough for the current small MVP but not a large public application. Backups and extra use may draw from the resource allowance.
- No custom domain on Railway Free; the free Railway URL is the public URL.
- No production email verification or email password-reset service exists. Users must keep their recovery key safe.
- Do not use the project as a high-traffic or safety-critical trip service. Destination/cost data is curated and estimates can be outdated.
