# AGENTS.md

## Project Context & Architecture

- Framework: Laravel 13 (PHP 8.x)
- Pattern: MVC + Service Layer + DAO Layer with Interface binding (`ServiceInterface` -> `Service`, `DaoInterface` -> `Dao`)
- Goal: Implement clean, testable, and maintainable demo functions following team architecture.

## File Paths & Namespaces

- **ServiceInterface:** `app/Contracts/Services/{Name}ServiceInterface.php` -> Namespace: `App\Contracts\Services`
- **Service:** `app/Services/{Name}Service.php` -> Namespace: `App\Services`
- **DaoInterface:** `app/Daos/Contracts/{Name}DaoInterface.php` -> Namespace: `App\Contracts\Daos`
- **Dao:** `app/Daos/{Name}Dao.php` -> Namespace: `App\Daos`
- **Service Provider:** `app/Providers/AppServiceProvider.php` -> Namespace: `App\Providers`

## Layer Responsibilities

1. **Controller (HTTP Layer):** Validate requests (`FormRequest`), inject and call `{Name}ServiceInterface` methods only, and return responses/views. Do not put DB queries or heavy business logic in Controllers.
2. **ServiceInterface & Service:** Declare business contracts in `app/Contracts/Services/{Name}ServiceInterface.php` and implement business logic/transactions in `app/Services/{Name}Service.php` using `{Name}DaoInterface`.
3. **DaoInterface & Dao:** Declare data access contracts in `app/Daos/Contracts/{Name}DaoInterface.php` and implement Eloquent/Query Builder logic in `app/Daos/{Name}Dao.php`.
4. **AppServiceProvider Binding:** Register every `{Name}DaoInterface` -> `{Name}Dao` and `{Name}ServiceInterface` -> `{Name}Service` inside `register()` in `app/Providers/AppServiceProvider.php`.

## Demo Function Workflow Rules

- When asked to create a demo function (replace `{Name}` with the target domain/entity name, e.g., `Demo`):
    1. Create `app/Contracts/Daos/{Name}DaoInterface.php` and `app/Daos/{Name}Dao.php`.
    2. Create `app/Contracts/Services/{Name}ServiceInterface.php` and `app/Services/{Name}Service.php`.
    3. Bind both interfaces to their concrete classes in `app/Providers/AppServiceProvider.php` (`$this->app->bind(...)`).
    4. Create `FormRequest` (if needed), `Controller`, and `Route`.

## Basic Coding & Safety Rules

- Keep changes strictly scoped to the requested demo function; do not refactor unrelated code.
- Never hardcode secrets, API keys, or credentials.
- Do not modify `.env`, production configs, or unrelated migrations without explicit approval.
- Run `php artisan test` (or `php artisan route:list`) before finishing and summarize all created/modified files.

//

# Project-Wide PHP / Laravel Coding Standard

Follow these 17 rules strictly for ALL modules and ALL `*.php` files created or edited in `football_planner_system` (Controllers, Models, Services, Middleware, Requests, etc.):

1. **Indenting & Line Length:** Use 4 spaces for `*.php` (no tabs). Keep lines around 75–85 characters for readability.
2. **Control Structures:** Put one space after `if`, `for`, `while`, `switch`, etc. before `(`.
3. **Function Calls:** No space between function name and `(` (e.g., `$var = foo($bar, $baz);`).
4. **Header Comments:** Use `/* */` or `//`. Include header doc blocks where appropriate (short description, `@category`, `@package`, `@author`).
5. **Class Doc Comment:** Add a DocBlock above every class:
    ```php
    /**
     * SystemName : Football Planner System
     * ModuleName : <ModuleName>
     */
    ```
