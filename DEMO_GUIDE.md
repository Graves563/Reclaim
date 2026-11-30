# ReClaim: Demo & Defense Guide

The instructor grades: Docker works (30), app features work (25), Dockerfile/config (20), technical accuracy (15), documentation/presentation (10). They will also ask each of you to **explain** the Docker setup, so go through Part 5 together.

---

## Part 1: Before Presentation Day

- [ ] Docker Desktop installed and "Engine running". **Stop XAMPP** (it also uses MySQL/Apache ports).
- [ ] Run `docker compose up -d --build` at home first. It downloads 4 images, and after that they're cached, so the class demo works even on slow Wi-Fi. Run `docker compose down -v` afterwards for a fresh demo.
- [ ] Push to GitHub and Docker Hub (README section 9).
- [ ] Take the photo documentations (Part 4).
- [ ] Prepare a phone photo (for example a calculator or umbrella) to upload during the demo.
- [ ] Record a backup video.
- [ ] Print and bring the rubric.

## Part 2: Suggested Flow (about 12 minutes)

Open 3 browser windows ahead of time: **normal window** (Juan), **incognito window** (Maria), and a tab with **Mailpit** (localhost:8025).

| # | Who | What to show / say |
|---|---|---|
| 1 | Member 1 | **Problem → solution.** Scattered FB posts vs one searchable lost & found. Briefly mention what was unfinished and what you completed (see `CHANGES.md`). |
| 2 | Member 2 | **Dockerfile** walkthrough (Part 3A). |
| 3 | Member 2 | Live: `docker compose up -d --build` → `docker compose ps` (4 containers, web **healthy**) → `docker images`. |
| 4 | Member 3 | **docker-compose.yml** walkthrough (Part 3B): 4 services, ports, environment, volumes, healthcheck. |
| 5 | Member 4 | **Home page** (stats, recent items) → **Browse** (filter "Found", search "calculator"). |
| 6 | Member 4 | Window 1: log in as **juan** → **Report item** → "I found something", upload a photo → it appears on Browse. |
| 7 | Member 4 | Window 2 (incognito): log in as **maria** → open Juan's item → **"This item is mine"** with proof. |
| 8 | Member 1 | **Mailpit** tab: show the "New response" email Juan received. |
| 9 | Member 1 | Window 1: the badge shows a new claim → Dashboard → **Approve** → item shows **✓ Returned**. Window 2: Maria now sees Juan's contact details, and Mailpit shows her "approved" email. |
| 10 | Member 3 | **Forgot password**: request a reset for maria → open the link from Mailpit → set a new password → log in. |
| 11 | Member 2 | Log in as **admin** → Admin panel: stats, archive an item, Messages tab. Open **phpMyAdmin** and show the `items` and `claims` tables. |
| 12 | Member 3 | **Persistence**: `docker compose down` → `docker compose up -d` → the uploaded photo and data are still there (volumes `db_data` and `uploads`). |
| 13 | All | Benefits of containerization (Part 6), then Q&A. |

## Part 3: Explaining the Configuration

### A. Dockerfile

| Instruction | Explanation |
|---|---|
| `FROM php:8.3-apache` | Official image with PHP 8.3 **and** Apache already installed and configured. |
| `RUN docker-php-ext-install mysqli` | Installs the **MySQLi** extension. Our code (like the original `db_connect.php`) uses mysqli to talk to MySQL. |
| `RUN cp php.ini-production …` / `COPY docker/php.ini …` | Production PHP settings, plus ours: timezone Asia/Manila, upload limit 4 MB, hide PHP version. |
| `COPY docker/apache-reclaim.conf …` + `RUN a2enconf zz-reclaim` | Adds Apache security rules: no PHP execution inside `uploads/`, block direct access to `includes/`, no folder listing. `a2enconf` enables the config. |
| `ENV DB_HOST=db …` | Default environment variables (overridden by compose/.env). |
| `COPY src/ /var/www/html/` | Copies the app into Apache's web root. |
| `RUN mkdir … && chown -R www-data …` | Apache runs as user `www-data`, which needs permission to save uploaded photos. |
| `EXPOSE 80` | Documents that Apache listens on port 80. |
| `HEALTHCHECK … health.php` | Docker checks every 30 seconds that PHP and MySQL respond, so `docker compose ps` shows *healthy*. |
| (no `CMD`) | Inherited from the base image: `apache2-foreground` starts Apache. |

### B. docker-compose.yml

