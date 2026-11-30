# 🔍 ReClaim: Campus Lost & Found System

**A containerized web application that helps students and staff report, search for and claim lost items.**
Platform Technologies Final Project: Containerized Web Application

> Group No.3: Course & Section: BSIT 2-D
> Members: TENORIO, FRANCIS JAMES ROTONI, HILOT, BRYAN DATILES, ARTEZUELA, ROGELIO BANDOL, BUSTAMANTE, JIMRICK AVILA, TUPAS III, PURISMO CONSUL
GitHub: https://github.com/Graves563/Reclaim
Docker Hub: https://hub.docker.com/r/sammano5/reclaim
---

## 1. About the Project

**Problem.** On campus, lost IDs, phones, wallets and umbrellas are reported through scattered Facebook posts, group chats and notes at the guard house. Finders don't know who the owner is, owners don't know where to look, and many items are never returned.

**Solution.** ReClaim puts every lost and found report in one searchable website. Finders post what they found, owners post what they lost, and owners prove an item is theirs through a **claim** that the finder approves. Email notifications keep both sides updated.

**Intended users.** Students, faculty and staff of the campus, plus an administrator who manages reports.

## 2. Features

| Feature | Description |
|---|---|
| Home page | Search bar, live statistics, how-it-works, recently lost and found items |
| Accounts | Sign up, log in with email **or** username, profile, change password |
| Forgot password | Secure one-time reset link sent by email (expires in 30 minutes) |
| Report item | Lost or found, category, location, date, description, **photo upload** |
| Browse & search | Filter by Lost/Found, category, status; keyword search; pagination |
| Item details | Photo, facts, description, poster |
| Claims | "This is mine" (found items) / "I found it" (lost items) with proof; poster approves or declines |
| Returned status | Approving a claim marks the item **Returned** and declines other claims (database transaction) |
| My Dashboard | My reports, claims waiting for my review (with badge), claims I sent |
| Email notifications | Welcome, new claim, claim approved/declined, password reset, contact message |
| Admin panel | Statistics (by category, hot-spot locations, recovery rate), manage all items (archive/restore/delete), users (promote/delete), contact messages |
| About & Contact | About with "Read more", contact form saved to the database |
| Responsive | Works on phones (hamburger menu) |

## 3. Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3 (custom, responsive), vanilla JavaScript |
| Backend | PHP 8.3 (MySQLi, prepared statements) |
| Database | MySQL 8.0 |
| Web server | Apache 2 (`php:8.3-apache` image) |
| Email (testing) | Mailpit (catches all outgoing email) |
| DB admin | phpMyAdmin |
| Containerization | Docker, Docker Compose |

## 4. Project Structure

```
reclaim/
├── Dockerfile                 # builds the web app image
├── docker-compose.yml         # web + db + phpmyadmin + mailpit
├── .env.example               # sample settings (copy to .env)
├── .dockerignore / .gitignore
├── docker/
│   ├── apache-reclaim.conf    # Apache security rules
│   └── php.ini                # PHP settings (timezone, upload limits)
├── database/
│   └── init.sql               # tables + demo data (runs on first start)
├── src/                       # the application (copied into the image)
│   ├── includes/              # db_connect, functions, mailer, header/footer
│   ├── assets/                # CSS, logo, illustration
│   ├── uploads/               # item photos (Docker volume)
│   ├── index.php              # home
│   ├── login.php, register.php, logout.php, forgot_password.php, reset_password.php
│   ├── items.php, item.php, report.php
│   ├── claim_action.php, item_action.php
│   ├── dashboard.php, profile.php, admin.php
│   ├── about.php, contact.php
│   └── health.php             # used by Docker HEALTHCHECK
├── CHANGES.md                 # what was changed from the original project
└── DEMO_GUIDE.md              # presentation script + Q&A
```

## 5. Docker Architecture

```
                       Your browser
     :8080 (app)        :8081 (phpMyAdmin)       :8025 (Mailpit inbox)
         │                     │                         │
┌────────┼──────── Docker network: reclaim_default ──────┼──────────┐
│ ┌──────▼───────┐       ┌─────▼────────┐         ┌──────▼───────┐  │
│ │ reclaim-web  │──SQL─▶│ reclaim-db   │◀────────│ reclaim-     │  │
│ │ PHP + Apache │ :3306 │ MySQL 8.0    │         │ phpmyadmin   │  │
│ │              │       │ vol: db_data │         └──────────────┘  │
│ │ vol: uploads │       └──────────────┘                           │
│ │              │──SMTP :1025──────────────────▶ reclaim-mailpit   │
│ └──────────────┘                                                  │
└───────────────────────────────────────────────────────────────────┘
```

## 6. How to Run

### Requirements
- **Docker Desktop** (Windows/Mac) or Docker Engine + Compose (Linux)

