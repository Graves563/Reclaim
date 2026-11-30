# What Changed From the Original ReClaim

This explains how the original (incomplete) project was finished, so every member can explain it during the defense.

## The original project

| Original file | What it was | Problem |
|---|---|---|
| `index.php` | Login page (PHP + MySQL) | Worked, but used `user_id` while `login_user.php` used `id` |
| `register.php` | Sign-up (PHP + MySQL) | Worked; no password confirmation or validation |
| `login_user.php`, `register_user.php` | Older duplicate login/register scripts | Duplicated code, redirected to `login.html` (which doesn't exist) |
| `dashboard.php` | "Product Dashboard" | Copied from a **merch shop** template (shirts, hoodies, a fake iPhone cart), unrelated to lost & found. Archive/delete used `$_GET` with SQL built from user input (**SQL injection**) |
| `db_connect.php` | `mysqli_connect("localhost","root","","ReClaim")` | Hard-coded for XAMPP; can't work inside Docker |
| `ReClaim.html` + `style.css` | Landing/login mock-up | Static HTML, form went nowhere (`action="#"`) |
| `bandales.html/.css/.js` | Registration form | Static; JS referenced a chart/counters that don't exist on the page |
| `bandales_about.*` | About section with "Read more" | Static, generic text |
| `balquin.html/.css` | Forgot password | Asked for email **and new password** with no verification (anyone could reset anyone's password) and wasn't connected to PHP |
| `igyeanne.html/.css` | Home + Contact page | Static template text ("YourBrand", New York address) |
| `assets/img/logo.png` | Referenced logo | File was missing |
| No `.sql` file | | The database tables were never defined |

## The finished project

All pages now share one design (the original purple theme `#714489` / `#7c419c` and the **Coiny** logo font from `ReClaim.html`) and one database.

| Feature | New file(s) | Based on |
|---|---|---|
| Home page with search, stats, recent items | `src/index.php` | `ReClaim.html`, `igyeanne.html` hero |
| Login (email **or** username) | `src/login.php` | `index.php` (fixed + CSRF + session security) |
| Registration with validation | `src/register.php` | `register.php` + `bandales.html` fields |
| **Secure** forgot password: emailed one-time link, expires in 30 min | `src/forgot_password.php`, `src/reset_password.php` | `balquin.html` idea |
| Browse/search/filter lost & found items | `src/items.php` | new |
| Item details, photo, claim form | `src/item.php` | new |
| Report lost/found item with photo upload | `src/report.php` | replaces the merch "Add Product" form |
| Claims: "This is mine" / "I found it", approve/decline | `src/claim_action.php` | new |
| Mark as returned / archive / delete | `src/item_action.php` | archive/delete idea from `dashboard.php` (now safe, POST + ownership check) |
| My Dashboard (my reports, claims to review, my claims) | `src/dashboard.php` | replaces merch dashboard |
| Profile + change password | `src/profile.php` | new |
| About page with "Read more" | `src/about.php` | `bandales_about.*` |
| Contact page (messages saved to database) | `src/contact.php` | `igyeanne.html` |
| Admin panel (stats, all items, users, messages) | `src/admin.php` | new |
| Email notifications | `src/includes/mailer.php` | new (Mailpit in Docker) |
| Database schema + demo data | `database/init.sql` | new (original had none) |
| Docker | `Dockerfile`, `docker-compose.yml`, `docker/` | new |

## Removed
- `login_user.php`, `register_user.php`: duplicates of login/register.
- `tailwind.config.js`, `package.json`, `node_modules/` (Flowbite): replaced by one hand-written stylesheet (`src/assets/css/style.css`). The Tailwind CDN is not meant for production and needs internet on every page load.
- `SRC/Lost-and-Found.jpg` and `src/*.webp` / `OIP.jpg`: these looked like stock photos (one has a stock-site watermark size in its file name), so they were replaced with an original SVG illustration (`src/assets/img/hero.svg`) and logo (`src/assets/img/logo.svg`).

## Security fixes
- All SQL uses **prepared statements** (`$conn->execute_query($sql, $params)`), so there's no more SQL injection.
- All output is escaped with `e()` (htmlspecialchars) to prevent XSS.
- **CSRF tokens** on every form; state-changing actions are POST-only (no more `?delete=5` links).
- `session_regenerate_id()` after login; only owners/admins can edit or delete an item.
- Photo uploads: real file type checked with `finfo`, 3 MB limit, random file names, and Apache never runs PHP inside `uploads/`.
- Password reset tokens are random, stored only as a SHA-256 hash, single-use and expire after 30 minutes.
