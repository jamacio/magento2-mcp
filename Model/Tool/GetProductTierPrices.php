<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\ProductTierPriceResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetProductTierPrices extends AbstractTool
{
    public function __construct(
        private readonly ProductTierPriceResource $productTierPriceResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->productTierPriceResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'tier_price',
            table: 'catalog_product_entity_tier_price',
            fields: [
                new Field(name: 'value_id', type: 'integer', sortable: false),
                new Field(name: 'entity_id', type: 'integer', description: 'Product entity ID'),
                new Field(name: 'sku', type: 'string', column: 'product.sku', description: 'Product SKU'),
                new Field(name: 'all_groups', type: 'integer', allowGroupBy: true, description: 'Whether price is for all customer groups (1=Yes, 0=No)'),
                new Field(name: 'customer_group_id', type: 'integer', allowGroupBy: true, description: 'Customer group ID (only if all_groups=0)'),
                new Field(name: 'customer_group_code', type: 'string', column: 'group.customer_group_code', sortable: false),
                new Field(name: 'qty', type: 'numeric', description: 'Quantity threshold for tier price'),
                new Field(name: 'value', type: 'currency', description: 'Tier price value', allowAggregate: true),
                new Field(name: 'percentage_value', type: 'numeric', description: 'Discount percentage (if applicable)'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function transformRows(array $rows): array
    {
        foreach ($rows as &$row) {
            if (isset($row['all_groups'])) {
                $row['all_groups'] = $row['all_groups'] ? 'Yes' : 'No';
            }
        }
        return $rows;
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me tier prices',
            'Get tier prices for product ABC123',
        ];
    }
}
