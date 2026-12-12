<?php

namespace App\Core\Api;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReadParameters
{
    public static function only(array $input, array $rules = []): array
    {
        $keys = array_unique(array_map(fn ($key) => explode('.', $key)[0], array_keys($rules)));
        $validation = ['query' => $keys ? 'array:'.implode(',', $keys) : 'array|size:0'];
        foreach ($rules as $key => $rule) {
            $validation['query.'.$key] = $rule;
        }

        return Validator::make(['query' => $input], $validation, ['*' => 'Parameter API tidak sah.'])->validate()['query'];
    }

    public static function page(array $input, array $sorts, array $filters = [], string $direction = 'asc'): array
    {
        $rules = [
            'page' => 'sometimes|integer|min:1|max:100000',
            'per_page' => 'sometimes|integer|in:10,25,50,100',
            'sort' => ['sometimes', 'string', Rule::in($sorts)],
            'direction' => 'sometimes|string|in:asc,desc',
            'search' => ['sometimes', 'nullable', 'string', 'max:160', function ($attribute, $value, $fail) {
                if (is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) < 3) {
                    $fail('Masukkan sedikitnya 3 karakter.');
                }
            }],
        ];
        if ($filters) {
            $rules['filters'] = 'sometimes|array:'.implode(',', array_keys($filters));
            foreach ($filters as $key => $rule) {
                $rules['filters.'.$key] = $rule;
            }
        }
        $data = self::only($input, $rules);

        return array_replace(['page' => 1, 'per_page' => 10, 'sort' => $sorts[0], 'direction' => $direction, 'filters' => []], $data, ['search' => trim($data['search'] ?? '')]);
    }

    public static function literal(string $search): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
    }
}
