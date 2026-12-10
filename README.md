# AI Smart Travel Planner

A Pakistan-focused university MVP with a PHP frontend, FastAPI service, curated local destination data, rule-based planning modules, and SQLite persistence. Core planning works without paid APIs or internet access.

## Features

- Rule-based destination suggestions, indicative PKR estimates, and day-wise itineraries.
- Public destination and project-information pages; account pages and saved trips remain private.
- PHP account authentication, recovery keys, CSRF protection, and per-account saved-plan filtering.
- SQLite persistence for travel plans and account ownership.
- Optional Open-Meteo weather and Google Maps links/embeds.
- A built-in offline travel assistant answers destination, budget, best-season, trip-length, and travel-tip questions. It uses the same curated data and budget rules, requires no API key, and never calls an external AI service.
- A coordinator combines separate recommendation, budget, and itinerary modules; it does not call an external LLM.

## Run locally on Windows

1. Install Python 3.10 or newer and XAMPP with PHP cURL and PDO SQLite enabled.
2. Open PowerShell in this project folder and create the Python environment:

   ```powershell
   py -m venv .venv
   .\.venv\Scripts\Activate.ps1
   pip install -r backend\requirements.txt
   ```

3. Start FastAPI in a VS Code terminal. Keep it bound to loopback:

   ```powershell
   uvicorn api:app --app-dir backend --reload --host 127.0.0.1 --port 8000
   ```

4. Start Apache in the XAMPP Control Panel. The project may be linked at `C:\xampp\htdocs\travel-planner`; open:

   ```text
   http://localhost/travel-planner/frontend/
   ```

   The project-root `.htaccess` blocks access to everything except `frontend/`. If Apache does not honor `.htaccess`, configure the document root directly to the `frontend` folder instead.

The local API accepts application requests only from loopback unless `TRAVEL_API_TOKEN` is configured. Do not bind FastAPI to `0.0.0.0` or expose port 8000 publicly.

## Local data paths

- PHP account database: `C:\xampp\private\travel_planner_auth.sqlite` by default; override with `TRAVEL_AUTH_DB`.
- Python travel-plan database: `%LOCALAPPDATA%\AI Smart Travel Planner\travel_planner.db` by default; override with `TRAVEL_PLANS_DB_PATH`.
- On first startup, Python copies an existing `backend\travel_planner.db` to the new private data path using SQLite's backup API. The old file is not deleted or overwritten. Keep it as a backup until the new database is verified.
- If account-to-plan ownership is needed after a server move, migrate both databases together.

At signup, save the one-time recovery key somewhere private. Recovery uses the key and account email; no recovery email service is configured. Local cost data is indicative, not a live quote.

## Optional local Streamlit demo

The separate Streamlit prototype has no user-account/plan ownership layer. Run it only on the local computer:

```powershell
streamlit run backend\main.py --server.address 127.0.0.1
```

Do not expose Streamlit to the public internet.

## Temporary protected demo

For a temporary Cloudflare Quick Tunnel, start the PHP built-in server with its document root restricted to `frontend`:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8083 -t "$PWD\frontend"
```

In another terminal:

```powershell
& 'C:\Program Files (x86)\cloudflared\cloudflared.exe' tunnel --url http://127.0.0.1:8083 --no-autoupdate
```

This temporary URL works only while both processes and FastAPI are running. It is not permanent hosting, and the FastAPI port must not be tunneled.

## Tests

```powershell
.\.venv\Scripts\python.exe -m unittest discover -s backend\tests -v
```

## Hosting

The root `Dockerfile` runs Apache/PHP and FastAPI in one Railway service; attach a persistent volume at `/data` before relying on cloud data. The [deployment guide](DEPLOYMENT_GUIDE.md) explains the zero-cost limits, environment variables, database migration, domain constraints, and testing. No cloud account, DNS record, or live deployment has been changed by this audit.
