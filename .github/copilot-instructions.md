# ErbyFarm Repository Instructions

## Project shape

- This is a Laravel 11 + Vue 3 SPA: Laravel serves the Vue application from `resources/views/application.blade.php`, while the frontend lives in `resources/js/`.
- Domain features live in `app/Modules/{Module}/`. The modules are Company, Farm, Livestock, Production, Report, Finance, Inventory, Health, and User.
- `App\Providers\ModularServiceProvider` auto-discovers modules, loads module providers/migrations/views/translations, registers API routes under `/api`, and registers the SPA fallback last.
- Module API route files use paths relative to `/api`; for example, `Livestock/Routes/api.php` defines `livestocks`, while the final endpoint is `/api/livestocks`.
- `routes/web.php` is only the SPA catch-all infrastructure; add module web/API behavior under `app/Modules/<Module>/Routes/`.
- Keep shared cross-module code in `app/Support/`; do not place domain models or single-module services there.

## Setup and commands

Use npm, not pnpm: `package-lock.json` is current and `pnpm-lock.yaml` is stale.

```sh
composer install
npm install
```

`npm install` runs `postinstall`, which generates `resources/js/plugins/iconify/icons.css`; do not edit generated icon or auto-import files.

Development:

```sh
composer dev
# or run separately:
php artisan serve
npm run dev
```

Backend tests:

```sh
php artisan test
php artisan test --filter=TestName
php artisan test tests/Feature/LivestockTest.php
php artisan test --filter=test_method_name
```

`phpunit.xml` forces tests to SQLite `:memory:` with array cache/session/mail and a sync queue.

PHP formatting:

```sh
./vendor/bin/pint
```

Frontend build:

```sh
npm run build
```

Lint only changed frontend files. The repository-wide lint script fixes files and also scans `public/build`, so do not use `npm run lint` after a build:

```sh
npx eslint <changed-files> -c .eslintrc.cjs --fix
```

After dependency or module changes, run the narrowest relevant test, then `npm run build` for frontend-affecting work.

## Backend conventions

- Module migrations belong directly in `app/Modules/<Module>/Migrations/`. `database/migrations/` is not where module migrations are discovered. Run `php artisan migrate` after adding one.
- Follow the module layout: Controllers, Models, Policies, Providers, Routes, Migrations, Requests/Resources as needed, and optional module factories under `Database/Factories/`.
- `ModularServiceProvider` discovers modules from `config/modules.php`, registers module resources/providers, applies `/api` to module API route files, then registers the SPA fallback. Define module API paths relative to `/api` and keep the fallback after module routes.
- Route module controllers behind `auth:sanctum` and enforce authorization with `Gate::authorize(...)`; use module policies for model-level permissions.
- SaaS tenancy uses a shared database and `company_id` on users and operational records. Tenant-owned models use `App\Support\Tenancy\BelongsToCompany`; linked foreign keys must be validated against the tenant being written (actor's company on create, existing record's company on update). Developer is platform-wide; company admins are tenant-scoped.
- Public registration is disabled. Only developer may create a company, together with its first admin, via `/api/companies`. Company admins create staff without `company_id`; server assigns their company. Developer user creation requires a selected company, and normal user management must never grant the developer role or transfer a user between companies.
- Validate request data in controllers or Form Requests. The project uses inline Laravel validation in many existing controllers.
- Use transactions and row locks for operations that synchronize related records. `DailyProduction` mortality changes must update `Livestock.current_population` atomically and reject mortality above the live population.
- Preserve these domain invariants:
  - Daily production is unique by `(livestock_id, date)`.
  - Livestock `current_population` and `age_weeks` are defaulted when omitted on create.
  - `Livestock` cascades from a deleted farm.
  - Report `Hen Day` is `total eggs / sum(daily live population) * 100`.
  - Finance general expenses use a nullable `farm_id`; `farm_id=general` is the frontend filter for those records.
  - Inventory index summaries are company-scoped and must not be derived from table filters.
  - Only admin/developer roles delete Finance, Inventory, and Health records.
