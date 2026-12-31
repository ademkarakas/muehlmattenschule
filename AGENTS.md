# AI Agent Guidelines – Mühlmattenschule

> **Handoff entry point:** Before writing any code in a new session, read:
> 1. [`docs/HANDOFF.md`](docs/HANDOFF.md) – environment notes & session log
> 2. [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) – binding technical decisions
> 3. [`docs/ROADMAP.md`](docs/ROADMAP.md) – checklist of phases (`[x]` done / `[ ]` todo)

## Mandatory Pre-Commit & Pre-Push CI Checklist (NON-NEGOTIABLE)

Before EVERY `git commit` or `git push`, run ALL checks matching `.github/workflows/ci.yml` locally and verify 100% pass:

1. `composer audit` — must report **0 security advisories** (exit code 0).
2. `npm audit --omit=dev --audit-level=high` — must report **0 high/critical vulnerabilities** (exit code 0).
3. `npx tsc --noEmit` — must pass with **0 TypeScript errors**.
4. `npm run build` — must complete the Vite production build cleanly.
5. `php vendor/bin/pint --test` — must pass with **0 PHP code style violations**.
6. `php artisan test` — **100% of automated tests** must pass.

**Enforcement rules:**
- If **any** check fails, fix the issue first and re-run the failing check(s) before committing. **Never** commit or push with a failing or skipped CI check.
- Note on Windows: `vendor/bin/pint` and `composer audit` require PHP 8.3 with network/readable path access; if a check fails inside a restricted sandbox, re-run it directly rather than skipping it.
- After every `git push`, verify the triggered GitHub Actions run status (`gh run list --limit 1` / `gh run watch`) when `gh` is available so CI regressions are caught immediately.
- Also watch for and resolve GitHub Actions deprecation/annotation warnings (e.g. outdated action majors or deprecated Node.js runtimes) during CI review; ongoing updates are also tracked via `.github/dependabot.yml`.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

</laravel-boost-guidelines>
