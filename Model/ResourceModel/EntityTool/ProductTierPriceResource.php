<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class ProductTierPriceResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $productTable = $this->resourceConnection->getTableName('catalog_product_entity');
        $groupTable = $this->resourceConnection->getTableName('customer_group');

        $select->joinInner(
            ['product' => $productTable],
            'main_table.entity_id = product.entity_id',
            []
        );

        $select->joinLeft(
            ['group' => $groupTable],
            'main_table.customer_group_id = group.customer_group_id',
            []
        );
    }
}
