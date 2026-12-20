# AGENTS.md

`erby-farm` is a renamed **Sneat Vuetify 3 / Vue 3 + Laravel 11** admin template turned into a farm-management SPA. Laravel serves one Vue app via `resources/views/application.blade.php`; features live in `app/Modules/`.

## Commands (exact)

- `composer install`; `npm install` — postinstall runs `build:icons`, generating gitignored `resources/js/plugins/iconify/icons.css`.
- `composer dev` — concurrently runs `php artisan serve`, queue listener, `pail`, and `npm run dev`. Or run `php artisan serve` + `npm run dev` separately.
- `php artisan test` — PHPUnit forced to SQLite `:memory:` (`BCRYPT_ROUNDS=4`). Run one test file with `php artisan test tests/Feature/LivestockTest.php`, or filter by test/class name with `php artisan test --filter=TestName`.
- `./vendor/bin/pint` — PHP formatter, default Laravel preset; no `pint.json`.
- `npm run build` — production Vite build (~40s). Must pass before considering a change complete.
- **Avoid `npm run lint` after a build**: it is `eslint . --fix` and also scans `public/build`, producing hundreds of unrelated errors. Lint only changed files: `npx eslint <files> -c .eslintrc.cjs --fix`.

No CI workflows, no frontend tests, no pre-commit hooks. `README.md` is the stock Vite template — not a project-doc source.

## Backend layout

- Modules: `app/Modules/{Module}/`, namespace `App\Modules\{Module}\...` (PSR-4 in `composer.json`).
- `App\Providers\ModularServiceProvider` (registered in `bootstrap/providers.php`) auto-discovers modules via `config/modules.php` and registers each module's `Providers/*ServiceProvider.php`, `Migrations/`, `Views/` (Blade namespace `<module>::`), `Lang/`, `Routes/web.php` (`web` middleware), and `Routes/api.php` (`api` middleware + `/api` prefix). `config/modules.php`: `path`, `auto_discover`, `enabled` (allow-list), `disabled` (deny-list); empty `enabled` = all discovered modules.
- **Module migrations must live directly in `app/Modules/{Module}/Migrations/` — `Database/Migrations/` is never loaded.** Factories live in `Database/Factories/`. Run `php artisan migrate` after adding one.
- Module API route files define paths **without** `/api` (the provider adds it). `routes/web.php` is comments only. The SPA catch-all is registered last and excludes `api/*`, so it cannot shadow module routes.
- Cross-module shared code belongs in `app/Support/`; see `app/Support/README.md` (no domain models or single-module services there).

## Modules (9)

| Module | API / owns | Non-obvious rules |
|--------|-----------|-------------------|
| Company | `companies`, `/api/companies` | Developer-only company listing and provisioning; provisioning creates the company and its first admin in one transaction. |
| User | `users`, `/api/auth/*`, `/api/users` | Public registration is disabled. A developer provisions companies and their first admin; company admins manage users in their own company. Developer can assign regular users to a selected company. Spatie roles are `findOrCreate()`d before assignment — a new role enum case otherwise 500s. `logout` uses `Cookie::forget()` (session-based Sanctum token has no `delete()`); `me` returns `{ user: null }` when unauthenticated. Login rejects inactive users and companies. Details below. |
| Farm | `farms`, `/api/farms` | Farms are locations with `farm_code`, `address`, `description`, and `status`; legacy `capacity`/`notes` remain for compatibility. Houses are managed under `/api/farms/{farm}/houses`; house codes are unique per farm and new dimensions/capacity are validated positive. Existing farms with livestock receive a `LEGACY` House and their `livestocks.house_id` is backfilled. Farm and House deletion is blocked while houses or livestock depend on them. Developer selects a company for Farm Operations; company admins remain tenant-scoped. |
| Livestock | `livestocks`, `/api/livestocks` | `farm_id` remains required and compatible; nullable `house_id` is backfilled for existing flocks and selected for new UI records. Linked Houses must belong to the same farm and company. `current_population`/`age_weeks` auto-filled on create when omitted. `Farm::livestocks()` and `Farm::houses()` are hasMany. |
| Production | `daily_productions`, `/api/daily-productions` | Unique on `(livestock_id, date)`. **Mortality sync:** recording/editing/deleting `mortality` adjusts `livestocks.current_population` in a transaction; mortality above live population → 422. |
| Report | read-only, `/api/reports` | Aggregates `daily_productions`/`livestocks`/`farms`. Filters `from`, `to`, `farm_id`, `group_by` (day\|month). **Hen Day** = total_eggs / sum(daily live population) × 100. Viewer may read. Invalid date range → 422. |
| Finance | `expenses`, `/api/expenses` | `farm_id` nullable (`nullOnDelete`); `null` = general business expense (index filter `farm_id=general`). Categories: pakan, obat_vaksin, operasional, gaji, lain_lain. Only admin deletes. |
| Inventory | `inventories`, `/api/inventories` | Categories: pakan, obat, vitamin, perlengkapan. `stockStatus()` → out/low/safe. Index summary is company-scoped and ignores table filters. Only admin deletes. |
| Health | `health_records`, `/api/health-records` | `livestock_id` FK. Types: vaksinasi, pengobatan, vitamin, culling. Only admin deletes. |

### User module details

