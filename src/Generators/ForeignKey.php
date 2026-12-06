<?php

namespace SchemaOps\Dropper\Generators;

class ForeignKey
{
    /**
     * Generate foreign key migration definitions.
     *
     * @param  array<int, array<string, mixed>>  $foreignKeys
     * @param  array<int, array<string, mixed>|string>  $columns
     * @return array<int, string>
     */
    public function generate(array $foreignKeys, array $columns): array
    {
        $definitions = [];
        $existingColumns = $this->extractColumnNames($columns);

        foreach ($foreignKeys as $foreignKey) {
            $fkColumns = (array) ($foreignKey['columns'] ?? []);

            if (empty($fkColumns)) {
                continue;
            }

            // Verify local columns exist in the migration columns list
            if (! $this->columnsExist($fkColumns, $existingColumns)) {
                continue;
            }

            $foreignTable = $foreignKey['foreign_table'] ?? '';
            $foreignColumns = (array) ($foreignKey['foreign_columns'] ?? []);

            if (empty($foreignTable) || empty($foreignColumns)) {
                continue;
            }

            $definitions[] = $this->buildForeignKeyDefinition($foreignKey);
        }

        return $definitions;
    }

    /**
     * Build Blueprint foreign key definition statement.
     *
     * @param  array<string, mixed>  $foreignKey
     */
    public function buildForeignKeyDefinition(array $foreignKey): string
    {
        $columns = (array) ($foreignKey['columns'] ?? []);
        $foreignColumns = (array) ($foreignKey['foreign_columns'] ?? []);
        $foreignTable = $foreignKey['foreign_table'] ?? '';

        $isComposite = count($columns) > 1;

        if ($isComposite) {
            $localPart = "['".implode("', '", $columns)."']";
            $foreignPart = "['".implode("', '", $foreignColumns)."']";
        } else {
            $localPart = "'".($columns[0] ?? '')."'";
            $foreignPart = count($foreignColumns) > 1
                ? "['".implode("', '", $foreignColumns)."']"
                : "'".($foreignColumns[0] ?? '')."'";
        }

        $definition = "\$table->foreign({$localPart})->references({$foreignPart})->on('{$foreignTable}')";

        $onUpdate = strtolower(trim((string) ($foreignKey['on_update'] ?? '')));

        if ($this->hasNoActionOnUpdate($foreignKey)) {
            $definition .= '->noActionOnUpdate()';
        } elseif (! empty($onUpdate)) {
            $definition .= "->onUpdate('{$onUpdate}')";
        }

        $onDelete = strtolower(trim((string) ($foreignKey['on_delete'] ?? '')));

        if ($this->hasNoActionOnDelete($foreignKey)) {
            $definition .= '->noActionOnDelete()';
        } elseif (! empty($onDelete)) {
            $definition .= "->onDelete('{$onDelete}')";
        }

        return $definition.';';
    }

    /**
     * Check if a foreign key definition specifies 'no action' on update.
     *
     * @param  array<string, mixed>  $foreignKey
     */
    public function hasNoActionOnUpdate(array $foreignKey): bool
    {
        $onUpdate = strtolower(trim((string) ($foreignKey['on_update'] ?? '')));

        return in_array($onUpdate, ['no action', 'no_action', 'noaction', 'noactiononupdate'], true)
            || ! empty($foreignKey['noActionOnUpdate'])
            || ! empty($foreignKey['no_action_on_update']);
    }

    /**
     * Check if a foreign key definition specifies 'no action' on delete.
     *
     * @param  array<string, mixed>  $foreignKey
     */
    public function hasNoActionOnDelete(array $foreignKey): bool
    {
        $onDelete = strtolower(trim((string) ($foreignKey['on_delete'] ?? '')));

        return in_array($onDelete, ['no action', 'no_action', 'noaction', 'noactionondelete'], true)
            || ! empty($foreignKey['noActionOnDelete'])
            || ! empty($foreignKey['no_action_on_delete']);
    }

    /**
     * Check if all foreign key columns exist in the table columns list.
     *
     * @param  array<int, string>  $fkColumns
     * @param  array<int, string>  $existingColumns  lowercase.
     */
    public function columnsExist(array $fkColumns, array $existingColumns): bool
    {
        foreach ($fkColumns as $fkColumn) {
            if (! in_array(strtolower(trim($fkColumn)), $existingColumns, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Extract lowercase column names from table column definitions.
     *
     * @param  array<int, array<string, mixed>>|array<int, string>  $columns
     * @return array<int, string>
     */
    protected function extractColumnNames(array $columns): array
    {
        return array_map(function ($col) {
            if (is_array($col)) {
                return strtolower(trim((string) ($col['name'] ?? '')));
            }

            return strtolower(trim((string) $col));
        }, $columns);
    }
}
