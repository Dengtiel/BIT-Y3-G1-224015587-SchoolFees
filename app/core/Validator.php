<?php
declare(strict_types=1);

/**
 * Small fluent server-side validator. Keeps only the first error per field.
 *   $v = (new Validator($data))->required('email', 'Email')->email('email', 'Email');
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    private function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, "{$label} is required.");
        }
        return $this;
    }

    public function minLen(string $field, int $min, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && mb_strlen($v) < $min) {
            $this->addError($field, "{$label} must be at least {$min} characters.");
        }
        return $this;
    }

    public function maxLen(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->addError($field, "{$label} must not exceed {$max} characters.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "{$label} must be a valid email address.");
        }
        return $this;
    }

    public function regex(string $field, string $pattern, string $message): self
    {
        $v = $this->value($field);
        if ($v !== '' && !preg_match($pattern, $v)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->addError($field, "{$label} has an invalid value.");
        }
        return $this;
    }

    /** Positive money amount with max 2 decimals. */
    public function money(string $field, string $label, float $max = 99999999.99): self
    {
        $v = $this->value($field);
        if ($v === '') {
            return $this;
        }
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $v)) {
            $this->addError($field, "{$label} must be a number with at most 2 decimal places.");
        } elseif ((float) $v <= 0) {
            $this->addError($field, "{$label} must be greater than zero.");
        } elseif ((float) $v > $max) {
            $this->addError($field, "{$label} is too large.");
        }
        return $this;
    }

    public function date(string $field, string $label, bool $allowFuture = false): self
    {
        $v = $this->value($field);
        if ($v === '') {
            return $this;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            $this->addError($field, "{$label} must be a valid date (YYYY-MM-DD).");
        } elseif (!$allowFuture && $d > new DateTime('today')) {
            $this->addError($field, "{$label} cannot be in the future.");
        }
        return $this;
    }

    public function matches(string $field, string $other, string $message): self
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
