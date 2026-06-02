<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

class SchemaFactory
{
    public function create(
        string $entity,
        string $table,
        array $fields,
        string $tableAlias = 'main_table',
        int $defaultLimit = 50,
        int $maxLimit = 200
    ): Schema {
        return new Schema(
            entity: $entity,
            table: $table,
            fields: $fields,
            tableAlias: $tableAlias,
            defaultLimit: $defaultLimit,
            maxLimit: $maxLimit,
        );
    }
}
