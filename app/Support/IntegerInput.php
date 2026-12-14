<?php

namespace App\Support;

use Illuminate\Http\Request;

class IntegerInput
{
    public static function normalize(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $request->input($field);
            if (is_array($value)) {
                $request->merge([$field => self::normalizeValues($value)]);
            } elseif (is_string($value) && ctype_digit($value)) {
                $request->merge([$field => self::normalizeValue($value)]);
            }
        }
    }

    private static function normalizeValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::normalizeValues($value);
            } elseif (is_string($value) && ctype_digit($value)) {
                $values[$key] = self::normalizeValue($value);
            }
        }

        return $values;
    }

    private static function normalizeValue(string $value): string
    {
        return ltrim($value, '0') ?: '0';
    }
}
