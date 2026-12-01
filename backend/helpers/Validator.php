<?php

class Validator
{
    /**
     * True when every field is present and not empty.
     */
    public static function required(
        array $data,
        array $fields
    ): bool {

        return self::missing($data, $fields) === [];
    }

    /**
     * Returns the fields that are absent, null or blank.
     */
    public static function missing(array $data, array $fields): array
    {
        $missing = [];

        foreach ($fields as $field) {
            if (
                !array_key_exists($field, $data)
                || $data[$field] === null
                || (is_string($data[$field]) && trim($data[$field]) === '')
            ) {
                $missing[] = $field;
            }
        }

        return $missing;
    }

    public static function email(
        string $email
    ): bool {

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function numeric(
        $value
    ): bool {

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    }

    public static function inList($value, array $allowed): bool
    {
        return is_string($value) && in_array(strtoupper($value), $allowed, true);
    }

    /**
     * Parses a date or date-time string. Returns 'Y-m-d H:i:s' or null.
     */
    public static function datetime($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (Exception) {
            return null;
        }

        $errors = DateTimeImmutable::getLastErrors();

        if ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }
}
