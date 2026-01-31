# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

ZORRO VS. DON is a Laravel 12 full-stack web application featuring comic strip content. The stack consists of:
- **Backend**: Laravel 12 (PHP 8.4+), Fortify authentication, SQLite
- **Frontend**: Vue 3 + TypeScript, Inertia.js v2, Tailwind CSS v4
- **Build**: Vite 7, Wayfinder for type-safe routes
- **Testing**: Pest 4

## Common Commands

```bash
# Development
composer run dev          # Start all services (server, queue, logs, Vite)
composer run dev:ssr      # Start with SSR enabled

# Testing
composer run test         # Run lint + all tests
php artisan test --compact # Run tests with compact output
php artisan test --compact --filter=TestName  # Run specific test

# Code Formatting
vendor/bin/pint --dirty   # Format PHP (only modified files)
npm run lint              # Fix JavaScript/TypeScript
npm run format            # Format Vue/TypeScript with Prettier

# Build
npm run build             # Production build
npm run build:ssr         # Production build with SSR

# Create Files
php artisan make:test --pest FeatureName           # Feature test
php artisan make:test --pest --unit UnitName       # Unit test
php artisan make:model ModelName -mfs              # Model + migration + factory + seeder
```

## Architecture

### Domain Models

The core domain revolves around comics and their visual assets:

- **Comic** - A comic strip with title, slug, status, and ordered panels. Uses `ComicStatus` enum (Draft, Scheduled, Published).
- **Asset** - Reusable visual elements (characters, backgrounds, props) stored in `storage/app/public/assets`.
- **Panel** - Individual frames within a comic, ordered by `order` column.
- **PanelAsset** - Pivot linking panels to assets with positioning data (x, y, width, height, z_index, rotation).

### Directory Structure
- `app/Http/Controllers/` - HTTP controllers, use `Inertia::render()` for responses
  - `Dashboard/` - Authenticated admin controllers (ComicController, AssetController, BuilderController)
  - `Public/` - Public-facing controllers (HomeController, ComicController, ArchiveController)
- `app/Http/Requests/` - Form Request validation classes
- `app/Enums/` - PHP enums (ComicStatus)
- `app/Actions/Fortify/` - Fortify authentication actions
- `resources/js/pages/` - Vue page components (Inertia)
  - `dashboard/` - Admin pages (comics/, assets/, builder/)
- `resources/js/components/` - Reusable Vue components
- `resources/js/actions/` - Wayfinder-generated route functions (auto-generated)
- `routes/web.php` - Main web routes
- `routes/settings.php` - Settings-related routes

### Key Patterns

**Inertia Routing**: Controllers render Vue pages directly via `Inertia::render('PageName', $props)`. No Blade views for page content.

**Type-Safe Frontend Routes**: Import from `@/actions/` for controller actions or `@/routes/` for named routes. Wayfinder auto-generates TypeScript functions.

**Laravel 12 Middleware**: Configured in `bootstrap/app.php` via `withMiddleware()`, not in `app/Http/Kernel.php`.

**Authentication**: Fortify provides headless auth backend. Frontend handles UI.

**Route Organization**:
- `/` - Public home (latest published comics)
- `/comic/{comic:slug}` - Public comic view (published only)
- `/archive` - Paginated archive of published comics
- `/dashboard` - Authenticated admin area
- `/dashboard/comics` - Comic CRUD
- `/dashboard/assets` - Asset management
- `/dashboard/builder/{comic}` - Visual comic builder

**Publishing Workflow**: Comics use a status enum (Draft → Scheduled → Published). The `publish` endpoint accepts optional `published_at` for scheduling. A scheduled command `comics:publish-scheduled` runs to publish scheduled comics when their time arrives.

## Skills Activation

Activate domain-specific skills when working in these areas:
- `wayfinder-development` - Backend route imports in Vue components
- `pest-testing` - Writing/debugging PHP tests
- `inertia-vue-development` - Vue pages, forms, navigation
- `tailwindcss-development` - Styling and CSS
- `developing-with-fortify` - Authentication features

## Code Standards

### PHP
- Use curly braces for all control structures
- PHP 8 constructor property promotion: `public function __construct(public Service $service) {}`
- Explicit return type declarations on all methods
- Enum keys use TitleCase
- Prefer PHPDoc blocks over inline comments
- Use `config()` not `env()` outside config files
- Eager load relationships to prevent N+1 queries

### Frontend
- Vue components require a single root element
- Use existing Tailwind patterns before adding new ones
- Path alias: `@/` maps to `resources/js/`

### Testing
- Every change must have tests
- Use factories for test models (ComicFactory, AssetFactory, PanelFactory available)
- Most tests should be feature tests
- Run `vendor/bin/pint --dirty` before finalizing PHP changes
- Comic tests: use `Comic::factory()->published()` for published state, `->scheduled()` for scheduled

## Laravel Boost MCP Tools

This project has Laravel Boost MCP integration. Use these tools:
- `search-docs` - Version-specific Laravel ecosystem documentation
- `database-query` - Read-only SQL queries
- `tinker` - Execute PHP in application context
- `browser-logs` - Debug frontend issues
- `get-absolute-url` - Generate correct project URLs