### Steps
```bash
# 1. Get the code
git https://github.com/Graves563/Reclaim
cd ReClaim

# 2. Create the environment file
copy .env.example .env        # Windows
# cp .env.example .env        # Mac/Linux

# 3. Build and start all 4 containers
docker compose up -d --build

# 4. Check status (web should become "healthy")
docker compose ps
```

| Service | URL |
|---|---|
| **ReClaim** | http://localhost:8080 |
| Mailpit (see sent emails) | http://localhost:8025 |
| phpMyAdmin | http://localhost:8081 (server `db`, user `reclaim`, password from `.env`) |

### Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin | `admin@reclaim.local` | `admin123` |
| Student | `juan@reclaim.local` | `password123` |
| Student | `maria@reclaim.local` | `password123` |

> First start takes about 30 seconds while MySQL creates the tables from `init.sql`.

### Stop / reset
```bash
docker compose stop        # pause (data kept)
docker compose start       # resume
docker compose down        # remove containers (data + photos kept in volumes)
docker compose down -v     # remove everything incl. database and photos (fresh demo)
```

## 7. Plain Docker Commands (without Compose)

```powershell
docker build -t reclaim-web:1.0 .
docker network create reclaim-net

docker run -d --name db --network reclaim-net `
  -e MYSQL_ROOT_PASSWORD=rootpass123 -e MYSQL_DATABASE=reclaim `
  -e MYSQL_USER=reclaim -e MYSQL_PASSWORD=reclaimpass123 `
  -v reclaim_db:/var/lib/mysql `
  -v "${PWD}/database/init.sql:/docker-entrypoint-initdb.d/init.sql:ro" mysql:8.0

docker run -d --name mailpit --network reclaim-net -p 8025:8025 axllent/mailpit

docker run -d --name reclaim-web --network reclaim-net -p 8080:80 `
  -e DB_PASSWORD=reclaimpass123 -v reclaim_uploads:/var/www/html/uploads `
  reclaim-web:1.0
```

## 8. Useful Docker Commands

| Command | Purpose |
|---|---|
| `docker compose ps` | Status and health of the 4 containers |
| `docker compose logs -f web` | Apache/PHP logs |
| `docker exec -it reclaim-web bash` | Shell inside the web container |
| `docker exec -it reclaim-db mysql -u reclaim -p reclaim` | MySQL prompt |
| `docker images` | List images (`reclaim-web`, `mysql`, `phpmyadmin`, `mailpit`) |
| `docker volume ls` | `reclaim_db_data` and `reclaim_uploads` |
| `docker inspect reclaim-web` | Ports, env vars, mounts, health |
| `docker stats` | Live CPU/RAM per container |

## 9. Publishing

### Docker Hub
```bash
docker login
docker tag reclaim-web:latest <dockerhub-username>/reclaim:1.0
docker push <dockerhub-username>/reclaim:1.0
```

### GitHub
```bash
git add .
git commit -m "Finish ReClaim lost & found system + Docker"
git push
```
`.env` and uploaded photos are excluded by `.gitignore`.

## 10. Environment Variables

| Variable | Used by | Purpose |
|---|---|---|
| `APP_PORT`, `PMA_PORT`, `MAIL_UI_PORT` | compose | Host ports (8080 / 8081 / 8025) |
| `MYSQL_ROOT_PASSWORD` | db | MySQL root password |
| `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` | db + web | Database and app account |
| `DB_HOST` | web | `db` (service name on the Docker network) |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM` | web | SMTP server (Mailpit) for outgoing email |
| `APP_URL` | web | Base URL used in email links |

## 11. Troubleshooting

| Problem | Fix |
|---|---|
| `port is already allocated` | XAMPP or another app uses that port. Stop it, or change `APP_PORT` in `.env` |
| "can't reach the database yet" | MySQL is still starting. Wait 30 seconds and refresh. Check with `docker compose logs db` |
| No demo data / want a reset | `docker compose down -v` then `docker compose up -d --build` |
| Code changes don't appear | `docker compose up -d --build` |
| Emails not showing | Open http://localhost:8025; check `docker compose logs web` for `[mail]` errors |
| Photo upload fails | Max 3 MB; JPG, PNG, WEBP or GIF only |

## 12. Credits
- Original ReClaim concept, login/register pages and page designs by the group members (see `CHANGES.md`).
- Base images: [`php:8.3-apache`](https://hub.docker.com/_/php), [`mysql:8.0`](https://hub.docker.com/_/mysql), [`phpmyadmin:5`](https://hub.docker.com/_/phpmyadmin), [`axllent/mailpit`](https://hub.docker.com/r/axllent/mailpit).
- Fonts: Poppins and Coiny (Google Fonts, SIL Open Font License).
- Completed with the help of AI tools, as allowed by the course AI policy. All members reviewed and understand the code and Docker configuration.
