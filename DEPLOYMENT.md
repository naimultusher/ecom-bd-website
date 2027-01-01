# Production Deployment Guide (Vercel + Railway + MySQL)

Your project is a **monorepo** with two apps:
- **`frontend/`** → Next.js 16 Storefront → Deploy on **Vercel**
- **`backend/`** → Laravel 12 API + FilamentPHP Admin Panel + MySQL → Deploy on **Railway** (or Render / VPS)

> **Why split them?** Vercel is built for Next.js, not persistent PHP/MySQL servers, background queues (`queue:work`), or local disk file uploads (`storage/app/public`). Hosting `frontend/` on **Vercel** and `backend/` + **MySQL** on **Railway** gives you instant HTTPS, automatic GitHub deploys, and a full working database + Admin Panel.

---

## Step 1: Deploy Backend + MySQL on Railway

1. Go to https://railway.app and sign in with GitHub.
2. Click **New Project → Deploy from GitHub repo** → choose **`naimultusher/ecom-bd-website`**.
3. Open the service **Settings**:
   - **Root Directory:** `backend`
   - **Builder:** `Dockerfile` *(automatically uses `backend/Dockerfile`)*
4. Click **+ New → Database → Add MySQL** in the same Railway project.
5. Open your **Laravel backend service → Variables** and add:

```env
APP_NAME="TechHaat BD"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GENERATE_WITH_php_artisan_key_generate_show
APP_URL=https://YOUR-RAILWAY-BACKEND.up.railway.app
FRONTEND_URL=https://YOUR-VERCEL-SITE.vercel.app

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database
FILESYSTEM_DISK=public

RUN_MIGRATIONS=true
RUN_SEEDERS=true
```

> **Generate a fresh `APP_KEY` locally:**
> ```powershell
> & 'C:\laragon\bin\php\php-8.3.38-Win32-vs16-x64\php.exe' d:\ecom-bd-website\backend\artisan key:generate --show
> ```

6. **Settings → Networking → Generate Domain** to get your backend HTTPS URL (e.g., `https://ecom-bd-backend.up.railway.app`).
7. **After the first successful deploy**, set `RUN_SEEDERS=false` so subsequent deploys don't re-seed demo data.
8. Verify:
   - API: `https://YOUR-RAILWAY-BACKEND.up.railway.app/api/store-config`
   - Admin Panel: `https://YOUR-RAILWAY-BACKEND.up.railway.app/admin`
     - Login: `admin@techhaatbd.com` / `Admin@123456` *(change password immediately in Employees / Staff!)*

*(Optional)* For **live WhatsApp / SMS / AI Voice / Bulk Campaigns**, add a second Railway service from the same `backend` folder with Start Command:
```sh
php artisan queue:work --tries=3
```

*(Recommended)* Attach a Railway **Volume** mounted at `/var/www/html/storage/app/public` so uploaded product, category, banner, and logo images persist across redeploys.

---

## Step 2: Deploy Next.js Frontend on Vercel

1. Go to https://vercel.com and sign in with GitHub.
2. Click **Add New → Project** → import **`naimultusher/ecom-bd-website`**.
3. Configure:
   - **Framework Preset:** Next.js
   - **Root Directory:** `frontend` *(important!)*
4. Add **Environment Variables**:

```env
NEXT_PUBLIC_API_URL=https://YOUR-RAILWAY-BACKEND.up.railway.app/api
NEXT_PUBLIC_BACKEND_URL=https://YOUR-RAILWAY-BACKEND.up.railway.app
NEXT_PUBLIC_SITE_URL=https://YOUR-VERCEL-SITE.vercel.app
```

5. Click **Deploy**!
6. Once Vercel gives you your live URL (`https://...vercel.app`), go back to **Railway → Backend Variables** and update `FRONTEND_URL` to that exact Vercel URL (CORS already allows `*.vercel.app` automatically too!).

---

## Step 3: Post-Deploy Checklist
- [ ] Log into `/admin` → change default Super Admin password
- [ ] `/admin → Payments & Settings → Theme, Logo & Favicon` → upload your brand logo & favicon
- [ ] `/admin → Payments & Settings → Integration Hub` → add live SSLCommerz, Courier, SMS, WhatsApp, & AI keys
- [ ] `/admin → Marketing & Comms → Marketing Pixels & Tags` → enable Meta/TikTok/GTM/GA4 pixels
- [ ] `/admin → Customers & Fraud → Fake Order / Fraud APIs` → add your Fraud Checker API keys
