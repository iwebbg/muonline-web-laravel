# Testing

MuOnline Web has a disposable main test environment plus isolated SQL Server
fixtures for 97d+99i, 1.0M and S21. S6 currently has portable fixture and profile
matrix coverage rather than a separate native SQL workflow. All are separate
from the long-running application containers and configured databases.

## Regression checkpoint — 17 November 2026

After the S21/shared UI changes and administrative Help & Support addition:

| Check | Result |
| --- | --- |
| `./docker/compose test-all` main suite | 1,255 tests, 48,355 assertions passed |
| Profile matrix: 97d+99i / 1.0M / S6 / S21 | 5 tests per profile; 36 / 36 / 39 / 45 assertions passed |
| `./docker/compose test-integration` | 3 native 97d+99i tests, 40 assertions passed |
| `./docker/compose test-integration-1.0m` | 10 native 1.0M tests, 51 assertions passed |
| `./docker/compose test-integration-s21` | 30 native S21 tests, 201 assertions passed |
| Laravel Pint and `npm run build` | Passed |

The full regression caught three stale home-page assertions after moving full
event details to `/events`. These now verify the home link and the standalone
schedule, preserving database-anchored Castle Siege checks for 1.0M and S21.
Help & Support is checked for authentication, both locales, GM/demo access,
safe links and all four game profiles.

### Edge cases and recovery coverage

- `MarketPurchaseTest`, `MarketEscrowTest` and `ShopPurchaseTest` cover full-vault
  delivery fallback, request replay, insufficient funds, interrupted delivery
  and scheduler recovery. A second buyer using a stale sold listing is rejected
  without another debit, seller credit or item delivery.
- `WebStorageTest`, `JewelBankTest`, `ZenBankTest`, `RewardInventoryTest` and
  `AdminEconomyRecoveryTest` cover exact-item replay, retained box results,
  interrupted transfers, recovery commands and audited retries.
- Native S21 SQL tests cover rollback of extraction and paid counter changes
  when receipt writes fail. Separate SQL sessions race the same item delivery
  and paid-point operation: each commits one mutation and one receipt.

These are automated disposable-fixture checks, not a game-client session or a
production load test. The stale-listing test executes buyers sequentially;
the S21 concurrent tests exercise native receipts, not two complete Market
purchases with different buyers racing the application SQL database. That
end-to-end race/load rehearsal remains a production-readiness gate. S6 native
SQL behavior is not certified by its portable/profile-matrix checks alone.

## Prerequisites

Install Docker with the Compose plugin, clone the project as a Git working copy
and complete the normal local setup far enough for the development image and
Composer dependency volume to exist:

```bash
cp .env.example .env
cp docker/.env.example docker/.env
./docker/compose up --detach --build
```

The root `.env` may contain real local development connections. The test
workflows do not use those connections, but the files must exist because the
Compose wrapper validates the normal project setup before selecting a test
environment.

## Main test suite

Run all unit and feature tests with:

```bash
./docker/compose test
```

This command creates a one-shot PHP 8.5 container with the following safety
boundaries:

- SQLite `:memory:` is the only database available to the suite.
- The container has no network interface.
- `pdo_sqlsrv` is disabled in the test image.
- The project source is mounted read-only.
- Cache and storage paths use temporary in-memory filesystems.
- The container is removed automatically when PHPUnit exits.

PHPUnit and the Laravel base test case both verify the resolved environment,
driver and database before database-refresh traits can run. Tests stop before
migrations when any of those checks fail.

The main suite contains profile-independent application tests plus direct unit
and portable-adapter coverage for every registered profile. It is not a
replacement for the dedicated 97d+99i and 1.0M SQL Server suites or manual
MuEMU Season 6 commissioning against a cloned database and test server.

## Local all-profile verification

Run the complete isolated regression suite and then boot the application once
for every supported game/event profile with:

```bash
./docker/compose test-all
```

