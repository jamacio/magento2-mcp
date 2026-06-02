<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class OrderResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $paymentTable = $this->resourceConnection->getTableName('sales_order_payment');
        $select->joinLeft(
            ['payment' => $paymentTable],
            'main_table.entity_id = payment.parent_id',
            []
        );
    }
}
