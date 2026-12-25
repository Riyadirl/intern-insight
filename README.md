# Intern Insight

Bangladesh's internship launchpad — discover internships, prove your skills with
timed quizzes employers actually see, and grow with courses, lectures, a resume
builder and career counseling. Built for students and the teams who hire them.

## Live demo

> **Live link: https://intern-insight-htzr.onrender.com** — explore instantly, no sign-up
> needed (one-click demo intern / employer / admin), or register a real account.
> Render free tier: first load after idle can take ~30–60 seconds while the
> service wakes; demo data resets on redeploy.

| Demo account | Email | Password |
|---|---|---|
| Intern | `intern@demo.interninsight.app` | `demo1234` |
| Employer | `employer@demo.interninsight.app` | `demo1234` |
| Admin | `admin@demo.interninsight.app` | `demo1234` |

Demo mode is controlled by the `DEMO_MODE` env var (default on). Set
`DEMO_MODE=false` for a real deployment — demo buttons disappear, the demo
route returns 403, and demo accounts can't log in manually. Real
register/login always works.

## Features

**For interns**
- Public internship discovery — search + filters (category, location, type,
  stipend, skills), saved jobs, saved searches
- Rich profile (education, skills, experience, preferences) with strength meter
- Timed skill quizzes with instant feedback, review, strengths dashboard —
  best score auto-attaches to applications as a pre-application assessment
- Application pipeline tracking: applied → shortlisted → interview → offered
- Course catalog with enrollment + progress, lecture/webinar seat booking
- Resume builder with live preview and print / save-as-PDF
- Career counseling requests, company feedback/ratings

**For employers**
- Post/edit/close internship circulars with stipend, skills and deadline
- Applicant pipeline sorted by verified skill score, one-click status moves
- Analytics dashboard: circulars, applications, views, conversion, pipeline chart

**For admins**
- Users (roles, delete), jobs, quizzes (+ question builder), courses,
  articles/blogs, counseling queue

**Platform**
- Demo-first exploration + real auth (hashed passwords, role guards, CSRF,
  prepared statements, escaped output, hardened sessions)
- Auto-seeded realistic demo data: 8 companies, 12 internships, 4 quizzes,
  6 courses, lectures, articles, applications at every pipeline stage
- Premium hand-crafted UI — design system, gradients, cards, charts, toasts,
  fully responsive, zero CDN dependencies

## Tech stack

- **PHP 8.3** (no framework, no Composer dependencies)
- **PDO** — SQLite by default (auto-migrate + seed on first run),
  MySQL via `DB_DSN` / `DB_USER` / `DB_PASS`
- Hand-crafted CSS design system + vanilla JS
- **Docker** (`php:8.3-cli-alpine`, built-in server) → **Render** free tier

## Architecture

```mermaid
flowchart LR
    B[Browser] --> R[router.php]
    R --> P[Pages<br/>jobs · quizzes · courses<br/>dashboards · admin]
    P --> L[includes/layout.php<br/>premium shell]
    P --> A[includes/app.php<br/>auth · CSRF · helpers]
    A --> DB[(PDO<br/>SQLite / MySQL)]
    A -. first run .-> S[includes/seed.php<br/>demo data]
```

## Run locally (zero setup)

Requires PHP 8.1+ with `pdo_sqlite`.

```bash
git clone https://github.com/Riyadirl/intern-insight.git
cd intern-insight
php -S localhost:8000 -t . router.php
# open http://localhost:8000 — database creates + seeds itself
```

Optional config via environment (see `.env.example`): `DEMO_MODE`,
`DB_DSN`/`DB_USER`/`DB_PASS` for MySQL, `DB_PATH` for a custom SQLite file.

## Deploy on Render (free)

1. Push this repo to GitHub.
2. On [Render](https://render.com): **New → Blueprint**, pick the repo —
   `render.yaml` defines one free Docker web service with a `/health.php`
   health check.
3. Deploy. The service URL is your live demo; add it to the Live demo
   section above.

Note: the free tier disk is ephemeral, so the SQLite database (and demo
data) resets on redeploy — perfect for a showcase. For real users, attach a
persistent disk or point `DB_DSN` at a managed MySQL/Postgres-compatible
database and set `DEMO_MODE=false`.

## Project structure

```
├── index.php            landing (hero, featured roles, companies)
├── jobs.php / job.php   discovery, filters, circular detail + apply
├── quizzes.php / quiz.php   skill quizzes, timed attempts, results
├── courses.php          catalog, enrollment, progress
├── lectures.php         webinars + seat booking
├── articles.php         insights & guides
├── dashboard.php        role-aware dashboards with charts
├── applications.php     intern pipeline / employer applicant review
├── post-job.php         employer circular create/edit/delete
├── profile.php          profile + password
├── resume.php           resume builder + printable preview
├── counseling.php       career counseling requests
├── admin.php            users / jobs / quizzes / courses / articles
├── login.php register.php demo.php logout.php
├── includes/            app.php (core) · layout.php (shell) · seed.php
├── assets/              app.css (design system) · app.js
├── Dockerfile · render.yaml · router.php · health.php
└── data/                SQLite database (auto-created, git-ignored)
```

## Security notes

- `password_hash` / `password_verify`, session regeneration on login,
  HttpOnly + SameSite cookies
- Role guards on every protected page; employers can only touch their own
  circulars/applicants; admin can't demote/delete themselves; demo accounts
  are delete-protected
- CSRF tokens on every mutation, prepared statements everywhere, all output
  escaped, `includes/` and `data/` blocked from direct web access
- No credentials in code — configuration is environment-based

## Roadmap / limitations

- Email verification + password reset, application notifications
- Employer–intern messaging after shortlist, interview scheduling
- Certificate generation for completed courses/quizzes
- Persistent database + file uploads (company logos, CV PDFs) for production
- Currently demo-grade persistence on free hosting (resets on redeploy)

---

Built as a university project, rebuilt into a production-shaped product.
