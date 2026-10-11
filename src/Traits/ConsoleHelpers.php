<?php

namespace SchemaOps\Dropper\Traits;

trait ConsoleHelpers
{
    private function displayDropTableFailure($table)
    {
        $this->newLine();
        $this->error("Drop `{$table}` Table Failed");
    }
}