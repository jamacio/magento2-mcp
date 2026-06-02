<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class TaxRuleResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $ruleTable = $this->resourceConnection->getTableName('tax_calculation_rule');
        $rateTable = $this->resourceConnection->getTableName('tax_calculation_rate');
        $classTable = $this->resourceConnection->getTableName('tax_class');

        $select->joinLeft(
            ['calc' => $ruleTable],
            'main_table.tax_calculation_rule_id = calc.tax_calculation_rule_id',
            []
        );

        $select->joinLeft(
            ['rate' => $rateTable],
            'main_table.tax_calculation_rate_id = rate.tax_calculation_rate_id',
            []
        );

        $select->joinLeft(
            ['customer_class' => $classTable],
            'rate.customer_tax_class_id = customer_class.class_id',
            []
        );

        $select->joinLeft(
            ['product_class' => $classTable],
            'rate.product_tax_class_id = product_class.class_id',
            []
        );
    }
}
