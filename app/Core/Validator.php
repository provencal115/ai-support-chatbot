<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    private function __construct(private readonly array $data, private readonly array $rules)
    {
    }

    public static function make(array $data, array $rules): self
    {
        $validator = new self($data, $rules);
        $validator->validate();

        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $value = trim((string) ($this->data[$field] ?? ''));
            foreach (explode('|', $ruleString) as $rule) {
                if ($this->apply($field, $value, $rule)) {
                    break;
                }
            }
        }
    }

    private function apply(string $field, string $value, string $rule): bool
    {
        if ($rule === 'required') {
            if ($value === '') {
                $this->errors[$field] = 'This field is required.';

                return true;
            }

            return false;
        }

        if ($value === '') {
            return false;
        }

        if ($rule === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Enter a valid email address.';

            return true;
        }

        if ($rule === 'phone') {
            $digits = preg_replace('/\D+/', '', $value) ?? '';
            if (!preg_match('/^[0-9+\s().-]{6,40}$/', $value) || strlen($digits) < 6) {
                $this->errors[$field] = 'Enter a valid phone number.';

                return true;
            }
        }

        if ($rule === 'integer' && !preg_match('/^-?\d+$/', $value)) {
            $this->errors[$field] = 'Enter a whole number.';

            return true;
        }

        if (str_starts_with($rule, 'min:')) {
            $min = (int) substr($rule, 4);
            if (mb_strlen($value) < $min) {
                $this->errors[$field] = "Use at least {$min} characters.";

                return true;
            }
        }

        if (str_starts_with($rule, 'max:')) {
            $max = (int) substr($rule, 4);
            if (mb_strlen($value) > $max) {
                $this->errors[$field] = "Use no more than {$max} characters.";

                return true;
            }
        }

        if (str_starts_with($rule, 'in:')) {
            $options = explode(',', substr($rule, 3));
            if (!in_array($value, $options, true)) {
                $this->errors[$field] = 'Choose a valid option.';

                return true;
            }
        }

        if ($rule === 'password') {
            $hasLetter = preg_match('/\p{L}/u', $value) === 1;
            $hasNumber = preg_match('/\d/', $value) === 1;
            if (mb_strlen($value) < 10 || !$hasLetter || !$hasNumber) {
                $this->errors[$field] = 'Use at least 10 characters, including a letter and a number.';

                return true;
            }
        }

        if ($rule === 'confirmed') {
            $confirmation = trim((string) ($this->data[$field . '_confirmation'] ?? ''));
            if (!hash_equals($value, $confirmation)) {
                $this->errors[$field] = 'The confirmation does not match.';

                return true;
            }
        }

        return false;
    }
}
