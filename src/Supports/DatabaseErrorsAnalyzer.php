<?php

namespace SchemaOps\Dropper\Supports;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class DatabaseErrorsAnalyzer
{
    /**
     * Check it's a foreign key constraint error 
     * @param QueryException $e
     * @return bool
     */
    public function isForeignKeyConstraintError(QueryException $e)
    {
        $driver = Schema::getConnection()->getDriverName();
        $sqlState = $e->errorInfo[0] ?? null;
        $errorCode = $e->errorInfo[1] ?? null;
        $message = $e->getMessage();

        return match ($driver) {
            'mysql' => $errorCode == 1451,
            'pgsql' => $sqlState == '23503',
            'sqlite' => $errorCode == 787 || str_contains(strtolower($message), 'foreign key constraint'),
            'sqlsrv' => $errorCode == 547 || str_contains(strtolower($message), 'foreign key constraint'),
            default => false
        };
    }


}