<?php
declare(strict_types=1);

final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];
    /** @var array<string,mixed> */
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $message = 'Pole je povinné.'): self
    {
        $value = trim((string)($this->data[$field] ?? ''));
        if ($value === '' && !isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function email(string $field, string $message = 'Neplatný e-mail.'): self
    {
        $value = trim((string)($this->data[$field] ?? ''));
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL) && !isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $message = ''): self
    {
        $value = trim((string)($this->data[$field] ?? ''));
        if ($value !== '' && mb_strlen($value) < $min && !isset($this->errors[$field])) {
            $this->errors[$field] = $message !== '' ? $message : "Minimální délka je $min znaků.";
        }
        return $this;
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getError(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }
}