- **4 services**: `web` (built from our Dockerfile), `db` (mysql:8.0), `phpmyadmin`, `mailpit`.
- **ports** `"8080:80"`: host:container. Each service gets its own host port (8080, 8081, 8025). MySQL (3306) and SMTP (1025) are **not** published, so they can only be reached from inside the Docker network, which is more secure.
- **environment**: values like `${MYSQL_PASSWORD}` come from the `.env` file, so no passwords are in the source code.
- **`DB_HOST: db` / `MAIL_HOST: mailpit`**: containers reach each other **by service name** through Docker's internal DNS.
- **volumes**:
  - `db_data:/var/lib/mysql`: database files survive container removal.
  - `uploads:/var/www/html/uploads`: uploaded photos survive rebuilds.
  - `./database/init.sql:/docker-entrypoint-initdb.d/init.sql`: a **bind mount**. MySQL runs it automatically on the very first start to create tables and demo data.
- **healthcheck + `depends_on: condition: service_healthy`**: `web` waits until MySQL actually accepts connections.
- **restart: unless-stopped**: containers restart automatically after a crash.

### C. From XAMPP to Docker (good to mention)
Original: `mysqli_connect("localhost", "root", "", "ReClaim")`.
Now: `src/includes/db_connect.php` reads `getenv('DB_HOST')`, `getenv('DB_PASSWORD')` and so on. Inside Docker, MySQL is **another container**, so the host is `db`, not `localhost`.

## Part 4: Photo Documentation (at least 3)

1. Terminal: `docker compose up -d --build` finished + `docker compose ps` showing **4 containers** (web healthy).
2. **Docker Desktop**: Containers tab (reclaim stack running) + Images tab + Volumes tab.
3. **Browser** at localhost:8080 showing ReClaim with an uploaded item, next to the terminal.
4. *(bonus)* Mailpit showing a password reset email; phpMyAdmin showing the `items` table; GitHub and Docker Hub repository pages.

## Part 5: Likely Instructor Questions

**Image vs container?**
Image = read-only template built from the Dockerfile (PHP + Apache + our code). Container = a running instance of that image.

**Why 4 containers instead of 1?**
One process per container is Docker best practice. Each service can be updated, restarted or scaled separately, and we use official images for MySQL, phpMyAdmin and Mailpit instead of installing them ourselves.

**What is Mailpit and why do you need it?**
A fake SMTP server for development. The app really sends emails (password reset, claim notifications), and Mailpit catches them and shows them in a web inbox at localhost:8025, so no real email account is needed. In production you'd point `MAIL_HOST` to a real SMTP server without changing code.

**Why `DB_HOST=db` and not `localhost`?**
Inside the web container, `localhost` is the web container itself. MySQL runs in the `db` container, and Docker's DNS resolves the name `db`.

**What happens to data and photos if you delete the containers?**
They're stored in the named volumes `db_data` and `uploads`, so they stay. `docker compose down -v` deletes them.

**What's the difference between the two kinds of volumes you use?**
`db_data` / `uploads` are **named volumes** managed by Docker. `./database/init.sql` is a **bind mount**: a file from our project folder mapped into the container.

**When does `init.sql` run?**
Only when the MySQL data folder is empty (the first start). That's why `down -v` is needed to re-run it.

**How is the app protected from attacks?**
Prepared statements (no SQL injection), `htmlspecialchars` output escaping (no XSS), CSRF tokens on all forms, POST-only actions, ownership checks, `session_regenerate_id` on login, bcrypt passwords, and upload validation with `finfo` (real file type) plus random names. Apache refuses to run PHP in `uploads/`.

**How does the forgot password work?**
It generates a random 64-character token and stores only its SHA-256 hash with a 30-minute expiry, then emails the link. The link works once. The original version let anyone set a new password with just an email, which was insecure.

**What happens when a claim is approved?**
In one **transaction**: the claim is set to approved, other pending claims to rejected, and the item to resolved. Then the claimant gets an email with the poster's contact details.

**How would you deploy it publicly?**
Push the image to Docker Hub. On a cloud server with Docker, copy `docker-compose.yml` + `.env`, set `image:` to the Docker Hub image, set `APP_URL` to the real domain and `MAIL_HOST` to a real SMTP server, then run `docker compose up -d`.

## Part 6: Benefits of Containerization

1. **No more XAMPP setup**: anyone can run the full system (PHP, Apache, MySQL, phpMyAdmin, mail server) with one command.
2. **Consistency**: the same PHP version, extensions and config on every laptop and server.
3. **Isolation**: each service runs separately, so there are no port or version conflicts with other software.
4. **Portability**: push to Docker Hub, then pull and run anywhere.
5. **Persistence with volumes**: containers can be rebuilt without losing data.
6. **Lightweight and fast**: containers start in seconds and use less memory than virtual machines.
