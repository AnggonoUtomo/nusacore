<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TableState
{
    public function parse(array $input, TableDefinition $definition, array $settings, User $actor): array
    {
        $columns = $definition->columnsFor($actor);
        $rules = [
            'search' => ['bail', 'sometimes', 'nullable', 'string', 'max:160', function ($attribute, $value, $fail) use ($settings) {
                if (trim($value ?? '') !== '' && mb_strlen(trim($value)) < $settings['search_min_chars']) {
                    $fail('Masukkan sedikitnya '.$settings['search_min_chars'].' karakter.');
                }
            }],
            'sort' => ['sometimes', Rule::in(array_column(array_filter($columns, fn ($c) => $c['sortable']), 'key'))],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', Rule::in($settings['page_size_options'])],
            'page' => 'sometimes|integer|min:1|max:100000',
            'columns' => 'sometimes|array|min:1|max:30',
            'columns.*' => ['required', 'string', 'distinct', Rule::in(array_column($columns, 'key'))],
            'filters' => 'sometimes|array:'.implode(',', array_column($definition->filters, 'key')),
        ];
        foreach ($definition->filters as $filter) {
            $rules['filters.'.$filter['key']] = ['sometimes', Rule::in(array_keys($filter['options']))];
        }
        $data = Validator::make($input, $rules, TableValidation::MESSAGES, TableValidation::ATTRIBUTES)->validate();
        $visible = $data['columns'] ?? array_column(array_filter($columns, fn ($c) => $c['key'] !== 'message'), 'key');
        $required = array_column(array_filter($columns, fn ($c) => $c['required'] ?? false), 'key');

        return ['search' => trim($data['search'] ?? ''), 'sort' => $data['sort'] ?? $definition->defaultSort,
            'direction' => $data['direction'] ?? 'desc', 'page' => (int) ($data['page'] ?? 1),
            'per_page' => (int) ($data['per_page'] ?? $settings['page_size_default']),
            'columns' => array_values(array_unique([...$required, ...$visible])),
            'filters' => array_replace(array_fill_keys(array_column($definition->filters, 'key'), 'all'), $data['filters'] ?? [])];
    }

    public function restore(array $saved, TableDefinition $definition, array $settings, User $actor): array
    {
        $candidate = $saved;
        $columns = $definition->columnsFor($actor);
        $candidate['columns'] = array_values(array_intersect($saved['columns'] ?? [], array_column($columns, 'key')));
        if (! $candidate['columns']) {
            unset($candidate['columns']);
        }
        $candidate['filters'] = [];
        foreach ($definition->filters as $filter) {
            $value = $saved['filters'][$filter['key']] ?? 'all';
            $candidate['filters'][$filter['key']] = array_key_exists($value, $filter['options']) ? $value : 'all';
        }
        if (! in_array($candidate['sort'] ?? '', array_column(array_filter($columns, fn ($c) => $c['sortable']), 'key'), true)) {
            $candidate['sort'] = $definition->defaultSort;
        }
        if (! in_array($candidate['per_page'] ?? null, $settings['page_size_options'], true)) {
            $candidate['per_page'] = $settings['page_size_default'];
        }
        if (! in_array($candidate['direction'] ?? '', ['asc', 'desc'], true)) {
            $candidate['direction'] = 'desc';
        }
        if (! is_string($candidate['search'] ?? null) || mb_strlen(trim($candidate['search'])) > 160
            || (trim($candidate['search']) !== '' && mb_strlen(trim($candidate['search'])) < $settings['search_min_chars'])) {
            $candidate['search'] = '';
        }
        unset($candidate['page']);
        $restored = $this->parse($candidate, $definition, $settings, $actor);
        $compare = fn ($value) => array_intersect_key($value, array_flip(['search', 'sort', 'direction', 'per_page', 'columns', 'filters']));

        return ['state' => $restored, 'changed' => ($saved['version'] ?? 1) !== 1 || $compare($restored) != $compare($saved)];
    }
}
