# Sunlight Hosting Launch & Auto-Update Plan

## 1. Files Prepared in This Repository
- `.htaccess` — Enables clean URLs (`/shop`, `/about`, `/contact`, `/checkout`, `/product/<slug>`) and blocks public HTTP access to `storage/`, `config/`, `src/`, `.env`, and `.sqlite` database files.
- `.gitignore` — Prevents overwriting your live SQLite database (`storage/*.sqlite`) or committing `.env` secrets.
- `.env.example` — Template for production credentials (`CASHFREE_*`, `DEPLOY_WEBHOOK_SECRET`).
- `health.php` — Uptime/health endpoint (`/health`) verifying PHP and SQLite connectivity.
- `.github/workflows/deploy.yml` — Runs `php -l` on every push to `main` and automatically deploys changed files via FTP/FTPS while excluding `storage/**` and `.env`.
- `deploy-webhook.php` — Alternative Git pull webhook (`/deploy-webhook`) if your server uses SSH/Git directly.

---

## 2. Step-by-Step Launch Checklist
1. **Push this project to GitHub**:
   ```bash
   git init
   git add .
   git commit -m "Initial ProBird Sports production release"
   git branch -M main
   git remote add origin https://github.com/<your-username>/<your-repo>.git
   git push -u origin main
   ```
2. **Upload initial files & set permissions on Sunlight**:
   - Point your domain's document root to `public_html` (where `index.php` and `.htaccess` live).
   - Ensure `storage/` is writable by PHP (`chmod 755 storage`).
   - Copy `.env.example` to `.env` on the server and add your production `CASHFREE_APP_ID`, `CASHFREE_SECRET_KEY`, and `CASHFREE_ENVIRONMENT=PRODUCTION`.
3. **Enable Auto-Updates (choose one)**:
   - **Option A — GitHub Actions FTP Auto-Deploy (Recommended for shared/cPanel hosting)**:
     In GitHub → *Settings → Secrets and variables → Actions*, add:
     - `FTP_SERVER` (e.g. `ftp.yourdomain.com`)
     - `FTP_USERNAME`
     - `FTP_PASSWORD`
     - `FTP_SERVER_DIR` (e.g. `./public_html/`)
     Every `git push origin main` will automatically syntax-check and deploy your changes without touching `storage/`.
   - **Option B — Git Webhook Auto-Pull (if SSH/Git is enabled on Sunlight)**:
     Clone the repo on the server, set `DEPLOY_WEBHOOK_SECRET` in `.env`, and add a GitHub Webhook pointing to `https://yourdomain.com/deploy-webhook` with the same secret.
4. **Verify Live Site**:
   - Open `https://yourdomain.com/health` → should return `{"status":"ok","database":"connected"}`.
   - Test `/`, `/shop`, `/about`, `/contact`, `/checkout`, and `/admin`.
