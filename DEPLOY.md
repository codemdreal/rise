# Deploying RISE on Dokploy (for testing)

RISE is a PHP 8.2 / CodeIgniter 4 app with a web installer. This repo ships a
`Dockerfile` (PHP 8.2 + Apache) and a `docker-compose.yml` (app + MySQL 8)
so it can be deployed on Dokploy (deploy.smecube.com) two ways.

## Option A — Dokploy Compose (recommended, app + database together)

1. In Dokploy, go to the **Md Real** workspace → **Create** → **Compose**.
2. Source: **GitHub** → repository `codemdreal/rise`, branch `main`,
   Compose Path: `./docker-compose.yml`. (Dokploy needs its GitHub
   connection authorised for this private repo.)
3. In the **Environment** tab, set real values (do not keep the defaults):
   ```
   DB_NAME=rise
   DB_USER=rise
   DB_PASSWORD=<choose-a-strong-password>
   DB_ROOT_PASSWORD=<choose-another-strong-password>
   APP_PORT=8080
   ```
4. In the **Domains** tab, add your test domain (e.g. `rise-test.digi5.net`)
   pointing to service **app**, container port **80**, HTTPS on.
   (Or skip the domain and test via `http://<server-ip>:8080` using APP_PORT.)
5. Click **Deploy** and wait for both services (`app`, `db`) to be running.
6. Open `https://<your-domain>/install` and run the installer:
   - **Host:** `db`  ← the Compose service name, not localhost
   - **Database:** value of `DB_NAME`
   - **Username:** value of `DB_USER`
   - **Password:** value of `DB_PASSWORD`
   - **DB prefix:** leave default (or empty)
   - Then your name, email, login password, and the **purchase code** as usual.
7. After installation, log in at `https://<your-domain>/` with the admin
   email/password you just created.

### Persistence / resetting

- `db_data` volume = MySQL data. `app_data` volume = the whole docroot,
  because the installer rewrites `index.php` and `app/Config/*.php`, and
  uploads/cache live in `files/` and `writable/`.
- Because of `app_data`, **new code pushed to git will not show up** on
  redeploy until the volume is removed. For a fresh test install, delete
  both volumes (Dokploy → the Compose app → Volumes / or `docker volume rm`)
  and deploy again, then re-run `/install`.

## Option B — Dokploy Application (Dockerfile) + separate MySQL

1. Create a **MySQL** database in Dokploy first; note its internal host,
   database name, user and password.
2. **Create** → **Application** → GitHub `codemdreal/rise`, branch `main`,
   Build Type: **Dockerfile** (path `./Dockerfile`).
3. Add a domain → container port **80**. Add volumes:
   `/var/www/html` (persists installed state + uploads) — or at minimum
   `/var/www/html/writable` and `/var/www/html/files`, accepting that the
   installer-written config files reset on every redeploy.
4. Deploy, open `/install`, and enter the MySQL host/credentials from step 1
   plus the purchase code.

## Notes

- Build from the GitHub repo, not from a local folder: the repo's
  `app/Config/Database.php` contains the installer's `enter_hostname`
  placeholders, which the wizard replaces with your DB settings.
- PHP extensions included: mysqli, pdo_mysql, intl, mbstring, xml, curl,
  gd, zip, imap, bcmath, exif. Upload limit 64M, memory 512M.
- URLs include `index.php` (RISE's default `indexPage` setting) — that is
  expected; Apache `mod_rewrite` and `.htaccess` rules are enabled.
- This setup is for testing. Before any production use, review backups,
  the `app_data` volume behaviour above, and remove/protect the `install/`
  directory after installation.
