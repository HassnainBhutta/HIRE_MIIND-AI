# HIRE_MIIND AI — Smart HR & Automated Recruitment Platform

An end-to-end automated recruitment platform built with **PHP 8.2+, Laravel 12, MySQL, Bootstrap 5, React 18, and Three.js**.

## Key Features
- **Role-Based Portals:** Admin, Recruiter, and Candidate authentication (Laravel Breeze) with strict `role` middleware and ownership checks.
- **Recruiter Portal:** Dashboard metrics, full Job CRUD (comma-separated skills stored as JSON), open/close toggle, and an interactive **React ATS Kanban/Cards Board** with live search, stage tabs, score filters, skill chips, and AI report modal.
- **Candidate Portal:** Public job board with keyword search & status filter, PDF CV upload (max 5 MB, strict MIME validation), authorized CV downloads, and "My Applications" stage tracker.
- **Automatic CV Filtration Pipeline:** Queued job parses PDFs with `smalot/pdfparser`, scores candidates with Gemini or OpenAI (with safe **Demo Mode fallback** when `AI_API_KEY` is blank), and auto-creates a token-secured interview when `ai_match_score >= min_match_score`.
- **Automated AI Interviewer:** Distraction-free 6-question React chat room with progress indicator, typing animation, completion screen, and automatic evaluation report (Strengths, Weaknesses, Hiring Recommendation).
- **3D SaaS Landing Page:** Dark/glassmorphic Bootstrap 5 hero with a lightweight, mouse-reactive **Three.js** neural-network sphere (graceful SVG/CSS fallback if WebGL is unavailable).

## Setup Instructions

1. **Install PHP dependencies & generate key**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Configure MySQL & migrate/seed**
   Update `DB_*` in `.env` (default local database name: `hire_mind-ai`), then run:
   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```

3. **Install & build frontend assets (React + Three.js)**
   Requires **Node.js (v18+)** and `npm`:
   ```bash
   npm install
   npm run build
   ```
   *(For development hot-reload, run `npm run dev` alongside `php artisan serve`.)*

4. **Start the application & queue worker**
   ```bash
   # Terminal 1: Web server
   php artisan serve

   # Terminal 2: Queue worker (processes uploaded CVs asynchronously)
   php artisan queue:work
   ```

## Important `.env` Variables

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hire_mind-ai
DB_USERNAME=root
DB_PASSWORD=

# Queue driver (uses the `queue_jobs` table to avoid colliding with recruitment `jobs`)
QUEUE_CONNECTION=database

# AI Configuration (provider: "gemini" or "openai")
AI_PROVIDER=gemini
AI_API_KEY=
AI_MODEL=gemini-2.0-flash
```

> **Demo Mode:** If `AI_API_KEY` is left empty (or an upstream API error occurs), `AiService` automatically falls back to a deterministic keyword-based evaluation and curated interview questions so local testing never crashes.

## Demo Login Credentials (Seeded)

All seeded accounts use the password: **`password`**

| Role | Email | Company |
| :--- | :--- | :--- |
| **Admin** | `admin@hiremind.ai` | HIRE_MIIND AI |
| **Recruiter** | `recruiter@techcorp.test` | TechCorp Solutions |
| **Candidate** | `candidate@example.test` | — |

## Testing

```bash
php artisan test
```
