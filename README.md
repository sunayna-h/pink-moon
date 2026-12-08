# 🌸 PeriodTracker — Period Tracker & Mental Health Support Portal

A web app that helps users track their menstrual cycles, log symptoms and moods,
get cycle predictions, connect with a supportive anonymous community, reach
mental-health resources, and generate downloadable health reports for their doctor.

Built as a **CSE370 (Database Systems)** project.

---

## ✨ Features

- **Cycle calendar & predictions** — logs periods, highlights period / ovulation /
  predicted days, and estimates the next cycle from your history.
- **Symptom tracker** — log symptoms with severity and notes, grouped by date.
- **Activity & mood log** — track daily activities, mood, and a productivity score.
- **Reminders** — schedule reminders that pop up as toast notifications.
- **Community ("Cycle Buddies")** — post and comment, anonymously if you prefer.
- **Mental-health support** — browse resource PDFs and connect with psychiatrists.
- **Doctor reports** — export your full symptom history to PDF (dompdf).
- **Roles** — separate views for a *user* and a linked *partner*.
- **Dark mode** — one-tap theme toggle (🌙/☀️), remembered across visits.
- **Dashboard insights** — cycle-day, next-period countdown, average cycle
  length, and a cycle-length history chart, all at a glance.
- **Instant filters** — type to filter the Activity and Report tables live.
- **Insights hub** *(standout)* — cycle-phase companion with tailored
  Nourish / Move / Mind tips, a personal **wellness score**, a productivity
  trend chart, and a data-driven insight (e.g. which phase you're most
  productive in) computed from your own logs.
- **Crisis support (SOS)** *(standout)* — a always-available "Need help now?"
  button with confidential mental-health helplines.
- **Together — mood-social layer** *(standout)* — pick your mood to get song /
  movie / book picks, then **start an activity** (a walk, movie night, study
  sprint…) either just for yourself or **open to anyone with the same vibe**,
  who can join with one tap. Turns a solo tracker into a community.

## 🛠 Tech stack

| Layer     | Tech                                        |
|-----------|---------------------------------------------|
| Frontend  | HTML, CSS (shared design system), a little JS |
| Backend   | PHP (MySQLi, sessions)                       |
| Database  | MySQL                                        |
| Libraries | [dompdf](https://github.com/dompdf/dompdf) for PDF export (via Composer) |

The UI uses one shared stylesheet — [`assets/style.css`](assets/style.css) — and a
small progressive-enhancement script — [`assets/app.js`](assets/app.js) — so every
page shares the same look.

---

## ⚡ Quick run (no XAMPP Control Panel)

If the XAMPP Control Panel gives you trouble, just **double-click `start.bat`**.
It launches MySQL + a PHP web server with the correct paths and opens the app at
<http://localhost:8000>. Double-click **`stop.bat`** to stop.
(One-time: make sure the database is imported — see steps 3–4 below.)

## 🚀 Run locally (XAMPP)

1. **Install [XAMPP](https://www.apachefriends.org/)** and start **Apache** + **MySQL**.
2. Copy this project into your web root, e.g. `htdocs/CSE370Project`.
3. **Import the database:** open <http://localhost/phpmyadmin> → *Import* →
   choose [`project_group10.sql`](project_group10.sql) → *Go*.
   (It creates the `cse370_project` database and all tables.)
4. **Load demo data (optional, recommended for testing):** in phpMyAdmin →
   *Import* → choose [`sample_data.sql`](sample_data.sql) → *Go*.
   This creates ready-to-use accounts (**password `Password1`** for all):
   | Login email | Role | What it shows |
   |-------------|------|----------------|
   | `sunayna@demo.test` | user | Cycles, symptoms, activity, reminders, posts |
   | `maya@demo.test` | user | Community activity |
   | `alex@demo.test` | partner | Views Sunayna's calendar |
5. **Install PHP dependencies** (for the PDF report). From the project folder:
   ```bash
   composer install
   ```
6. Visit **<http://localhost/CSE370Project/index.php>** 🎉

Default DB settings (host `localhost`, user `root`, empty password) already match a
stock XAMPP install. To use different ones, copy `config.sample.php` to `config.php`
and edit it; `config.php` is git-ignored, so credentials never reach the repository.

---

## ☁️ Deploy to InfinityFree (free PHP + MySQL hosting)

> Vercel and Netlify **cannot** host this app — they don't run PHP or provide MySQL.
> InfinityFree does both, for free.

1. Create a free account at <https://infinityfree.com> and add a hosting account.
2. In the control panel open **MySQL Databases** and create one. Note the
   **host, username, password, and database name** it shows you.
3. Copy `config.sample.php` to `config.php` and paste those four values (the file has
   comments showing exactly where).
4. In **phpMyAdmin** (from the control panel) import `project_group10.sql`.
5. Upload all project files **including the `vendor/` folder** to the `htdocs`
   directory using the **File Manager** or FTP (FileZilla).
   `vendor/` isn't in this repo — run `composer install` locally first, then upload it.
6. Open your free InfinityFree URL. Done ✅

---

## 📁 Project structure

```
index.php          Landing page
login.php  register.php  logout.php     Auth
dashboard.php  partner.php               Cycle calendars (user / partner)
cycles.php  symptoms.php  activity.php   Trackers
reminders.php  community.php  support.php
report.php                               PDF export
DBconnect.php                            DB connection (reads config.php)
project_group10.sql                      Database schema + seed data
features_update.sql                      Adds mood/social tables to an existing DB
config.sample.php                        Template for your DB credentials
sample_data.sql                          Demo data for testing
insights.php  together.php               Insights hub & mood-social page
DEPLOY.md                                Step-by-step public hosting guide
partials/nav.php                         Shared top navigation (one source)
assets/style.css   assets/app.js         Shared design system
books/                                   Support resource PDFs
vendor/                                  Composer deps (not committed)
```
