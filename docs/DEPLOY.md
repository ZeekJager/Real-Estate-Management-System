# Deploying EthioHomes for free

This puts the app on **Render** (free Docker web service) with a free hosted MySQL-compatible database (**TiDB Cloud Serverless**, or **Aiven for MySQL**). Nothing here needs a credit card. Expect the free Render service to sleep after about 15 minutes idle; the first request after that takes about 30–60 seconds.

```
Browser ──HTTPS──▶ Render (Docker: PHP 8.3 + Apache) ──TLS──▶ TiDB Cloud / Aiven (MySQL)
```

## 1. Create the database

### Option A: TiDB Cloud Serverless (recommended)
1. Sign up at <https://tidbcloud.com> and create a **Serverless** cluster (free tier).
2. Open **Connect**, choose *General*, and note the **host**, **port** (4000), **user** (looks like `xxxx.root`) and generate a **password**.
3. Create the database and load the schema and demo data from your machine:
   ```bash
   mysql --host <host> --port 4000 --user '<user>' --password --ssl-mode=VERIFY_IDENTITY \
     -e "CREATE DATABASE ethiohomes_data_base"
   mysql --host <host> --port 4000 --user '<user>' --password --ssl-mode=VERIFY_IDENTITY \
     ethiohomes_data_base < database/ethiohomes_data_base.sql
   ```
   No MySQL client installed? Use Docker: `docker run --rm -i mysql:8.4 mysql --host … < database/ethiohomes_data_base.sql`.

TiDB's certificate is signed by a public CA, so `DB_SSL=true` is all the app needs.

### Option B: Aiven for MySQL
1. Sign up at <https://aiven.io>, create a **MySQL** service on the free plan.
2. Note host, port, user (`avnadmin`) and password, and download the **CA certificate**.
3. Load the data the same way as above (with `--ssl-ca=ca.pem`).
4. In Render, set `DB_PORT` to the Aiven port and put the certificate's contents in **`DB_SSL_CA_PEM`** (paste the whole PEM, including the BEGIN/END lines).

## 2. Deploy the web service on Render
1. Sign up at <https://render.com> with GitHub and click **New → Blueprint**.
2. Pick this repository; Render reads [`render.yaml`](../render.yaml) and creates the `ethiohomes` service.
3. Fill in the values it asks for:

| Variable | Value |
|---|---|
| `DB_HOST`, `DB_USER`, `DB_PASSWORD` | From step 1 |
| `APP_URL` | The service URL Render shows, e.g. `https://ethiohomes.onrender.com` (used for payment callbacks) |
| `CHAPA_PUBLIC_KEY`, `CHAPA_SECRET_KEY` | Optional. Test keys from <https://dashboard.chapa.co> for real (test-mode) checkout |
| `MAIL_*`, `CONTACT_INBOX` | Optional. A Gmail **app password** for verification emails and the contact form |

4. Deploy. When the health check (`/html/index.php`) passes, open the URL and log in with a demo account from the README.

`APP_DEMO_MODE` is `true` in the Blueprint, so the live demo works without Chapa, SMTP or SMS accounts: payments are simulated and verification codes are shown on screen. Set it to `false` once real credentials are in place.

## Things to know
- **Uploads are not permanent on the free plan.** Render's free disk is reset on every deploy and restart, so photos and videos uploaded on the live site disappear (the seeded demo images ship with the image and are always there). For permanent uploads, attach a Render Disk (paid) at `/var/www/html/z_databse_assets` or move uploads to object storage.
- **Sessions** are stored on the container's disk, so members are logged out when the service restarts.
- **Migrations:** a database created from the current `database/ethiohomes_data_base.sql` is up to date. For an older database, run the files in `database/migrations/` in order.
- **Secrets** are only ever set in the Render dashboard, never committed.

## Updating
Every push to `main` triggers a new deploy (`autoDeploy: true`). CI must be green before a pull request is merged, so `main` stays deployable.
