<?php

namespace SchemaOps\Dropper\Generators;

use SchemaOps\Dropper\DataTransferObjects\DropResults;
use SchemaOps\Dropper\DataTransferObjects\TableDefinition;
use SchemaOps\Dropper\Supports\ColumnTypeValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrationGenerator
{
    /**
     * Column generator instance.
     */
    protected Column $column;

    /**
     * Index generator instance.
     */
    protected Index $index;

    /**
     * Foreign key generator instance.
     */
    protected ForeignKey $foreignKey;

    /**
     * Create a new MigrationGenerator instance.
     */
    public function __construct(
        Column $column,
        Index $index,
        ForeignKey $foreignKey
    ) {
        $this->column = $column;
        $this->index = $index;
        $this->foreignKey = $foreignKey;
    }

    /**
     * Generate table migration.
     */
    public function generate(
        TableDefinition $tableDefinition,
        bool $force,
        DropResults &$result
    ): void {
        $stub = file_get_contents(__DIR__ . '/../stubs/restore-table-migration.stub');

        $this->toggleForeignKeyCheck($stub, $force);

        $stub = str_replace('{{$table}}', $tableDefinition->table, $stub);

        $body = $this->buildSchemaBody($tableDefinition);

        if (str_contains($stub, '{{$body}}')) {
            $stub = str_replace('{{$body}}', $body, $stub);
        }

        $stub = $this->cleanWhitespace($stub);

        // Create & add migration file in laravel application's -> database/migrations directory
        $migrationName = $this->write($tableDefinition->table, $stub);

        $result->addSuccess($tableDefinition->table, "migration {$migrationName} generated");

        if (Schema::hasTable('migrations')) {

            $latestBatch = DB::table('migrations')->max('batch');

            $nextBatch = ($latestBatch ?? 0) + 1;

            DB::table('migrations')->insert([
                'migration' => $migrationName,
                'batch' => $nextBatch,
            ]);

            $result->addSuccess($tableDefinition->table, "Table logged with batch {$nextBatch}");
        } else {
            $result->addError($tableDefinition->table, "Migrations table not found for batch log");
        }

    }

    /**
     * Build the complete body content for Schema::create blueprint.
     */
    public function buildSchemaBody(TableDefinition $tableDefinition): string
    {
        $sections = [];

        $tableCollation = $this->generateTableCollation($tableDefinition);
        if ($tableCollation !== null) {
            $sections[] = $tableCollation;
        }

        $columns = $this->generateColumns($tableDefinition);
        if (!empty($columns)) {
            $sections[] = implode("\n            ", $columns);
        }

        $foreignKeys = $this->generateForeignKeys($tableDefinition);
        if (!empty($foreignKeys)) {
            $sections[] = implode("\n            ", $foreignKeys);
        }

        $indexes = $this->generateIndexes($tableDefinition);
        if (!empty($indexes)) {
            $sections[] = implode("\n            ", $indexes);
        }

        return implode("\n\n            ", $sections);
    }

    /**
     * Generate column migration statements.
     *
     * @param  TableDefinition  $tableDefinition  
     * @return array<int, string> 
     */
    public function generateColumns(TableDefinition $tableDefinition): array
    {
        if (empty($tableDefinition->columns) || empty($tableDefinition->table)) {
            return [];
        }

        return $this->column->generate(
            $tableDefinition->columns,
            $tableDefinition->table,
            $tableDefinition->indexes ?? [],
            $tableDefinition->foreignKeys ?? []
        );
    }

    /**
     * Generate foreign key migration statements.
     *
     * @param  TableDefinition  $tableDefinition 
     * @return array<int, string> 
     */
    public function generateForeignKeys(TableDefinition $tableDefinition): array
    {
        if (empty($tableDefinition->foreignKeys) || empty($tableDefinition->columns)) {
            return [];
        }

        return $this->foreignKey->generate(
            $tableDefinition->foreignKeys,
            $tableDefinition->columns
        );
    }

    /**
     * Generate composite index migration statements.
     *
     * @param  TableDefinition  $tableDefinition
     * @return array<int, string> 
     */
    public function generateIndexes(TableDefinition $tableDefinition): array
    {
        if (empty($tableDefinition->indexes)) {
            return [];
        }

        return $this->index->generate(
            $tableDefinition->indexes,
            $tableDefinition->foreignKeys ?? []
        );
    }

    /**
     * Generate table collation Blueprint statement if collation is not the default.
     *
     * @param  TableDefinition  $tableDefinition 
     * @return string|null 
     */
    public function generateTableCollation(TableDefinition $tableDefinition): ?string
    {
        $collation = $tableDefinition->options['collation'] ?? null;

        if (ColumnTypeValidator::hasExplicitCollation($collation)) {
            return "\$table->collation('{$collation}');";
        }

        return null;
    }

    /**
     * Toggle foreign key check constraints in migration stub.
     *
     * @param  string  $stub  Migration stub content passed by reference.
     * @param  bool  $force  Whether to disable foreign key checks during migration creation.
     */
    protected function toggleForeignKeyCheck(string &$stub, bool $force): void
    {
        if ($force) {
            $stub = str_replace(
                ['{{$foreignKeyCheckDisable}}', '{{$foreignKeyCheckEnable}}'],
                ['Schema::disableForeignKeyConstraints();', 'Schema::enableForeignKeyConstraints();'],
                $stub
            );
        } else {
            $stub = str_replace(
                ['{{$foreignKeyCheckDisable}}', '{{$foreignKeyCheckEnable}}'],
                ['', ''],
                $stub
            );
        }
    }

    /**
     * Clean up unnecessary blank lines and trailing whitespace from migration stub.
     *
     * @param  string  $content  Raw migration content.
     * @return string Cleaned migration content.
     */
    public function cleanWhitespace(string $content): string
    {
        $content = preg_replace('/[ \t]+$/m', '', $content);
        $content = preg_replace("/(\r?\n){3,}/", '$1$1', $content);

        return $content;
    }

    /**
     * Add a migration file inside database/migrations.
     *
     * @param  string  $table  Table name.
     * @param  string  $migration  Migration content.
     * @return string Migration name without .php extension.
     */
    public function write(string $table, string $migration): string
    {
        $migrationDir = database_path('migrations'); 

        if (!is_dir($migrationDir)) {
            mkdir($migrationDir, 0755, true);
        }

        $baseName = date('Y_m_d_His') . "_restore_{$table}_table";
        $fileName = "{$baseName}.php";
        $path = $migrationDir . DIRECTORY_SEPARATOR . $fileName;

        $counter = 1;
        while (file_exists($path)) {
            $fileName = "{$baseName}_{$counter}.php";
            $path = $migrationDir . DIRECTORY_SEPARATOR . $fileName;
            $counter++;
        }

        file_put_contents($path, $migration);

        return pathinfo($fileName, PATHINFO_FILENAME);
    }
}
