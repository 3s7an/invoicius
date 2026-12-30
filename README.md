# Invoicius

Invoicing web application – invoice and client management, PDF export, scheduled automations.

**Web:** [invoicius.online](https://invoicius.online)

## Screenshots

<table>
  <tr>
    <td><img src="readme-photos/invoicius1.png" alt="Dashboard" /></td>
    <td><img src="readme-photos/invoicius2.png" alt="Invoices" /></td>
  </tr>
  <tr>
    <td><img src="readme-photos/invoicius3.png" alt="Clients" /></td>
    <td><img src="readme-photos/invoicius4.png" alt="Helpers" /></td>
  </tr>
</table>

## Stack

| Layer | Technologies |
|--------|-------------|
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Vue 3, TypeScript, Inertia.js, Tailwind CSS, PrimeVue |
| Database | MySQL 8 |
| Automations | Laravel scheduler + queue |
| Infra | Docker, GitHub Actions → GHCR → Ubuntu server |

## Features

- **Dashboard** – invoiced amount by status, overdue amount, recent invoices, helpers
- **Invoices** – list with status filters and search, create/edit (line items, VAT, recipient), status changes, PDF export with IBAN payment details and a payment QR code in one of six designs
- **Clients** – CRUD, linked to invoices
- **Helpers** – scheduled automations: automatic invoice generation, monthly report, due-date reminders (`automatization` in the code)
- **Profile** – billing details, invoice PDF design

## Architecture

```
app/
├── Automatizations/Handlers/   # handler per automation type
├── DTOs/                       # typed data between layers
├── Http/Controllers/           # thin — orchestration only (Web + Api)
├── Policies/                   # ownership enforcement
└── Services/                   # business logic (InvoiceService, AutomatizationProcessor, …)

resources/js/
├── Components/                 # shared components
├── Layouts/
└── Pages/                      # Dashboard / Invoices / Recipients / Automatizations / Profile
    └── <Feature>/
        ├── Components/
        ├── Composables/        # useXxxForm (Inertia useForm wrappers)
        └── Utils/              # defaults, helpers
```

**Automations:**
```
scheduler (daily 8:00)  →  automatizations:process  →  AutomatizationProcessor  →  Handlers  →  queued e-mails
```

## Quick start

```bash
git clone https://github.com/3s7an/invoicius.git && cd invoicius
cp .env.example .env
npm run docker:dev
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan db:seed
```

The application runs at `http://localhost:8080`, test account: `test@example.com` / `password`.

## Commands

### Development

```bash
npm run docker:dev          # starts the full dev stack (app + scheduler + queue + mysql + vite HMR)
php artisan automatizations:process   # runs due automations right now
npm run types                # regenerates resources/js/types/index.ts (after every merge)
```

### Testing

```bash
npm run test:all            # FE (typecheck + lint) + BE (PHPUnit) — local
npm run test:fe             # FE only: vue-tsc + ESLint
npm run docker:test:all     # FE + BE tests via Docker
npm run docker:analyse      # PHPStan / Larastan (doesn't need a running app container)
```

### Build & analysis

```bash
npm run build                # production Vite build
npm run docker:rector:dry    # Rector refactors — preview
npm run docker:rector        # Rector refactors — apply
```

## Deploy

Push to `main` → GitHub Actions: BE tests + FE tests (parallel) → Docker image → GHCR → SSH deploy. Migrations run when the web container starts (`docker/entrypoint.sh`).

The server must also run `php artisan schedule:work` and `php artisan queue:work` (see the `scheduler` and `queue` services in `docker-compose.yml`), and `MAIL_*` must point to a real SMTP server.

Secrets: `SERVER_IP`, `SSH_PRIVATE_KEY`, `GITHUB_TOKEN`.