The command builds the network-isolated test image once, runs the full unit and
feature suite, and then runs the `profile-matrix` smoke group with each profile
listed in `tests/profile-matrix.txt`. The smoke group verifies profile and event
selection, resolves the selected adapter bundle, and renders public fixture
pages. A test assertion keeps that manifest synchronized with every profile in
`config/game.php`.

This is an optional local confidence check and is not currently a required CI
job. Normal PHPUnit arguments supplied to `test-all` constrain the full
regression stage; the short profile matrix always runs in full.

### Run a specific file

Prefer the narrowest file that covers the changed behavior:

```bash
./docker/compose test tests/Feature/MarketPageTest.php
```

Multiple files can be supplied in one run:

```bash
./docker/compose test \
    tests/Feature/DemoModeTest.php \
    tests/Feature/MarketPageTest.php
```

### Run a specific test

Pass normal PHPUnit arguments after the wrapper command:

```bash
./docker/compose test --filter=test_authenticated_market_page
```

Do not run PHPUnit or `php artisan test` inside the long-running `app`
container. Always use `./docker/compose test` so the network and driver
restrictions are present.

## SQL Server integration tests

SQLite verifies most application behavior quickly, but it cannot prove SQL
Server syntax, metadata, types or driver behavior. Run the integration suite
matching the changed adapter:

```bash
# darksteam_97d99i
./docker/compose test-integration

# darksteam_1_0m
./docker/compose test-integration-1.0m
```

Both integration workflows:

1. Create a separate internal-only Docker project.
2. Start SQL Server 2022 Developer without publishing a host port.
3. Create a temporary `MuOnline` database.
4. Load only the matching sanitized schema fixture through `sqlcmd`.
5. Run only the matching adapter test directory and PHPUnit configuration.
6. Remove the containers, internal network and database volume after the run,
   including after a failed test command.

The exact profile mapping is:

| Profile | Schema fixture | Test directory | PHPUnit configuration |
| --- | --- | --- | --- |
| `darksteam_97d99i` | `tests/Fixtures/SqlServer/97d99i-schema.sql` | `tests/Integration` | `phpunit.integration.xml` |
| `darksteam_1_0m` | `tests/Fixtures/SqlServer/1.0m-schema.sql` | `tests/Integration1_0M` | `phpunit.integration-1.0m.xml` |

The first integration run downloads the official SQL Server image and is much
slower than later runs. The image remains cached locally, but the database
volume never persists between runs.

The integration environment has fixed test-only credentials and the hostname
`sqlserver-test`. Its test bootstrap refuses any other SQL Server hostname,
database or username. It cannot resolve or connect to the SQL Server configured
in the root `.env`.

Run one integration file or method with the same argument style:

```bash
./docker/compose test-integration \
    tests/Integration/Game/Repositories/SqlServer97d99iAccountReadRepositoryTest.php

./docker/compose test-integration \
    --filter=test_repository_reads_owned_character_from_sql_server

./docker/compose test-integration-1.0m \
    tests/Integration1_0M/Game/Repositories/SqlServer1_0MAccountRepositoryTest.php
```

The uninstall shared-login regression also runs against case-sensitive server
metadata, where distinct databases may differ only by letter case:

```bash
INTEGRATION_SQLSERVER_COLLATION=SQL_Latin1_General_CP1_CS_AS \
    ./docker/compose test-integration --filter=SqlServerApplicationDatabaseUninstallerTest
```

This still uses only the disposable internal SQL Server. The legacy `MuOnline`
schema fixture retains its case-insensitive database collation independently
of the server setting. The case-distinct database test skips on the default
case-insensitive server and runs in the configuration above.

## PostgreSQL integration tests

The two Interweb profiles run against disposable PostgreSQL 18 containers, one
suite at a time:

```bash
./docker/compose test-integration-interweb
./docker/compose test-integration-interweb-s6
./docker/compose test-integration-interweb-s6 --filter=ItemEscrowTest
```

The Season 6 suite loads the schema of the server's migrations and a copy of its
`grants.sql`, then runs the website only as `mu_web_app` and `mu_web_game`.

