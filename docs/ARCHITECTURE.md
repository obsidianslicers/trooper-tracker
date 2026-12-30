# Architecture Overview

This document provides a comprehensive overview of Troop Tracker's architectural patterns, organizational structure, and design decisions.

---

## Core Architectural Principles

Troop Tracker follows **Action-Domain-Responder (ADR)** with command/query separation implemented by **Hyperdrive Messages**: single-file messages in `app/Messages/`, organized by domain.

### Action-Domain-Responder (ADR)

The ADR pattern separates concerns into three distinct layers:

- **Action**: Thin, invokable controllers validate input and call Messages
- **Domain**: Message classes in `app/Messages/` contain business logic and expose a `handle()` method
- **Responder**: Controllers format Message results into HTTP responses (Inertia pages, Blade views, JSON, redirects)

This separation ensures business logic is reusable and testable independent of HTTP concerns.

### Hyperdrive Message Architecture

Hyperdrive is the dispatch layer. A Message combines the input contract and domain operation in one class:

- **Commands**: Messages that change state (create, update, delete)
- **Queries**: Messages that read data without side effects
- **Page data**: Messages that aggregate data for a specific page
- **Dispatching**: Controllers, Jobs, Console Commands, and other Messages call `Message::call()`
- **Hydration**: Hyperdrive resolves typed constructor arguments from validated request data, route parameters, the authenticated actor, and explicit arguments

See [`tracker-app/packages/hyperdrive/README.md`](../tracker-app/packages/hyperdrive/README.md) for dispatcher behavior and parameter precedence.

