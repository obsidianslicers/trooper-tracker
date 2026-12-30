# NPM Dependencies

Overview of frontend packages and build tools.

## Production Dependencies

Bundled into the frontend application:

| Package | Purpose |
|---|---|
| `@inertiajs/core`, `@inertiajs/svelte` | Inertia: server-side routing and controllers that render Svelte pages without a separate API. |
| `@laravel/stream-svelte` | Streams the Ask plugin's answers into its Svelte drawer. |
| `bootstrap` | The JavaScript components (modals, collapses, tooltips, toasts). |
| `bootswatch` | Bootstrap's CSS in the Darkly theme, imported at the top of `resources/css/app.css`. Keep its 5.x minor in step with `bootstrap`. |
| `easymde` | Markdown editor, imported by the Svelte editor component. |
| `sortablejs` | Drag-and-drop reordering (FAQ items, event types, shifts). |
| `svelte` | The component framework every interactive page is written in. |
| `vanilla-calendar-pro` | The date picker behind `resources/js/custom/date-picker.js`. |
| `ziggy-js` | Laravel's named routes in JavaScript (`route('events.show', ...)`). |

## Development Dependencies

Used during development, testing and the build only:

| Package | Purpose |
|---|---|
| `@playwright/test` | Browser tests in `tests/e2e`, and the how-to video scripts (`npm run videos`). |
| `@axe-core/playwright` | Accessibility checks in `tests/e2e/a11y.spec.js`. |
| `@sveltejs/vite-plugin-svelte` | Compiles Svelte components in Vite. |
| `@testing-library/svelte`, `jsdom`, `vitest` | Front-end unit tests in `tests/js`. |
| `@tsconfig/svelte`, `svelte-check` | TypeScript settings and the type check (`npm run check`). |
| `@types/bootstrap`, `@types/sortablejs` | Types for the TypeScript code. |
| `concurrently` | Runs the server, queue worker and Vite together for `composer dev`. |
| `laravel-vite-plugin` | Laravel's Vite integration: entry points, HMR and the build manifest. |
| `typescript` | The TypeScript compiler used by `svelte-check`. |
| `vite` | Dev server and production build. |

## NPM Scripts

The following commands are defined in `package.json` and can be run with `npm run <script>`:

| Script | Command | Purpose |
|---|---|---|
| `dev` | `vite` | Starts the Vite development server with hot module replacement (HMR). |
| `build` | `vite build` | Creates an optimized production build in `public/build`. |
| `check` | `svelte-check` | Type-checks the Svelte and TypeScript code. |
| `test` | `vitest run` | Runs the front-end unit tests. |
| `test:e2e` | `playwright test` | Runs the browser tests (needs `npm run build`). |
| `test:e2e:parallel` | `node tests/e2e/support/parallel.js` | The browser tests, split over several app servers. |
| `videos` | `playwright test -c playwright.videos.config.js` | Records the FAQ how-to videos. |

## Frontend Architecture

- **Svelte 5 + Inertia + TypeScript:** every interactive page. See the Svelte section of `CLAUDE.md`.
- **Blade:** static, server-rendered pages (home, FAQ, email landers, shares) and emails.
- **Bootstrap 5.3 (Bootswatch Darkly):** the look of both, with the shared classes in `resources/css/app.css` and the
  themes in `resources/css/theme.css`. Plain CSS: `vite build` flattens its nesting for older browsers.
- **Plain JavaScript (`resources/js`):** the small helpers Blade pages share (toasts, tooltips,
  forms), loaded by `resources/js/app.js`, plus modules the Svelte code imports (date picker,
  request parsers).

## Additional Resources

- [Vite Documentation](https://vitejs.dev/)
- [Laravel Vite Plugin Documentation](https://laravel.com/docs/vite)
- [Svelte Documentation](https://svelte.dev/docs)
- [Inertia Documentation](https://inertiajs.com/)
- [Bootstrap Documentation](https://getbootstrap.com/)
