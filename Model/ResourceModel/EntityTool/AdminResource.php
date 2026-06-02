<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class AdminResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $roleTable = $this->resourceConnection->getTableName('authorization_role');
        $select->joinLeft(
            ['role' => $roleTable],
            'main_table.user_id = role.user_id',
            []
        );
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        $rows = parent::fetchAll($select, $schema, $arguments);

        foreach ($rows as &$row) {
            if (!isset($row['role_name']) || $row['role_name'] === null) {
                $row['role_name'] = 'No Role';
            }
            if (!isset($row['logdate']) || $row['logdate'] === null) {
                $row['logdate'] = 'Never';
            }
        }

        return $rows;
    }
}