- User and authorization details:
  - Public registration is disabled. Developer provisions companies and their first admin; admins manage users in their own company.
  - Developer is the platform-wide role; regular company admins are restricted to their company.
  - Spatie roles are created with `findOrCreate()` before assignment.
  - `/api/users` CRUD is restricted to admin/developer.
  - Per-user module permissions are manageable by Developer across companies or by a company Admin for other members in their own company; admins cannot manage themselves or Developer accounts.
  - `PUT /api/auth/profile` may update account fields but never role.
  - Login rejects inactive users.

## Frontend conventions

- Entry flow: `resources/js/main.js` → `App.vue`; plugins are auto-registered from `resources/js/plugins/*.{js,ts}`.
- Routes are in `resources/js/plugins/router/routes.js`. The navigation guard fetches the user on every navigation and enforces `requiresAuth`, `guestOnly`, and route roles.
- Add a page by creating a component under `resources/js/pages/`, adding it to `routes.js`, and linking it in `resources/js/layouts/components/NavItems.vue`.
- Use `resources/js/services/http.js` (`http.get/post/put/patch/delete`) for API calls. It handles `/sanctum/csrf-cookie`, XSRF headers, 419 retries, and JSON errors. There is no axios instance.
- Auth state is a Pinia store in `resources/js/stores/auth.js`. It exposes `fetchUser`, `login`, `logout`, `isAuthenticated`, `isAdmin`, `isDeveloper`, and `hasRole`.
- The request helper uses same-origin `fetch` and throws errors with `status`, `data`, and `errors`; preserve this shape when displaying server validation failures.
- Keep navigation visibility in `layouts/components/NavItems.vue` consistent with the route metadata in `plugins/router/routes.js`; backend authorization policies remain authoritative.
- UI translations use Vue I18n with `id` and `en` catalogs in `resources/js/locales/messages.js`. Update both locales; use `t()` and computed values for headers/options/dialog labels so they refresh when the language changes. The navbar switcher persists signed-in preferences through `/api/auth/profile`, and the auth store applies the stored preference when the user loads.
- Path aliases:
  - `@` → `resources/js`
  - `@core` → core components
  - `@layouts` → layout components
  - `@images` → `resources/images`
  - `@styles` → `resources/styles`
- Vue, Vue Router, Pinia, `@vueuse/core`, and `@vueuse/math` APIs are auto-imported; do not add manual imports for `ref`, `computed`, `useRouter`, or Pinia helpers.
- Components in `resources/js/components/`, `resources/js/@core/components/`, and `VueApexCharts` are auto-registered. Do not import Vuetify components or `vue3-apexcharts` directly.
- Follow Vuetify 3 menu syntax: put `<VMenu activator="parent">` inside the activator element. Do not use Vuetify 2 `#activator="{ on, attrs }"` slots.
- Use ESLint style conventions: no semicolons, single quotes, 2-space indentation, trailing commas, logical CSS props (`ps-*`, `pe-*`, `ms-*`, `me-*`), and computed keys for snake_case API fields in JS objects.
- Use Boxicons (`bx-*`, `bxl-*`, `bxs-*`) plus approved `mdi`/`fa` icons. Do not use `tabler-*`.
- Do not hand-edit generated files: `auto-imports.d.ts`, `components.d.ts`, `.eslintrc-auto-import.json`, or `resources/js/plugins/iconify/icons.css`.

## Environment

- Tests use SQLite `:memory:` as configured in `phpunit.xml`.
- Docker/Sail configuration is available in `docker-compose.yml` for PHP 8.4, MySQL 8, Redis, Selenium, and Mailpit.
- Local PHP must satisfy `composer.json` (`^8.2`); the Node version is configured by `.nvmrc`.

## Repository guidance

- Keep these Copilot instructions and `AGENTS.md` aligned when repository workflows or architectural conventions change.
- `app/Modules/README.md` documents the module boundary; `app/Support/README.md` defines the scope of shared support code.
- Use `npm` and `package-lock.json`; `pnpm-lock.yaml` is stale.
- Keep local `.env` values private and do not read them when writing repository guidance; test database settings are defined in `phpunit.xml`.
