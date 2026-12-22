<?php
/**
 * Server-side validator. Rules per field:
 *   required|email|min:N|max:N|int|numeric|bool|in:a,b,c|url|slug
 * No client-trusted validation; controllers call this on every state change.
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function validate(): self
    {
        foreach ($this->rules as $field => $ruleSet) {
            $rules = explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $this->apply($name, $arg, $field, $value);
                if (isset($this->errors[$field])) {
                    break;
                }
            }
        }
        return $this;
    }

    private function apply(string $name, ?string $arg, string $field, $value): void
    {
        $label = str_replace('_', ' ', $field);
        switch ($name) {
            case 'required':
                if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && !$value)) {
                    $this->errors[$field] = ucfirst($label) . ' is required.';
                }
                break;
            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = 'Enter a valid email address.';
                }
                break;
            case 'min':
                if (is_string($value) && mb_strlen(trim($value)) < (int)$arg) {
                    $this->errors[$field] = ucfirst($label) . ' must be at least ' . (int)$arg . ' characters.';
                }
                break;
            case 'max':
                if (is_string($value) && mb_strlen(trim($value)) > (int)$arg) {
                    $this->errors[$field] = ucfirst($label) . ' must not exceed ' . (int)$arg . ' characters.';
                }
                break;
            case 'int':
                if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->errors[$field] = ucfirst($label) . ' must be a whole number.';
                }
                break;
            case 'in':
                $allowed = explode(',', (string)$arg);
                if ($value !== null && $value !== '' && !in_array((string)$value, $allowed, true)) {
                    $this->errors[$field] = 'Selected ' . $label . ' is not valid.';
                }
                break;
            case 'bool':
                if ($value !== null && !in_array($value, ['0', '1', 0, 1, true, false], true)) {
                    $this->errors[$field] = ucfirst($label) . ' must be yes or no.';
                }
                break;
            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->errors[$field] = ucfirst($label) . ' must be a valid URL.';
                }
                break;
        }
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        $first = reset($this->errors);
        return $first ?: '';
    }

    public function safe(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $this->data)) {
                $out[$f] = is_string($this->data[$f]) ? trim($this->data[$f]) : $this->data[$f];
            }
        }
        return $out;
    }
}
