# Pantry Buddy — CLAUDE.md

Context for Claude Code (and teammates) working in this repo.

## What this is

Pantry Buddy is a food inventory and waste-reduction web app for a university database systems course (final project deliverable). Users track the food they own (where it's stored, how much is left, when it expires), get notified when items are about to expire, log what they eat or throw away, and see recipes ranked by how many of their expiring ingredients they use.

Team: Adrian McKnight (qbu5ef), Radwan Khan (vef9rj), Areeb Khan (fww2je), Zaylie Tamashiro (gqv7zm).

**Deadline: Monday 7 Dec 2026, 10:00 AM ET. No late submission, no extension.** The demo must use the exact submitted code (tag `final`); no changes after the deadline.

## Stack and hosting

- PHP + MySQL (web app). No framework; plain PHP with PDO.
- Hosting: **GCP.** Database on **Cloud SQL (MySQL 8)**; app on **App Engine standard (PHP runtime)**. See "GCP deployment" below.
  - Follow the course's own GCP setup guide where it gives specific steps; this file lists the pitfalls.
  - Extra credit (5 + 5) is all-or-nothing and requires the *entire* demo to use the GCP database and the GCP-hosted app.
  - Fallback if App Engine deployment isn't working by Sunday: run the app locally against Cloud SQL (keeps the DB extra credit).
- Develop against the shared Cloud SQL database from the start (no local copies).

## Repo layout

```
sql/
  setup.sql      schema, triggers, stored procedures, views (source of truth for the schema)
  seed.sql       realistic sample data
  grants.sql     MySQL users and GRANT/REVOKE statements
app/                    the deployed directory (run `gcloud app deploy` from here)
  app.example.yaml      template; copy to app.yaml (gitignored) and fill in DB credentials
  .gcloudignore         controls what gets uploaded to App Engine (does NOT include .gitignore)
  config.example.php    template; copy to config.php (gitignored); local development only
  index.php             front controller / router (App Engine sends every request here)
  includes/db.php       db(): shared PDO connection (env vars on App Engine, config.php locally)
  includes/auth.php     session start, require_login(), login_user(), CSRF helpers
  includes/helpers.php  e() (htmlspecialchars), redirect(), flash messages, post_string()
  includes/header.php   shared <head> + nav bar (every page includes it)
  includes/footer.php   closes the page, loads Bootstrap JS + assets/js/app.js
  pages/*.php           one file per page/feature, loaded by index.php
  assets/               static CSS/JS served directly by App Engine
docs/                   assignment PDFs and milestone reports
README.md               full deploy + run instructions (graders may deploy it themselves)
```

`app/config.php` and `app/app.yaml` hold real credentials and are in `.gitignore`. **Never commit passwords or hostnames with credentials.**

Frontend: server-rendered HTML from PHP, Bootstrap 5 (CDN) for styling, plain JavaScript for dynamic behavior. No frontend framework or build step.

Adding a page: create `app/pages/<name>.php`, add its URL to `$routes` in `app/index.php`, and add a nav link in `header.php` if it's a top-level page. POST requests are CSRF-checked centrally in `index.php`; every form must include `<?= csrf_field() ?>`.

## Hard requirements (from the assignment rubric)

The app must, through the UI only (no phpMyAdmin/CLI):
- **Retrieve, add, update, delete** data (15 pts each).
- **Sort, search, and filter** (we do all three; any one is required). A CSV export is a cheap extra.
- **Multiple simultaneous users** without interference (tested with two browsers, two accounts).
- **Returning users** log back in and see/manipulate their existing data.
- **Use at least 10 normalized tables.** We have 11; every one must be used by some feature.
- **Dynamic behavior**: the UI responds to input (e.g., highlight expiring items, live filter).
- **Database-level security** (GRANTs, separate MySQL users) and **application-level security** (auth, hashing, access control).
- **One connected app**: every feature reachable through the nav bar; never require typing a URL.
- If the app can't connect to MySQL at the demo, the whole application score is zero.

## Schema (11 tables)

Defined in `sql/setup.sql`. `User` is quoted with backticks everywhere.

| Table | Columns | Notes |
|---|---|---|
| `User` | UID PK, Username UNIQUE, PassHash, ProfilePicPath NULL, Email UNIQUE | |
| FoodCategory | CID PK, Category, Description | dairy, fruit, meat, … |
| Food | FID PK, FDCID NULL, FoodName, FoodPic, Calories (≥0) | FDCID = USDA FoodData Central ID |
| Location | LID PK, Location UNIQUE | fridge, freezer, pantry |
| FoodItem | IID PK, UID, FID, CID, LID, Uploaded, PurchaseDate, ExpirationDate, Amount, Unit | a user's owned item; CHECK Expiration ≥ Purchase |
| FoodConsumption | FCID PK, IID, ConsumptionType, Date, Amount, Unit | eaten / wasted log; CASCADE on IID |
| Status | IID PK/FK, Favorited, Updated | 1:1 with FoodItem; CASCADE |
| Recipe | RID PK, RecipeName, Instructions, CookingTime (≥0) | |
| RecipeIngredient | (RID, FID) PK, Amount (>0), Unit | |
| Notifications | NID PK, UID, Scheduled, Message, IsSent, IsRead, Type | |
| RelatedTo | (IID, NID) PK | links notifications to items; CASCADE both |

Existing trigger `ExpirationNear` (AFTER INSERT ON FoodItem): creates the item's Status row, and if it expires within 3 days, inserts a Notification and a RelatedTo row.

### Schema fixes to apply (vs. Milestone 2)

1. `User.PassHash` → `VARCHAR(255)`; use PHP `password_hash()` / `password_verify()` (bcrypt). Not raw SHA-256.
2. `Food.FDCID` → nullable (users can add foods without an FDC ID).
3. `FoodItem` CHECK `Amount > 0` → `Amount >= 0`. Items at 0 are "used up": hidden from inventory, kept for history (deleting would cascade away consumption records).
4. Consumption triggers on FoodConsumption:
   - BEFORE INSERT: `SIGNAL` an error if NEW.Amount exceeds the item's remaining Amount.
   - AFTER INSERT: subtract NEW.Amount from FoodItem.Amount.
5. Stored procedure (e.g. `RefreshExpiryNotifications(p_uid)`), called at login: inserts notifications for the user's items expiring within 3 days that have no expiration notification yet (check via RelatedTo). Include the food name in the message via `CONCAT`.
6. AFTER UPDATE ON FoodItem trigger: touch `Status.Updated` so edits are reflected.
7. Optionally update `ExpirationNear` to include the food name in its message.

After any change to `setup.sql`, tell the team — everyone shares one database.

## Feature → table map

| Feature | Tables |
|---|---|
| Register / login / profile | `User` |
| Inventory list (sorted by expiration, search by name, filter by location/category) | FoodItem, Food, FoodCategory, Location, Status |
| Add / edit / delete item | FoodItem (+ Status, Notifications, RelatedTo via trigger) |
| Add a new food when it's not in the list | Food |
| Mark eaten / wasted (partial amounts) | FoodConsumption (triggers update FoodItem) |
| Favorite an item | Status |
| Notifications (list, mark read, delete) | Notifications, RelatedTo |
| Recipes ranked by expiring ingredients used | Recipe, RecipeIngredient, FoodItem, Food |

## Coding conventions

- **PDO prepared statements for every query.** No string-interpolated SQL, ever.
- **Every query on user data filters by the session user**: `WHERE ... UID = :uid` using `$_SESSION['uid']`, never a UID from the request. Updates/deletes include `AND UID = ?` (join through FoodItem where needed).
- `ORDER BY` / sort columns come from a whitelist in code, never directly from user input.
- Every page except login/register calls `require_login()` first; unauthenticated users are redirected to login.
- Escape all output with `htmlspecialchars()`.
- `session_regenerate_id(true)` on login; destroy the session on logout.
- POST for anything that changes data; include a CSRF token if time allows.
- Every page includes `header.php` so navigation is consistent.
- Keep each feature in its own file(s) to minimize merge conflicts.

## Database-level security (`sql/grants.sql`)

Separate MySQL users, least privilege. Planned:
- `pb_app` (used by the web app, end users): SELECT/INSERT/UPDATE/DELETE on `User`, FoodItem, FoodConsumption, Status, Notifications, RelatedTo; SELECT (+ INSERT on Food) on Food, FoodCategory, Location, Recipe, RecipeIngredient; EXECUTE on the procedure. No DDL.
- `pb_dev_read`: read-only developer account (SELECT on all tables).
- `pb_dev_admin`: full developer account for schema changes.

Triggers/procedures run with definer rights, so `pb_app` can be denied direct writes where the trigger handles them. Keep the exact GRANT/REVOKE statements in `grants.sql`; they go in the report.

## GCP deployment

### Cloud SQL (database)
- MySQL 8, smallest instance (Enterprise edition, sandbox/development preset) to conserve credits. Stop it after grading.
- **Before running `setup.sql`, set the database flag `log_bin_trust_function_creators = on`** (console: instance → Edit → Flags). Cloud SQL has no SUPER privilege and binary logging is on, so CREATE TRIGGER / CREATE PROCEDURE fail with error 1419 without it.
- Don't put `DEFINER=` clauses in `setup.sql`; create objects while logged in as the admin user.
- Local development connects over the instance's public IP; each developer adds their IP under *Connections → Authorized networks* (or uses the Cloud SQL Auth Proxy).
- Create the MySQL users from `grants.sql` (pb_app, pb_dev_read, pb_dev_admin); Cloud SQL allows CREATE USER / GRANT.

### App Engine (app)
- `app.yaml` uses the standard PHP runtime (`runtime: phpXX`, matching the course guide or the latest supported version).
- **All requests go to `index.php`** (the front controller). It maps the URL path to a whitelisted page file in `pages/`, returning 404 for anything else. Never `require` a path built from raw user input. Static assets (CSS/JS/images) are served via `handlers` in `app.yaml`.
- **Set `automatic_scaling: max_instances: 1`.** PHP file sessions live on a single instance; a second instance would log users out at random.
- The filesystem is read-only: no file uploads. Store image URLs (e.g., `ProfilePicPath`, `FoodPic`) instead of uploaded files.
- On App Engine, connect via the Unix socket `/cloudsql/PROJECT:REGION:INSTANCE` (App Engine standard provides it automatically; `beta_settings` is only for the flexible environment). Locally, connect via public IP. `includes/db.php` picks the DSN: if `GAE_ENV` is set it uses the socket and env vars, otherwise it reads `app/config.php`.
- Credentials for App Engine go in `app/app.yaml` `env_variables`; that file is **not committed** (commit `app.example.yaml`). `config.php` is excluded from the upload by `.gcloudignore`; it isn't needed there.
- `app/.gcloudignore` is written by hand on purpose. Without it, gcloud generates one that includes `.gitignore` and would skip gitignored files.
- Deploy with `gcloud app deploy` from `app/`. Deploy a minimal login page early (Saturday) to surface problems.

### For the report
- Screenshot(s) of the Cloud SQL instance and its tables (−2 if missing).
- The App Engine URL (−2 if missing).

## Git workflow

- Shared foundation (db.php, auth.php, header.php, config.example.php) lands on `main` first.
- One short-lived branch per feature area; merge to `main` at least twice a day; pull before starting work.
- Final: `git tag final && git push --tags` Sunday night. The report links to that tag; the demo runs that tag.
- Repo must be accessible to graders (public, or TAs added). Test the link in a private window.

## Report checklist (single PDF, all four names + computing IDs, GitHub link)

- Final E-R diagram and final CREATE TABLE statements.
- Where the database is hosted; where the app is hosted; complete deploy/run steps (mirror README).
- Advanced SQL: how `ExpirationNear`, the consumption triggers, the notification procedure, and CHECK constraints are used by app features.
- DB-level security: who each MySQL user is for (developers vs. end users), plus the GRANT/REVOKE statements.
- App-level security: discussion + code snippets (password hashing, login guard, UID-scoped queries, prepared statements).
- GCP screenshots + app URL if going for extra credit.
- Each member also submits the individual reflection/peer evaluation form separately.

## Demo (15 min: 10 demo + 5 Q&A; all four members present)

Show: register/login, add an item expiring tomorrow (trigger creates notification), search/filter/sort, edit, consume part of an item, try to consume too much (error), delete, recipes ranking, two browsers with two users at once, log out and back in. Be ready to explain the code, SQL, and DB connection.
