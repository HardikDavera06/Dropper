<div align="center">

Dropper

Drop Laravel database tables from Artisan — with automatic, rollback-ready migration backups.

<p>   
    <a href="https://packagist.org/packages/schema-ops/dropper">
        <img src="https://img.shields.io/packagist/v/schema-ops/dropper.svg?style=flat-square" alt="Latest Version">
    </a>   
    <a href="https://packagist.org/packages/schema-ops/dropper">
        <img src="https://img.shields.io/packagist/php-v/schema-ops/dropper.svg?style=flat-square" alt="PHP Version">
    </a>   
    <a href="https://github.com/HardikDavera06/Dropper/blob/main/LICENSE">
        <img src="https://img.shields.io/github/license/HardikDavera06/Dropper.svg?style=flat-square" alt="License">
    </a> 
</p>

</div>

---

## Why Dropper?

Dropping tables manually during development or schema refactoring usually means either:
- Running raw SQL (`DROP TABLE ...`) and losing track of your Laravel migration history, or
- Writing a boilerplate migration file by hand just to drop one or more tables — and still losing the exact table definition if you change your mind later.

**Dropper** (`schema-ops/dropper`) gives you a single Artisan command, `php artisan drop:table`, to drop one or multiple database tables cleanly, bypass foreign key constraint blocks when needed with `--force`, and optionally snapshot the live table schema into a ready-to-rollback Laravel migration with `--backup`.

If you drop a table with `--backup` and realize you need it back, just run:

```bash
php artisan migrate:rollback
```

Your table structure — columns, modifiers, indexes, collations, and foreign keys — is restored automatically.

---

## Features

- **Drop one or many tables at once** — Pass a single table or a table list separated by spaces, commas, or both.
- **Automatic restore migrations (`--backup`)** — Inspects the live table schema *before* dropping it, generates a `YYYY_MM_DD_His_restore_<table>_table.php` migration in `database/migrations`, and logs it as the next batch in the `migrations` table.
- **Foreign key bypass (`--force`)** — Temporarily disables foreign key constraint checks while dropping referenced tables and reliably re-enables them afterward.
- **Smart error reporting** — Continues processing remaining tables if one fails, and translates driver-specific foreign key errors (MySQL) into readable Artisan error messages.
- **Rich schema reconstruction** — Preserves auto-increment primary keys, column lengths/precision/enum values, `unsigned`, `nullable`, defaults (`useCurrent()`, `useCurrentOnUpdate()`), column & table collations, comments, single/composite/fulltext/spatial indexes, and foreign key `onUpdate`/`onDelete` actions.
- **Zero-config Laravel auto-discovery** — Registers `DropTableCommands` automatically via `DropperServiceProvider`.

---

## Requirements

- **PHP:** `^8.2`
- **Laravel:** `^11.0` or `^12.0` (`illuminate/support`, `illuminate/console`, `illuminate/database`)

> **Database Driver Note:** Column type mapping (`MySQLColumnType`) and `information_schema` enrichment (`EXTRA`, collations, table options) are tailored for **MySQL / MariaDB**. Driver-level foreign key constraint error detection supports **MySQL**.

---

## Installation

Install the package via Composer:

```bash
composer require schema-ops/dropper
```

Laravel will automatically discover and register `SchemaOps\Dropper\DropperServiceProvider`. No config publishing or manual provider registration is required.

---

## Usage

### Command Signature

```bash
php artisan drop:table {table*} {--force} {--backup}
```

### Arguments & Options

| Argument / Option | Description |
| --- | --- |
| `table*` | **Required.** One or more table names separated by spaces, commas, or both. |
| `--force` | Disables foreign key constraint checks before dropping tables and re-enables them afterward. When used with `--backup`, it also wraps the generated migration's `up()` drop statement with constraint toggles. |
| `--backup` | Inspects each table before dropping, writes a restore migration into `database/migrations/`, and records it in the `migrations` table as a new batch for `migrate:rollback`. |

---

### Examples

#### 1. Drop a single table

```bash
php artisan drop:table temp_logs
```

#### 2. Drop multiple tables in one command

Separate table names with spaces:

```bash
php artisan drop:table temp_logs legacy_sessions old_exports
```

Or separate them with commas:

```bash
php artisan drop:table temp_logs,legacy_sessions,old_exports
```

Space- and comma-separated names can also be mixed.

Each table is processed individually. If one table does not exist or hits a foreign key error, Dropper reports the failure for that table and still continues dropping the others.

#### 3. Drop a table with a rollback-ready backup (`--backup`)

```bash
php artisan drop:table invoices --backup
```

