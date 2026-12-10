<?php

namespace App\Core\Tables;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

readonly class TableDefinition
{
    public function __construct(public string $id, public array $columns, public array $filters, public string $defaultSort = 'created_at') {}

    public function columnsFor(User $user): array
    {
        return array_values(array_filter($this->columns, fn ($column) => ! isset($column['permission']) || $user->can($column['permission'])));
    }
}
