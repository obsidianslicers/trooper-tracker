# Composer Dependencies

Overview of Composer packages used in Troop Tracker.

## Production Dependencies

| Package | Purpose |
|---|---|
| `php` | The underlying programming language version for the project (^8.4). |
| `composer/semver` | Checks a plugin's PHP, core and package version constraints when it is installed or enabled. |
| `inertiajs/inertia-laravel` | Inertia's server side: controllers return Svelte pages with their props. |
| `azuyalabs/yasumi` | Public holidays for many countries and regions. Supplies the holidays shown on the events calendar (`TRACKER_CALENDAR_HOLIDAYS`). |
| `intervention/image` | A PHP image handling and manipulation library. Used for processing and resizing uploaded event photos and trooper avatars. |
| `kreait/laravel-firebase` | Firebase Cloud Messaging, for push notifications to the mobile app (`FIREBASE_CREDENTIALS`). |
| `laravel/framework` | The core of the application. Laravel is the PHP framework upon which the application is built. |
| `laravel/socialite` | OAuth authentication library for Laravel. Used for Google login, and by plugins that add a login provider (the XenForo plugin's forum login). |
| `laravel/tinker` | An interactive REPL (Read-Eval-Print Loop) for Laravel. Allows developers to interact with the application and its objects via the command line. |
| `spatie/calendar-links` | A library to generate "Add to Calendar" links for various calendar services (Google, iCal, Outlook). Enhances user experience for event management. |
| `symfony/dom-crawler`, `symfony/css-selector` | Read the 501st Legion's member pages for the 501st club synchronizer (`TheLegionService`). |
| `tightenco/ziggy` | Sends Laravel's named routes to the front end, so Svelte code can call `route('events.show', ...)`. |

## Development Dependencies

Used for local development and testing only:

| Package | Purpose |
|---|---|
| `barryvdh/laravel-debugbar` | A debugging toolbar for Laravel that displays queries, view data, route information, and performance metrics during development. |
| `brianium/paratest` | Runs PHPUnit in several processes at once, so `php artisan test --parallel` runs the suite in about a sixth of the time. |
| `fakerphp/faker` | A library for generating fake data. Essential for populating the database with test data (database seeding) for development and automated testing. |
| `laravel/boost` | Laravel Boost's MCP server for coding agents: version-matched Laravel docs, routes, schema and read-only database queries (see the MCP section of `CLAUDE.md`). |
| `laravel/pint` | An opinionated PHP code style fixer built on top of PHP-CS-Fixer. Maintains consistent coding style across the project following Laravel conventions. |
| `mockery/mockery` | A mock object framework used in unit tests. Allows creation of test doubles (mocks) to isolate code during testing. |
| `nunomaduro/collision` | Provides beautiful and detailed error reporting for command-line PHP applications, improving the debugging experience during development. |
| `phpunit/phpunit` | The standard testing framework for PHP. Used to write and run unit, feature, and integration tests for the application. |
| `reliese/laravel` | A code generation tool that creates Eloquent Models and related classes directly from the database schema, speeding up development. |

---

## Composer Scripts

The `composer.json` file also contains several scripts to automate common tasks:

*   **`setup`**: Sets up the project for a new developer: installs Composer and NPM dependencies, creates the `.env` file, generates an application key, runs database migrations and builds the assets.
*   **`dev`**: Starts all the necessary services for local development concurrently: the PHP server, the queue worker and the Vite asset bundler.
*   **`test`**: Runs the PHPUnit suite (`php artisan test --parallel` is faster).
*   **`pint:format`** / **`pint:test`**: Formats the folders CI checks, or (what CI runs) fails on unformatted code.
*   **`db:regen`**: Rolls back and re-runs the migrations, then regenerates the base models and factories. **`db:migrate-all`** does that and seeds the Florida Garrison data.

For more details on other scripts, refer to the `scripts` section in the `composer.json` file.

## A Note on `reliese/laravel`

`php artisan code:models` (Reliese) generates the base models in `app/Models/Base/` from the database schema, and `php artisan fabricator:generate-factories` (the local `packages/fabricator`) generates their factories. Run both after a schema change; never edit the generated files. It is a `dev` dependency because production never regenerates models.

## Plugin packages

Plugins declare their own packages in their own `composer.json`; this file never lists them. For example `google/apiclient` comes with the google-sheets plugin, which the deploy installs when the plugin is enabled. See [Packages a plugin needs](PLUGINS.md#packages-a-plugin-needs).
