<?php
// shared/Helpers/Validator.php

namespace CampRent\Shared\Helpers;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $ruleList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($ruleList as $rule) {
                $params = null;
                if (str_contains($rule, ':')) {
                    [$rule, $params] = explode(':', $rule, 2);
                }

                match ($rule) {
                    'required'     => $this->required($field, $value),
                    'string'       => $this->string($field, $value),
                    'integer'      => $this->integer($field, $value),
                    'numeric'      => $this->numeric($field, $value),
                    'email'        => $this->email($field, $value),
                    'phone'        => $this->phone($field, $value),
                    'date'         => $this->date($field, $value),
                    'date_after'   => $this->dateAfter($field, $value, $params),
                    'min'          => $this->min($field, $value, (int) $params),
                    'max'          => $this->max($field, $value, (int) $params),
                    'in'           => $this->in($field, $value, explode(',', $params)),
                    'exists'       => $this->exists($field, $value, $params),
                    'unique'       => $this->unique($field, $value, $params),
                    'array'        => $this->arrayType($field, $value),
                    default        => null,
                };
            }
        }

        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function required(string $field, mixed $value): void
    {
        if ($value === null || $value === '' || $value === []) {
            $this->addError($field, "{$field} wajib diisi.");
        }
    }

    private function string(string $field, mixed $value): void
    {
        if ($value !== null && !is_string($value)) {
            $this->addError($field, "{$field} harus berupa teks.");
        }
    }

    private function integer(string $field, mixed $value): void
    {
        if ($value !== null && !filter_var($value, FILTER_VALIDATE_INT)) {
            $this->addError($field, "{$field} harus berupa angka bulat.");
        }
    }

    private function numeric(string $field, mixed $value): void
    {
        if ($value !== null && !is_numeric($value)) {
            $this->addError($field, "{$field} harus berupa angka.");
        }
    }

    private function email(string $field, mixed $value): void
    {
        if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "{$field} harus berupa email yang valid.");
        }
    }

    private function phone(string $field, mixed $value): void
    {
        if ($value !== null && !preg_match('/^08[0-9]{8,12}$/', $value)) {
            $this->addError($field, "{$field} harus berupa nomor HP Indonesia yang valid.");
        }
    }

    private function date(string $field, mixed $value): void
    {
        if ($value !== null && strtotime($value) === false) {
            $this->addError($field, "{$field} harus berupa tanggal yang valid.");
        }
    }

    private function dateAfter(string $field, mixed $value, ?string $otherField): void
    {
        // Handled in controller with cross-field validation
    }

    private function min(string $field, mixed $value, int $min): void
    {
        if ($value !== null && strlen((string) $value) < $min) {
            $this->addError($field, "{$field} minimal {$min} karakter.");
        }
    }

    private function max(string $field, mixed $value, int $max): void
    {
        if ($value !== null && strlen((string) $value) > $max) {
            $this->addError($field, "{$field} maksimal {$max} karakter.");
        }
    }

    private function in(string $field, mixed $value, array $allowed): void
    {
        if ($value !== null && !in_array($value, $allowed)) {
            $this->addError($field, "{$field} harus salah satu dari: " . implode(', ', $allowed));
        }
    }

    private function exists(string $field, mixed $value, ?string $params): void
    {
        // params format: table.column
        if ($value !== null && $params) {
            [$table, $column] = explode('.', $params);
            $pdo = \CampRent\Shared\Database\Connection::getInstance();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
            $stmt->execute([$value]);
            if ($stmt->fetchColumn() == 0) {
                $this->addError($field, "{$field} tidak ditemukan.");
            }
        }
    }

    private function unique(string $field, mixed $value, ?string $params): void
    {
        if ($value !== null && $params) {
            [$table, $column] = explode('.', $params);
            $pdo = \CampRent\Shared\Database\Connection::getInstance();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
            $stmt->execute([$value]);
            if ($stmt->fetchColumn() > 0) {
                $this->addError($field, "{$field} sudah digunakan.");
            }
        }
    }

    private function arrayType(string $field, mixed $value): void
    {
        if ($value !== null && !is_array($value)) {
            $this->addError($field, "{$field} harus berupa array.");
        }
    }
}
