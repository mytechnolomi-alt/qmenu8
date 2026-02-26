<?php

namespace Core;

use Components\Db\DB;

/**
 * Validator — اعتبارسنجی ورودی‌ها
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data, array $rules): self
    {
        $validator = new self($data);

        foreach ($rules as $field => $ruleStr) {
            $fieldRules = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            foreach ($fieldRules as $rule) {
                $validator->applyRule($field, $rule);
            }
        }

        return $validator;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }
        return null;
    }

    public function validated(): array
    {
        return array_intersect_key($this->data, $this->errors ? [] : $this->data);
    }

    // ── Rule Application ─────────────────

    private function applyRule(string $field, string $rule): void
    {
        $params = [];
        if (str_contains($rule, ':')) {
            [$rule, $paramStr] = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        }

        $value = $this->getValue($field);
        $label = $this->getLabel($field);

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || $value === []) {
                    $this->addError($field, "{$label} الزامی است");
                }
                break;

            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} معتبر نیست");
                }
                break;

            case 'min':
                $min = (int)$params[0];
                if (is_string($value) && mb_strlen($value) < $min) {
                    $this->addError($field, "{$label} باید حداقل {$min} کاراکتر باشد");
                }
                if (is_numeric($value) && $value < $min) {
                    $this->addError($field, "{$label} باید حداقل {$min} باشد");
                }
                break;

            case 'max':
                $max = (int)$params[0];
                if (is_string($value) && mb_strlen($value) > $max) {
                    $this->addError($field, "{$label} نباید بیشتر از {$max} کاراکتر باشد");
                }
                if (is_numeric($value) && $value > $max) {
                    $this->addError($field, "{$label} نباید بیشتر از {$max} باشد");
                }
                break;

            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, "{$label} باید عدد باشد");
                }
                break;

            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "{$label} باید عدد صحیح باشد");
                }
                break;

            case 'string':
                if ($value && !is_string($value)) {
                    $this->addError($field, "{$label} باید متن باشد");
                }
                break;

            case 'slug':
                if ($value && !preg_match('/^[a-z0-9\-]+$/', $value)) {
                    $this->addError($field, "{$label} فقط حروف انگلیسی کوچک، اعداد و خط تیره");
                }
                break;

            case 'phone':
                if ($value && !preg_match('/^09[0-9]{9}$/', $value)) {
                    $this->addError($field, "{$label} معتبر نیست (مثال: 09123456789)");
                }
                break;

            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "{$label} معتبر نیست");
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if ($value !== ($this->data[$confirmField] ?? null)) {
                    $this->addError($field, "تأیید {$label} مطابقت ندارد");
                }
                break;

            case 'unique':
                // unique:table,column,exceptId
                $table = $params[0];
                $column = $params[1] ?? $field;
                $exceptId = $params[2] ?? null;

                $db = DB::connection();
                $conditions = [$column => $value];

                if ($exceptId) {
                    $conditions['id !='] = $exceptId;
                }

                if ($db->exists($table, $conditions)) {
                    $this->addError($field, "{$label} قبلاً ثبت شده است");
                }
                break;

            case 'exists':
                // exists:table,column
                $table = $params[0];
                $column = $params[1] ?? 'id';

                $db = DB::connection();
                if (!$db->exists($table, [$column => $value])) {
                    $this->addError($field, "{$label} معتبر نیست");
                }
                break;

            case 'in':
                if ($value && !in_array($value, $params)) {
                    $this->addError($field, "{$label} معتبر نیست");
                }
                break;

            case 'json':
                if ($value && json_decode($value) === null) {
                    $this->addError($field, "{$label} باید JSON معتبر باشد");
                }
                break;

            case 'nullable':
                if ($value === null || $value === '') return;
                break;

            case 'array':
                if ($value && !is_array($value)) {
                    $this->addError($field, "{$label} باید آرایه باشد");
                }
                break;

            case 'image':
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                    $mime = mime_content_type($_FILES[$field]['tmp_name']);
                    if (!str_starts_with($mime, 'image/')) {
                        $this->addError($field, "{$label} باید تصویر باشد");
                    }
                }
                break;
        }
    }

    private function getValue(string $field)
    {
        $keys = explode('.', $field);
        $value = $this->data;

        foreach ($keys as $key) {
            if (is_array($value) && isset($value[$key])) {
                $value = $value[$key];
            } else {
                return null;
            }
        }

        return $value;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function getLabel(string $field): string
    {
        $labels = [
            'name'         => 'نام',
            'email'        => 'ایمیل',
            'phone'        => 'شماره تماس',
            'password'     => 'رمز عبور',
            'title'        => 'عنوان',
            'description'  => 'توضیحات',
            'price'        => 'قیمت',
            'slug'         => 'نامک',
            'address'      => 'آدرس',
            'category_id'  => 'دسته‌بندی',
        ];

        return $labels[$field] ?? $field;
    }
}
