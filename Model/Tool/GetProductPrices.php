<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\ProductPriceResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetProductPrices extends AbstractTool
{
    public function __construct(
        private readonly ProductPriceResource $productPriceResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->productPriceResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'product_price',
            table: 'catalog_product_index_price',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false, description: 'Product entity ID'),
                new Field(name: 'sku', type: 'string', column: 'product.sku', description: 'Product SKU'),
                new Field(name: 'customer_group_id', type: 'integer', allowGroupBy: true, description: 'Customer group ID'),
                new Field(name: 'customer_group_code', type: 'string', column: 'group.customer_group_code', sortable: false, description: 'Customer group name'),
                new Field(name: 'website_id', type: 'integer', allowGroupBy: true),
                new Field(name: 'price', type: 'currency', allowAggregate: true),
                new Field(name: 'final_price', type: 'currency', allowAggregate: true),
                new Field(name: 'min_price', type: 'currency'),
                new Field(name: 'max_price', type: 'currency'),
                new Field(name: 'tier_price', type: 'currency'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me product prices',
            'Get prices for customer group 1',
            'Find products with final price less than 50',
        ];
    }
}
