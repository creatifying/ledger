<?php
/**
 * Input Validation
 * Daybook Application
 */

class Validator {
    private array $errors = [];
    private array $data = [];
    
    public function __construct(array $data) {
        $this->data = $data;
    }
    
    /**
     * Validate required field
     */
    public function required(string $field, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (!isset($this->data[$field]) || trim((string)$this->data[$field]) === '') {
            $this->errors[$field] = "{$label} is required";
        }
        
        return $this;
    }
    
    /**
     * Validate email
     */
    public function email(string $field, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "{$label} must be a valid email address";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate minimum length
     */
    public function minLength(string $field, int $min, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && strlen((string)$this->data[$field]) < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters";
        }
        
        return $this;
    }
    
    /**
     * Validate maximum length
     */
    public function maxLength(string $field, int $max, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && strlen((string)$this->data[$field]) > $max) {
            $this->errors[$field] = "{$label} must not exceed {$max} characters";
        }
        
        return $this;
    }
    
    /**
     * Validate numeric
     */
    public function numeric(string $field, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!is_numeric($this->data[$field])) {
                $this->errors[$field] = "{$label} must be a number";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate minimum value
     */
    public function min(string $field, float $min, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && is_numeric($this->data[$field])) {
            if ((float)$this->data[$field] < $min) {
                $this->errors[$field] = "{$label} must be at least {$min}";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate maximum value
     */
    public function max(string $field, float $max, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && is_numeric($this->data[$field])) {
            if ((float)$this->data[$field] > $max) {
                $this->errors[$field] = "{$label} must not exceed {$max}";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate date format
     */
    public function date(string $field, string $format = 'Y-m-d', string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            $d = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field] = "{$label} must be a valid date";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate value is in list
     */
    public function in(string $field, array $values, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!in_array($this->data[$field], $values, true)) {
                $this->errors[$field] = "{$label} contains an invalid value";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate phone number
     */
    public function phone(string $field, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        
        if (isset($this->data[$field]) && !empty($this->data[$field])) {
            if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $this->data[$field])) {
                $this->errors[$field] = "{$label} must be a valid phone number";
            }
        }
        
        return $this;
    }
    
    /**
     * Validate match with another field
     */
    public function matches(string $field, string $otherField, string $label = null): self {
        $label = $label ?? ucfirst(str_replace('_', ' ', $field));
        $otherLabel = ucfirst(str_replace('_', ' ', $otherField));
        
        if (isset($this->data[$field]) && isset($this->data[$otherField])) {
            if ($this->data[$field] !== $this->data[$otherField]) {
                $this->errors[$field] = "{$label} must match {$otherLabel}";
            }
        }
        
        return $this;
    }
    
    /**
     * Custom validation with callback
     */
    public function custom(string $field, callable $callback, string $message): self {
        if (isset($this->data[$field])) {
            if (!$callback($this->data[$field], $this->data)) {
                $this->errors[$field] = $message;
            }
        }
        
        return $this;
    }
    
    /**
     * Skip validation if field is empty
     */
    public function optional(string $field): self {
        if (!isset($this->data[$field]) || trim((string)$this->data[$field]) === '') {
            // Remove any errors for this optional field
            unset($this->errors[$field]);
        }
        
        return $this;
    }
    
    /**
     * Check if validation passed
     */
    public function passes(): bool {
        return empty($this->errors);
    }
    
    /**
     * Check if validation failed
     */
    public function fails(): bool {
        return !$this->passes();
    }
    
    /**
     * Get all errors
     */
    public function errors(): array {
        return $this->errors;
    }
    
    /**
     * Get first error message
     */
    public function firstError(): ?string {
        return $this->errors ? reset($this->errors) : null;
    }
    
    /**
     * Get validated data
     */
    public function validated(): array {
        $validated = [];
        foreach ($this->data as $key => $value) {
            if (!isset($this->errors[$key])) {
                $validated[$key] = $value;
            }
        }
        return $validated;
    }
}

/**
 * Create validator instance
 */
function validate(array $data): Validator {
    return new Validator($data);
}
