# 🚀 Deploy PeriodTracker to InfinityFree (free public hosting)

This puts your PHP + MySQL app on the internet so **anyone, anywhere** can use it.
Budget ~20 minutes. You'll get a free URL like `https://yourname.rf.gd`.

> Vercel/Netlify can't run this app (no PHP, no MySQL). InfinityFree runs both, free.

---

## Before you start
On your PC, make sure the Composer dependencies exist (needed for the PDF report):
```bash
cd /path/to/periodtracker && composer install
```
This creates the `vendor/` folder. You'll upload it with everything else.

---

## Step 1 — Create the hosting account
1. Go to <https://infinityfree.com> → **Sign Up** (free, no card).
2. In the dashboard click **Create Account** (or "New Site").
3. Choose a subdomain (e.g. `sunayna-tracker.rf.gd`) or a free domain. Submit.
4. Wait ~5 minutes for it to activate.

## Step 2 — Create the database
1. In your site's control panel open **MySQL Databases**.
2. Create one (e.g. name suffix `cse370`). It shows you four values — **copy them**:
   - **Host** — like `sqlXXX.infinityfree.com` (NOT `localhost`)
   - **Database name** — like `epiz_12345678_cse370`
   - **Username** — like `epiz_12345678`
   - **Password** — the one you set

## Step 3 — Import the database
1. In the control panel open **phpMyAdmin** for that database.
2. On the left, **click your `epiz_..._cse370` database first** (important).
3. Top menu → **Import** → **Choose File** → select **`project_group10.sql`**, then
   **`sample_data.sql`** if you want the demo accounts
   (in this project — it already has all tables, seed data, and demo accounts).
4. Scroll down → **Go**. You should see success messages.

## Step 4 — Point the app at the hosted database
Copy **`config.sample.php`** to **`config.php`** and replace the four values with the ones from Step 2:
```php
$servername = "sqlXXX.infinityfree.com";      // Host
$username   = "epiz_12345678";                // Username
$password   = "your-db-password";             // Password
$dbname     = "epiz_12345678_cse370";         // Database name
```
Save it.

## Step 5 — Upload the files
Use the control panel's **Online File Manager** (or an FTP app like FileZilla with
the FTP details from the control panel).
1. Open the **`htdocs`** folder on the server.
2. If there's a default `index2.html` / placeholder, delete it.
3. Upload **everything** from `E:\xampp\htdocs\CSE370Project`, **including**:
   - all `.php` files, `assets/`, `partials/`, `books/`
   - **`vendor/`** ← required for the PDF report (FTP is faster than the web
     file manager for this folder — it has many files)
   - You can skip `.git/`, `*.claudebak`, `start.bat`, `stop.bat`, `_*` temp files.

## Step 6 — Open your site 🎉
Visit your URL (e.g. `https://sunayna-tracker.rf.gd`).
- Register a fresh account, **or** log in with a demo account:
  `sunayna@demo.test` / `Password1`

Share the link — anyone can now sign up and use it.

---

## Troubleshooting
| Problem | Fix |
|--------|-----|
| "Connection failed" | Re-check the 4 values in `config.php` (host is NOT localhost). |
| Import error about `CREATE DATABASE` | Create the database in the panel first, then import the tables only. |
| Report/PDF page errors | `vendor/` wasn't uploaded — upload it via FTP. |
| Blank page | Wait for account activation; try again in a few minutes. |
| Site shows a parking/ad page | DNS still propagating — wait, then hard-refresh. |

## Keeping it updated
After changing code locally, re-upload the changed files via the File Manager/FTP.
(There's no automatic GitHub→InfinityFree deploy on the free plan.)
