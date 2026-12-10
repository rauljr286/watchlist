# Watch List 2.0

A movie and TV series watchlist built with plain PHP 8, MySQL, HTML, CSS and vanilla JavaScript. No frameworks, no React, no localStorage, no external APIs.

## Requirements

- Laragon with PHP 8.1+ (tested on PHP 8.3) and MySQL 8
- Apache running on port 80 so the app lives at `http://localhost/watchlist`

## Setup in Laragon

1. Open Laragon and click **Start All** (Apache + MySQL).
2. Import the database:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`), choose **Import**, and run
     `C:\laragon\www\watchlist\database.sql`.
   - Or from a terminal:
     ```powershell
     C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -e "source C:/laragon/www/watchlist/database.sql"
     ```
   This creates the `watchlist_db` database, all tables, 12 genres, 200 released titles and 15 upcoming movies.
3. Check `config/db.php`. The defaults are:
   - host `localhost`
   - database `watchlist_db`
   - user `root`
   - empty password
4. Open **once** in your browser:
   ```
   http://localhost/watchlist/seed.php
   ```
   This creates the demo account. It is safe to run more than once.
5. Go to:
   ```
   http://localhost/watchlist
   ```

## Demo account

The demo account is created by `seed.php`. Its credentials are intentionally not
shown in the app, the seed page, or this README. Keep them in a private note if
you need them. Visitors can create their own account from the **Create account**
screen instead.

## Public link with ngrok

Run this from the project folder:

```powershell
powershell -ExecutionPolicy Bypass -File .\serve-public.ps1
```

It starts the app on `http://localhost:8080` (using PHP's built-in server), opens
an ngrok tunnel, and prints a public URL ending in `/login.php`. Only the watchlist
folder is exposed, not the rest of Laragon.

To stop the tunnel and the PHP server:

```powershell
powershell -ExecutionPolicy Bypass -File .\stop-public.ps1
```

Notes: the free ngrok URL changes when you restart the tunnel, and browsers may
show a one-time ngrok warning page before loading the app.

## What is included

- **Create account / Sign in** with server-side validation, hashed passwords and session auth.
- **Home** with For you / Movies / TV series tabs and a vertical poster grid (200 / 170 / 30 released titles) plus Add to List.
- **Coming soon** tab for unreleased movies, ordered by release date, with a Remind Me toggle.
- **Genres** and **Genre detail** with popular-first grids and add/check toggles.
- **Live search** with case-insensitive title matching, result counts and clear button.
- **My Watchlist** with All / Pending / Watched / Reminders tabs, mark-watched and delete actions.
- **Me** with profile stats, Share App dialog, About Us, Logout and Deactivate Account.
- **About** with version and Privacy & Terms.
- Responsive layout: sidebar on desktop, bottom navigation on phones.
- Local poster images for every released title, with the gradient/initials artwork as an automatic fallback (including upcoming titles without posters yet).

## Poster images

Real posters are bundled locally in `assets/posters/{title_id}.jpg` (for example,
`assets/posters/1.jpg` is Dune: Part Two). The app never calls an external image
API at runtime. If a file is missing, the UI automatically falls back to the
gradient poster with the title initials.

Posters were sourced from IMDb/Amazon for this personal demo and remain the
property of their respective studios and rights holders. Do not redistribute
them commercially without permission.

## Project structure

```
watchlist/
├── index.php              Redirects to login or home
├── login.php              Sign in
├── register.php           Create account
├── logout.php             Ends the session
├── home.php               Trending + Coming soon grids
├── genres.php             Mood cards
├── genre.php              Genre detail grid
├── search.php             Live search page
├── watchlist.php          Saved titles, reminders + status actions
├── me.php                 Profile, stats, share sheet, deactivate modal
├── about.php              About + Privacy & Terms
├── deactivate.php         Server-side DEACTIVATE check + delete
├── seed.php               Idempotent demo account seeder
├── serve-public.ps1       Starts local PHP server + ngrok public tunnel
├── stop-public.ps1        Stops the public tunnel and local PHP server
├── router.php             Blocks setup files from public tunnel access
├── database.sql           Schema + genres + mock titles
├── config/db.php          PDO connection
├── includes/
│   ├── functions.php      Session, CSRF, queries, card renderers
│   ├── header.php         Sidebar, top search, flash messages
│   └── footer.php         Mobile nav + scripts
├── api/
│   ├── watchlist.php      JSON add/remove/remind/status/delete (CSRF)
│   └── search.php         JSON live search results (CSRF session)
└── assets/
    ├── css/style.css
    ├── js/app.js
    └── posters/              Local poster artwork ({title_id}.jpg)
```

## Security notes

- All database queries use PDO prepared statements.
- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- All forms and AJAX writes carry a CSRF token; AJAX requests are rejected with `403` without one.
- Output is escaped with `htmlspecialchars()`.
- Logged-out visitors are redirected to `login.php`; API routes return `401`.
- `watchlist` has a unique `(user_id, title_id)` key; `users.email` is unique.
- Foreign keys cascade: deleting a user deletes their watchlist rows.

## Troubleshooting

- **Database connection failed** — make sure MySQL is started and `database.sql` was imported.
- **Demo account missing** — open `http://localhost/watchlist/seed.php` again.
- **404 or blank page** — confirm Apache is running and the project is inside `C:\laragon\www\watchlist`.
- **Styles missing** — the app must be opened through Apache, not as a `file://` URL.

Test update.