**Key Benefits:**
- Convention over configuration (no manual routing)
- Single responsibility (each Message does one thing)
- Dependency injection (Message constructors and `handle()` methods use Laravel's container)
- Testability (Messages can be tested in isolation or through an HTTP entry point)
- Reusability (Messages can be called from any entry point)

---

## Domain Organization

Business logic is organized by domain under `app/Messages/`:

| Domain | Purpose |
|--------|---------|
| `Account/` | A trooper's own account: profile, costumes, notifications, deletion |
| `Api/` | The public JSON API and the mobile app's API |
| `Auth/` | Login, OAuth, registration |
| `Awards/` | Awards and who received them |
| `Changes/` | Audit trail and change history |
| `Costumes/` | Costumes and costume approvals |
| `EventTypes/` | Event types managed under Command Staff |
| `Events/` | Events, shifts, sign-ups, photos, notifications |
| `Faq/` | FAQ sections and items |
| `Home/` | The home page |
| `Notices/` | Notices and read tracking |
| `Organizations/` | The club → garrison → squad hierarchy |
| `Plugins/` | The Plugins page and plugin lifecycle |
| `PostalCodes/` | Postal codes for Near me |
| `Reports/` | Command Staff reports |
| `Search/` | Global search |
| `ServiceRecords/` | Service records, leaderboards, achievements |
| `System/` | System Check |
| `Translations/` | Translation reports |
| `Troopers/` | Trooper profiles, membership, permissions, merges |
| `Concerns/`, `Support/` | Traits and helpers shared by messages |

Each domain directory contains Messages grouped by intent:
- `Commands/` - Write operations (e.g., `CreateEvent.php`)
- `Queries/` - Read operations (e.g., `GetTroopersByRole.php`)
- `PageData/` - Aggregated data for a specific page (where needed)
- `Resources/` - The JSON shape a PageData sends to a Svelte page

---

## Data Layer

### Model Architecture

Troop Tracker uses a two-tier model system:

**Base Models** (`app/Models/Base/`)
- Auto-generated from database schema via Reliese Laravel
- Contains all table columns, relationships, fillable arrays
- Generated via `php artisan code:models`
- **Never edit these files** - they are regenerated on schema changes

**Extended Models** (`app/Models/`)
- Extend base models to add custom behavior
- Custom methods, scopes, accessors, mutators
- Domain-specific logic and constants
- Example: `Trooper extends Base\Trooper`

### Database Conventions

All schema elements follow strict naming conventions to leverage Eloquent auto-inference:

- **Tables**: `tt_` + plural `snake_case` (`tt_troopers`, `tt_events`)
- **Columns**: `snake_case` (`first_name`, `event_date`)
- **Booleans**: `is_`, `can_`, `has_`, `should_` prefix (`is_verified`, `has_limits`)
- **Primary Key**: `id` (auto-incrementing integer)
- **Foreign Keys**: Singular table + `_id` (`trooper_id`, `event_id`)
- **Link (pivot) tables**: `tt_` + one side singular + the other plural (`tt_event_troopers`)
- **Plugin tables**: `tt_<core entity>_<plugin>[_<things>]` (see [PLUGINS.md](PLUGINS.md#database-tables))
- **Timestamps**: `created_at`, `updated_at`

### Migrations & Factories

- **Migrations**: All schema changes tracked in `database/migrations/`
- **Factories**: Generated test data factories in `database/factories/`
- **Seeders**: Sample data for development in `database/seeders/`

---

## Authorization & Validation

### Policies

Resource authorization lives in `app/Policies/`:

- **AwardPolicy**: Award creation/management
- **CostumePolicy**: Costume management and approvals
- **EventPolicy**: Event creation/management, including event coordinators' own events
- **EventTypePolicy**: Event types under Command Staff
- **EventUploadPolicy**: Who can move, flag or delete an event photo
- **FaqPolicy**, **FaqSectionPolicy**: FAQ editing
- **NoticePolicy**: Notice creation/management
- **OrganizationPolicy**: Organization updates (administrators and scoped moderators)
- **TrooperPolicy**: Trooper profile viewing/editing (administrators and scoped moderators)
- **TrooperRequestPolicy**: Approving or denying club join requests

Who counts as what is described in [MEMBERSHIP_ROLES.md](MEMBERSHIP_ROLES.md).

All policies use `HasTrooperPermissionsTrait` for common permission methods:
- `isAdministrator(Trooper $trooper): bool`
- `isModerator(Trooper $trooper): bool`

### Custom Validation Rules

Feature-organized validation rules in `app/Rules/`:

**Auth Rules:**
- `AtLeastOneOrganizationSelectedRule` - Ensures at least one organization selected
- `UniqueOrganizationIdentifierRule` - Validates organization-specific member IDs are unique

**Account Rules:**
- `ExpiredVisitorMembership` - Lets a visitor renew only an expired visitor membership
- `KnownPostalCode` - The home postal code is one the tracker knows (for Near me)

**Troopers Rules:**
- `MemberOrganizationRule`, `VisitorOrganizationRule` - Members can't be assigned to a top-level organization; visitors can only be assigned to one

**Admin Rules:**
- `Admin/Account/AwardDateMatchesFrequencyRule` - An award date matches the award's frequency; `TrooperNotAlreadyAwardedRule` - no second award for the same date
- `Admin/Organizations/UniqueNameRule` - Ensures organization names unique among siblings
- `Admin/Troopers/AdminOnlyStatusRule` - Only an administrator moves a trooper into or out of a status that locks them out
- `Admin/Troopers/PendingTrooperMembership`, `PendingTrooperRequest` - The membership or request being approved is still pending
- `Admin/Troopers/ValidTrooperEmailRule` - A valid email, unless the value is unchanged

### Middleware

- Standard Laravel authentication middleware (a `Trooper` is the authenticated model)
- `check.role:<role>` (`CheckActorRoleMiddleware`) for routes limited to a role, such as
  `check.role:system_owner` for Plugins and System Check
- `auth.registration` for the registration form, and visitor-expiry checks

---

## Frontend Architecture

### Target: Inertia and Svelte

New interactive screens use Inertia and Svelte 5. Page components live under `resources/svelte/pages/`, while reusable domain and view-model code lives under `resources/svelte/lib/`. Controllers return Inertia responses or page data for the Svelte page.

Svelte components should focus on presentation and delegate page state and workflow logic to small view models or domain modules. The auth pages and their view models are the reference implementation.

### Server-Rendered Views

**Blade Templates** (`resources/views/`)
- Static or low-interaction pages (legal terms, email-confirmation landers, the FAQ) and the
  layouts, components and partials around every page
- Data passed from controllers
- Small scripts for Blade pages are plain JavaScript modules in `resources/js`; HTMX, Alpine and
  jQuery have been removed

**Bootstrap 5.3 (Bootswatch Darkly)**
- UI framework with custom Imperial styling and per-trooper themes (`resources/css/theme.css`)
- Responsive grid system
- Component library (modals, dropdowns, alerts)

---

## Background Processing

### Queue System

**Jobs** (`app/Jobs/`)
- Queue jobs orchestrate Messages
- Implements `ShouldQueue` for asynchronous processing
- Handle notifications, event processing, background tasks
- Example: `SendEventCreatedNotificationsJob`

**Artisan Commands** (`app/Console/Commands/`)
- Console commands orchestrate Messages
- Scheduled tasks for maintenance and notifications
- Example: `SendDailyEventNotifications`

**Queue Driver**
- Database-backed queue (default)
- Worker processes via `php artisan queue:work`
- Job retries and failure handling

### Message Execution Modifiers

Messages can use traits to modify execution behavior:

**Transactional Execution:**
```php
use Hyperdrive\Concerns\ShouldBeTransactional;

final class CreateEvent extends Message
{
    use ShouldBeTransactional;
}
```

Hyperdrive has no deferred-execution modifier. Work that should not block the response belongs in
a queued Job (or `dispatch(...)->afterResponse()`) that calls the Message.

---

## Plugins

Optional features ship as plugins: folders in `tracker-app/plugins/`, or uploaded or copied into `storage/app/plugins`. `App\Plugins\PluginManager` loads the enabled ones; they hook in through app events (`app/Events`), Hyperdrive message events, and `@pluginSlot` UI slots. See [PLUGINS.md](PLUGINS.md).

## Testing Strategy

### Test Types by Component

| Component | Test Type | Why |
|-----------|-----------|-----|
| Controllers | Feature | Full HTTP request/response cycle |
| Messages | Unit | Message behavior in isolation (`tests/Unit/Messages`) |
| Jobs | Feature | Queue-specific concerns + orchestration |
| Console Commands | Feature | Argument parsing + orchestration |
| Policies | Feature | Authorization logic against real records (`tests/Feature/Policies`) |
| Rules | Feature | Validation logic against real records (`tests/Feature/Rules`) |
| Front-end modules and view models | Vitest | `tests/js` |
| Pages and user flows | Playwright | `tests/e2e`, see [E2E_TESTING.md](E2E_TESTING.md) |

### Test Database

- **SQLite in-memory** for fast, isolated execution
- Configured in `phpunit.xml`
- Migrations run before each test
- Database reset between tests

### Test Conventions

- Test method names: `snake_case` with `test_` prefix
- Subject under test: Always named `$subject`
- Factory states for common scenarios (`asActive()`, `asPending()`)
- Behavior-driven assertions (test outcomes, not implementation)

---

## Configuration

**See [ENVIRONMENT_VARIABLES.md](ENVIRONMENT_VARIABLES.md) for complete `.env` reference.**

Key configuration files:

- `config/tracker.php` - Application-specific settings
- `config/auth.php` - Authentication guards and providers
- `config/services.php` - Third-party service credentials
- `config/queue.php` - Queue driver configuration

---

## Development Workflow

### Code Generation

```bash
# Generate base models after schema changes
php artisan code:models

# Generate factories from base models
php artisan fabricator:generate-factories

# Create new controllers, policies, rules
php artisan make:controller NameController --invokable
php artisan make:policy NamePolicy
php artisan make:rule NameRule
```

### Code Quality

```bash
# Format code to Laravel standards (the folders CI checks)
composer pint:format

# Run all tests
php artisan test --parallel

# Run with coverage
php artisan test --coverage
```

### Cache Management

```bash
# Clear all caches during development
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## Deployment Considerations

### Production Requirements

- PHP 8.4 or higher
- MySQL 8.0 or higher
- Composer 2.x
- Node.js 20.19 or higher (Vite 7; CI uses Node 24)
- Queue worker process (supervisor recommended)
- HTTPS for OAuth callbacks

### Build Process

```bash
# Install production dependencies
composer install --no-dev --optimize-autoloader

# Compile production assets
npm run build

# Run migrations
php artisan migrate --force

# Generate optimized caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`tracker-app/deploy.sh` does all of this (plus plugin packages and plugin migrations) on every
push to `main`; see [DEPLOY.md](DEPLOY.md#updates--deployments). Base models are regenerated in
development, never on the server.

### Queue Worker

Run queue worker as a supervised process:

```bash
php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --max-jobs=100
```

### Scheduled Tasks

Add to cron:

```cron
* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

---

## Further Reading

- **[Coding Conventions](CODING_CONVENTIONS.md)** - Detailed conventions, patterns, and examples
- **[Project Structure](PROJECT_STRUCTURE.md)** - Complete directory breakdown
- **[Database Schema](DATABASE.md)** - Table reference and ERD
- **[Authentication Flow](AUTHENTICATION.md)** - Multi-provider auth details
- **[Event Workflow](EVENT_WORKFLOW.md)** - Event lifecycle, mission briefs and notification flow
