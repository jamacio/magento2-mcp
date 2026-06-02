<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class CustomerResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $groupTable = $this->resourceConnection->getTableName('customer_group');
        $select->joinLeft(
            ['group' => $groupTable],
            'main_table.group_id = group.customer_group_id',
            []
        );
    }
}