- SaaS uses a shared database with one `company_id` per user and per operational record. The tenant migration creates the initial “Erby Lintas Inovasi” company and assigns all pre-existing users and farm data to it.
- Tenant-owned models use `App\Support\Tenancy\BelongsToCompany`, which scopes queries to the signed-in user's company and assigns ownership on create. Developer is the platform-wide exception and may assign a validated explicit company context; company admins are restricted to their tenant. Foreign-key request validation must constrain linked farms/livestock to the tenant being written: the actor's company on create and the existing record's company on update.
- Public registration is disabled. `POST /api/companies` creates a company and its first admin; only developer may use it. Company admins create staff with no `company_id` input; the server assigns their company. Developer user creation requires a selected `company_id`. Never allow regular user management to assign the `developer` role or change a user's company.
- `/api/users` CRUD is admin/developer-only (`role:admin|developer` middleware); company admins may only access users in their company. Self-service `PUT /api/auth/profile` accepts account fields but **never role** (no self-escalation).
- Per-user module permissions may be managed by Developer across companies or by a company Admin for other members in the same company. Admins cannot manage their own permissions or any Developer account.
- Account fields: organization, phone, address, state, zip_code, country, language, timezone, currency, avatar_url, is_active. `UpdateUserRequest` marks `name`/`email` `sometimes` so a status-only toggle can send just `is_active`.
- **Tim & Akses** manages company members, roles, active status, and password resets; the developer can filter accounts by company. Keep profile/contact settings in Account Settings, not the team-management dialog.
- Account Settings and navbar avatar render the logged-in user. Avatar data URLs are written to `public/uploads/avatars` (not gitignored).

Tests: real coverage is `tests/Feature/` (Auth, Finance, Health, Inventory, Livestock, Production, Report, Example). `tests/Unit/ExampleTest.php` is only the stock placeholder.

## Frontend

- Entry `resources/js/main.js` → `App.vue`; plugins auto-registered from `resources/js/plugins/*.{js,ts}`.
- Routes `resources/js/plugins/router/routes.js`; guard in `plugins/router/index.js` calls `fetchUser()` on every navigation. To add a page: component in `resources/js/pages/`, route entry, link in `resources/js/layouts/components/NavItems.vue`.
- Farm details manage Houses and their `houses.*` permissions. The interactive viewer in `resources/js/pages/farm/house-view.vue` uses TresJS/Three.js; `vite.config.js` must retain TresJS `templateCompilerOptions`. Viewer display preferences are browser-local and must not modify House configuration.
- `resources/js/services/http.js` wraps fetch + XSRF and exports `get`, `post`, `put`, `patch`, `delete`. Use `http.put` for `Route::put('users/{user}')` and `/api/auth/profile`; there is no axios instance. Auth state: `resources/js/stores/auth.js` (Pinia).
- Aliases: `@` → `resources/js`, `@core`, `@layouts`, `@images` → `resources/images`, `@styles` → `resources/styles`. Never `@/assets/images` or `@/assets/styles`.
- UI translations use `vue-i18n`, with Indonesian (`id`) and English (`en`) messages in `resources/js/locales/messages.js`. Keep translated headers/options reactive and persist signed-in users' preferences through `/api/auth/profile`.
- Update both locale catalogs for UI copy. Use `t()` and computed values for headers/options/dialog labels so they refresh when the language changes; `resources/js/plugins/i18n.js` maps profile language values and `stores/auth.js` applies the saved preference.

### Conventions that differ from defaults

- Auto-imported globals: Vue, Vue Router, `@vueuse/core`, `@vueuse/math`, Pinia — do not manually `import ref/computed/useRouter`. Components auto-registered from `resources/js/components/` and `resources/js/@core/components/`; `VueApexCharts` too. Never import `vuetify/components` or `vue3-apexcharts` directly (ESLint forbids).
- VMenu in Vuetify 3: use `activator="parent"` with `<VMenu>` nested inside its activator. The Vuetify 2 `#activator="{ on, attrs }"` slot with `v-on="on"` throws `v-on with no argument expects an object value` and shows no dropdown.
- ESLint: no semicolons, single quotes, 2-space indent, trailing commas, logical props (`ps-*`/`pe-*`/`ms-*`/`me-*`); `pl-*`/`pr-*`/`ml-*`/`mr-*` rejected. `camelcase` is enforced, so snake_case API keys in JS object literals need computed keys (e.g. `['zip_code']`).
- Icons: Boxicons (`bx-*`, `bxl-*`, `bxs-*`) plus a few `mdi`/`fa`, bundled by `npm run build:icons` into gitignored `resources/js/plugins/iconify/icons.css`. Do not hand-edit; `tabler-*` rejected by ESLint.
- Generated — do not hand-edit: `auto-imports.d.ts`, `components.d.ts`, `.eslintrc-auto-import.json`, `resources/js/plugins/iconify/icons.css`.

## Environment / data

- `.env.example` is still the Laravel SQLite default and `database/database.sqlite` does not exist; keep local environment values private and do not read `.env` when not required.
- `phpunit.xml` also uses array cache/session/mail, sync queue, and `APP_ENV=testing`.
- Sail in `docker-compose.yml` (PHP 8.4, MySQL 8, Redis, Selenium, Mailpit). Local PHP is 8.2 (composer requires `^8.2`); `.nvmrc` = `lts/*`.
- Use **npm**: `package-lock.json` is current, `pnpm-lock.yaml` is stale. `.npmrc` contains pnpm-only flags, so npm prints harmless "Unknown project config" warnings.
