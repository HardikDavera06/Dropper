<?php

namespace SchemaOps\Dropper\DataTransferObjects;

class DropResults
{
    /**
     * @var array<int, array{table: string, message: string}>
     */
    private array $errors = [];

    /**
     * @var array<int, array{table: string, message: string}>
     */
    private array $successes = [];

    /**
     * Check has error messages
     * @return bool
     */
    public function hasErrors(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Check has success messages
     * @return bool
     */
    public function hasSucesses(): bool
    {
        return !empty($this->successes);
    }

    /**
     * Return all error messages
     * @return array
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Return all success messages
     * @return array
     */
    public function successes(): array
    {
        return $this->successes;
    }

    /**
     * Add new error message
     * @param string $message
     * @param string $table
     * @return void
     */
    public function addError(string $message, string $table = ''): void
    {
        $this->errors[] = new class ($table, $message) {
            public string $table;
            public string $message;

            public function __construct(string $table = '', string $message)
            {
                $this->table = $table;
                $this->message = $message;
            }
        };
    }

    /**
     * Add new success message
     * @param string $table
     * @param string $message
     * @return void
     */
    public function addSuccess(string $table, string $message): void
    {
        $this->successes[] = new class ($table, $message) {
            public string $table;
            public string $message;

            public function __construct(string $table, string $message)
            {
                $this->table = $table;
                $this->message = $message;
            }
        };
    }
}