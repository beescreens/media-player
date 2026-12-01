# Use the Docker Compose MariaDB instead of SQLite

<!-- plan-id: ef75b981-aeea-4279-95b8-6153b04d4948 -->

- Date: 2026-12-01 10:05 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> Migrate from SQLite to MySQL using the local Docker Compose container.

## Discussion

**Claude:**

> I have the full picture, and two decisions are yours:

**Question:** The local Docker Compose service (compose.yaml) is MariaDB 10.11, not MySQL, and CI and the dev container already use it. Which database engine do you want?

- Keep MariaDB container (Recommended): Use the existing `mariadb` service with Laravel's `mariadb` driver (DB_CONNECTION=mariadb). No container change; MariaDB is MySQL-compatible.
- Switch to MySQL image: Replace the service with `mysql:8.4` (new volume, healthcheck, phpMyAdmin host, CI and devcontainer labels updated) and use the `mysql` driver.

**Answer:**

> Keep MariaDB container (Recommended)

**Question:** Tests currently run on in-memory SQLite (phpunit.xml). Should they also run against the Docker database?

- Separate test database (Recommended): Tests use a dedicated `testing` database on the same container, so they match production behaviour (enum columns, unique indexes, collation). Slightly slower; needs the container running for tests.
- Keep SQLite for tests: Only the app uses the Docker database; tests stay fast and need no container, at the cost of not testing on the real engine.

**Answer:**

> Separate test database (Recommended)

## Final plan

<!-- final-plan -->

# Use the Docker Compose MariaDB instead of SQLite

## Context

The application and the tests use SQLite (`.env` / in-memory in `phpunit.xml`), while `compose.yaml` already runs a MariaDB 10.11 container (started by `composer dev` and by CI, but unused). We switch the app and the tests to that container so development and tests run on the same engine as production (enum columns, unique indexes, collation).

Decisions made with the user:

- Keep the existing `mariadb` service (MySQL-compatible) and use Laravel's `mariadb` driver.
- Tests run against a dedicated `testing` database on the same container.

Findings:

- The dev container's PHP has no `pdo_mysql` extension (only `pdo_sqlite`); CI's `shivammathur/setup-php` includes it.
- `MARIADB_DATABASE` creates one database only, and init scripts only run on an empty volume (`workspace_mariadb_data` already exists).
- Docker Compose v5.8 supports inline `configs.content`, so the test database can be created without a new folder.

## Changes

1. **`compose.yaml`**: add a top-level config and mount it as an init script in the `mariadb` service:

   ```yaml
   configs:
       mariadb_create_testing_database:
           content: |
               CREATE DATABASE IF NOT EXISTS testing;
               GRANT ALL PRIVILEGES ON testing.* TO 'username'@'%';
   ```

   with `configs: [{source: mariadb_create_testing_database, target: /docker-entrypoint-initdb.d/create-testing-database.sql}]` in the service.

2. **`.devcontainer/post-create.sh`**: install the extension next to BCMath: `sudo --preserve-env=PHP_INI_DIR docker-php-ext-install pdo_mysql` (comment: "required by the MariaDB database"). Run the same command once in the current container.

3. **`.env.example`**: replace `DB_CONNECTION=sqlite` and the commented `DB_*` lines with a documented `## Database` section matching `compose.yaml`: `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=my_database`, `DB_USERNAME=username`, `DB_PASSWORD=password`. Since CI runs `composer setup` (which copies `.env.example`), CI picks this up with no workflow change.

4. **`config/database.php`**: default connection `env('DB_CONNECTION', 'mariadb')`.

5. **`phpunit.xml`**: `DB_CONNECTION=mariadb`, `DB_DATABASE=testing` (host, user and password come from `.env`). `RefreshDatabase` (already in `tests/Pest.php`) migrates once and wraps each test in a transaction.

6. **`composer.json`**: remove the `post-create-project-cmd` line that touches `database/database.sqlite` (skeleton leftover).

7. **README**: short "Database" section: `composer dev` starts MariaDB (phpMyAdmin on port 9090); tests use the `testing` database; after pulling this change, recreate the volume once so the test database is created: `docker compose down --volumes mariadb && docker compose up --detach --wait mariadb`.

## Steps the user does (I cannot read `.env`)

- Update the `DB_*` lines of `.env` as in `.env.example`.
- Optionally delete `database/database.sqlite` (ignored by git, holds the old local data).

## Execution order

1. Install `pdo_mysql` in the current container; edit files.
2. Recreate the MariaDB volume (`docker compose down --volumes mariadb && docker compose up --detach --wait mariadb`): it only holds the unused, empty app database, but **confirm with the user before running it**.
3. Ask the user to update `.env`, then `php artisan config:clear`.

## Verification

- `php -m | grep pdo_mysql`.
- `php artisan migrate:fresh --seed --seeder=DevelopmentSeeder`, then the Boost `database-connections` / `database-schema` tools show the `users` table on MariaDB.
- `php artisan test --compact` (full suite on the `testing` database); `vendor/bin/pint --dirty --format agent`.
- Open the app, sign in, open `/admin/users` (data comes from MariaDB; also visible in phpMyAdmin on port 9090).

## Outcome

<!-- outcome -->

> The app and the tests are set up to use the MariaDB container now, but your `.env` still points at SQLite. I couldn't read or edit it, so that part is yours. With the MariaDB credentials passed in for one run, all 87 tests pass, and the development database migrates and seeds: 30 edu-ID users (2 of them administrators) and 11 GitHub users.
>
> **One thing you need to do:** replace the database lines in `.env` with these, then run `php artisan config:clear`:
>
> ```dotenv
> DB_CONNECTION=mariadb
> DB_HOST=127.0.0.1
> DB_PORT=3306
> DB_DATABASE=my_database
> DB_USERNAME=username
> DB_PASSWORD=password
> ```
>
> Until you do, the app and `php artisan test` will fail with "Access denied for user 'root'". Once it's done, you can delete `database/database.sqlite`; it holds the old SQLite data and git ignores it.
>
> **What changed**
> - **[compose.yaml](compose.yaml):** I kept MariaDB 10.11, as you chose, so Laravel uses its `mariadb` driver. The container now also creates a `testing` database when its storage is first set up. I deleted and recreated the container's storage to get that database, as you approved; the old storage held only the unused, empty app database.
> - **Tests:** [phpunit.xml](phpunit.xml) now points them at the `testing` database instead of in-memory SQLite.
> - **Settings:** [.env.example](.env.example) has a documented Database section matching the container, and the default connection in [config/database.php](config/database.php) is now `mariadb`.
> - **Dev container:** PHP was missing the `pdo_mysql` extension it needs to talk to MariaDB. I installed it in the current container and added it to [post-create.sh](.devcontainer/post-create.sh) so rebuilds include it.
> - **[composer.json](composer.json):** removed the leftover step that created the SQLite file.
> - **README:** a short Database section, including how to recreate the container's storage if a teammate's predates the `testing` database.
>
> CI needs no workflow change. It already starts MariaDB, and its setup copies `.env.example`, so it picks up the new settings.
>
> `vite.config.js` also shows as changed, but I didn't touch it. Nothing is committed.