What happens:
1. Dropper inspects `invoices` (columns, indexes, foreign keys, collations).
2. Drops `invoices` from the database.
3. Generates `database/migrations/2026_12_06_140000_restore_invoices_table.php`.
4. Inserts the migration into your `migrations` table with `latestBatch + 1`.

Changed your mind? Restore the table immediately:

```bash
php artisan migrate:rollback
```

#### 4. Drop tables referenced by foreign keys (`--force`)

If another table has a foreign key referencing the table you want to drop, the database will normally reject the drop with a constraint error:

```bash
php artisan drop:table users
# ERROR  Drop `users` Table Failed
# `users` table referenced by a foreign key constraint in another table.
```

Use `--force` to temporarily disable foreign key checks during the drop:

```bash
php artisan drop:table users --force
```

Foreign key checks are always re-enabled in a `finally` block—even if an error occurs.

#### 5. Combine `--force` and `--backup` (Recommended for Refactoring)

```bash
php artisan drop:table orders order_items --force --backup
```

This safely drops tightly coupled tables **and** generates restore migrations where the `up()` method itself wraps `Schema::dropIfExists(...)` inside `Schema::disableForeignKeyConstraints()` and `Schema::enableForeignKeyConstraints()`.

---

## How `--backup` Works Under the Hood

When `--backup` is passed, Dropper executes the following pipeline for every existing table:

```text
  drop:table <table> --backup
         │
         ▼
  1. TableInspector::inspect()
     Reads columns, indexes, foreign keys, and table collations
         │
         ▼
  2. Schema::dropIfExists(<table>)
     Drops the live table (with FK checks disabled if --force is set)
         │
         ▼
  3. MigrationGenerator::generate()
     Renders Blueprint definitions into database/migrations/*_restore_<table>_table.php
         │
         ▼
  4. Batch Logging
     Inserts the generated migration into `migrations` with batch = max(batch) + 1
```

### Example Generated Migration

Running `php artisan drop:table orders --force --backup` produces a migration file in `database/migrations/` similar to:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists("orders");
        Schema::enableForeignKeyConstraints();
    }

    public function down()
    {
        Schema::create("orders", function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('order_number', 64)->unique();
            $table->decimal('total', 10, 2)->default(0.00);
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
```

- Running `php artisan migrate:rollback` executes `down()` and recreates the table.
- Re-running `php artisan migrate` executes `up()` and drops the table again, keeping your team's schema history consistent.

---

## What Schema Details Are Preserved?

When generating backup migrations, Dropper reconstructs:

- **Column Types:** `bigIncrements`, `increments`, `smallIncrements`, `tinyIncrements`, `mediumIncrements`, integers (`tinyInteger`, `smallInteger`, `mediumInteger`, `integer`, `bigInteger`, and unsigned variants), `boolean` (`tinyint(1)` / `bit`), `decimal(precision, scale)`, `float`, `double`, `char`, `string` (with custom lengths), `binary`, `tinyText`, `text`, `mediumText`, `longText`, `enum`, `set`, `date`, `time`, `dateTime`, `timestamp`, `year`, `json`, and `geometry` types.
- **Column Modifiers:** `->autoIncrement()`, `->unsigned()`, `->collation(...)`, `->nullable()`, `->default(...)`, `->useCurrent()`, `->useCurrentOnUpdate()`, and `->comment(...)`.
- **Indexes:** Single-column inline `->primary()`, `->unique()`, `->index()`, `->fullText()`, `->spatialIndex()`, plus composite `primary`, `unique`, `index`, `fullText`, and `spatialIndex` definitions (while skipping redundant MySQL FK-backing indexes).
- **Foreign Keys:** Single and composite `->foreign(...)->references(...)->on(...)` constraints with `->onUpdate(...)` / `->noActionOnUpdate()` and `->onDelete(...)` / `->noActionOnDelete()`.
- **Table Collation:** Explicit `$table->collation(...)` when the table uses a non-default collation.

---

## Important Notes

- **Schema backup, not row data:** `--backup` backs up the **table schema** as a Laravel migration so you can restore the structure via `migrate:rollback`. It does not dump or back up existing table rows.
- **Migrations table requirement for rollback logging:** Batch logging requires your database's `migrations` table to exist (standard in Laravel apps after running `php artisan migrate`). If `migrations` does not exist, the migration file is still written to `database/migrations/`, and Dropper notifies you that batch logging was skipped.
- **Always use caution in production:** Dropping tables permanently deletes their stored rows. Make sure you have a database snapshot before running `drop:table` in production environments.

---

## Contributing

Contributions, issues, and feature requests are welcome! Feel free to open an issue or submit a pull request on [GitHub](https://github.com/HardikDavera06/Dropper).

---

## License

Dropper is open-sourced software licensed under the [MIT license](LICENSE).
