<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class CouponResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $ruleTable = $this->resourceConnection->getTableName('salesrule');
        $select->joinLeft(
            ['rule' => $ruleTable],
            'main_table.rule_id = rule.rule_id',
            []
        );
    }
}