## Using the legacy schema fixture

### Season 21 native adapter verification

The MUDevs S21 adapters have a separate disposable SQL Server
workflow:

```bash
./docker/compose test-integration-s21
```

It loads only `tests/Fixtures/SqlServer/mudevs-season-21-read-schema.sql` into
the new internal database `MuOnline_S21_Test`, runs
`tests/IntegrationSeason21` through `phpunit.integration-s21.xml`, and removes
the containers, internal network and volume. It never imports the full external
emulator scripts or connects to `MuOnline_S21`/`BattleCore_S21` on the LAN.

This sanitized fixture contains synthetic identities and the native read/write
structures needed by the adapter tests. Portable feature tests also load its
read-model projection into SQLite.
Native tests cover SQL Server pagination, bigint experience, index-based
progression joins, packed binary guild marks, full 6,000-byte warehouse reads,
extended-vault ownership and lossless preservation of the client-matched records.
`mudevs-season-21-warehouse-items.json` contains serial-anonymized item captures
and expected metadata from owner-supplied tooltips; unit tests use these without
connecting to the game server. The S21 read bundle is now registered and included
in `tests/profile-matrix.txt`; `test-all` checks all four profiles. The native
integration suite still explicitly selects its S21 repositories and sanitized
schema. `MuDevsSeason21WebsiteTest` separately exercises native login, the
private dashboard, balances, public pages, event administration and unavailable
operations through isolated SQLite HTTP requests.

The opt-in administrator warehouse preview is covered separately:

```bash
./docker/compose test tests/Feature/AdminMuDevsSeason21WarehouseTest.php
```

These tests use isolated storage fixtures for authentication/permission gates,
the disabled-feature response, validated native account/vault selection, exact
item rectangles, fallback artwork, omission of serial hex and socket bonus zero.
They do not use the LAN database. Manual client/website comparisons require an
explicit local `GAME_S21_WAREHOUSE_PREVIEW_ENABLED=true`; the default is false.

Run a single native case with the same PHPUnit argument convention:

```bash
./docker/compose test-integration-s21 --filter=test_reads_master_and_enhancement_progression_by_index_with_stale_names
```

### Existing legacy schema fixtures

The committed `97d99i-schema.sql` and `1.0m-schema.sql` files are compatibility
references for their matching DarksTeam database schemas. They contain the
required database settings, tables, constraints, views and stored procedures,
but no reusable fixture accounts or characters.

Never execute either fixture against a configured development, demonstration
or production game database. The matching automated integration workflow is
its only automatic consumer and loads it exclusively into a newly created
disposable database.

Integration tests insert their own sanitized records with reserved test names
and remove them during teardown. The complete database volume is then deleted.

## Recommended workflow

For an application change:

1. Run the narrowest affected unit or feature test.
2. Rerun that test after every change made to it.
3. Run `./docker/compose test` before committing.
4. Run the matching `test-integration` or `test-integration-1.0m` workflow when
   changing a game repository, database mapping, version profile or legacy
   schema fixture.
5. Perform manual browser testing separately for the affected user workflow.

Before publishing a branch that changes shared game adapters or version
profiles, run the complete supported-version matrix:

```bash
./docker/compose test
./docker/compose test-integration
./docker/compose test-integration-1.0m
```

Automated tests do not replace manual verification against dedicated test
accounts when enabling live game writes, payment callbacks or external mail.

## Investigating failures

First identify which environment failed:

- Main-suite failures mention `phpunit.xml`, SQLite and usually `:memory:`.
- Integration failures mention the matching `phpunit.integration*.xml`,
  `sqlsrv` and the `sqlserver-test` host.

A missing legacy table in the main suite normally means the test did not create
its portable fixture schema or did not replace a repository that is outside the
behavior under test. It is not a reason to reconnect the test to a live game
database.

When schema initialization fails, inspect the `sqlserver-schema` output in the
same command. The wrapper preserves the failing exit code and still removes the
temporary integration resources.
