<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\Product\ProductResourceProxy;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetProducts extends AbstractTool
{
    public function __construct(
        private readonly ProductResourceProxy $productResourceProxy,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->productResourceProxy;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'product',
            table: 'catalog_product_entity',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false),
                new Field(name: 'sku', type: 'string'),
                new Field(name: 'name', type: 'string', column: 'name_attr.value', description: 'Product name'),
                new Field(name: 'type_id', type: 'string', allowGroupBy: true, description: 'Product type (simple, configurable, bundle, grouped, virtual, downloadable)'),
                new Field(name: 'price', type: 'currency', column: 'price_attr.value', allowAggregate: true, description: 'Product price'),
                new Field(name: 'cost', type: 'currency', column: 'cost_attr.value', description: 'Product cost'),
                new Field(name: 'special_price', type: 'currency', column: 'special_price_attr.value'),
                new Field(name: 'special_from_date', type: 'date', column: 'special_from_attr.value', sortable: false),
                new Field(name: 'special_to_date', type: 'date', column: 'special_to_attr.value', sortable: false),
                new Field(name: 'status', type: 'integer', column: 'status_attr.value', allowGroupBy: true, description: 'Product status (1=Enabled, 2=Disabled)'),
                new Field(name: 'visibility', type: 'integer', column: 'visibility_attr.value', allowGroupBy: true, description: 'Product visibility (1=Not Visible, 2=Catalog, 3=Search, 4=Catalog, Search)'),
                new Field(name: 'category_id', type: 'integer', column: 'cat_prod.category_id', allowGroupBy: true, description: 'Category ID the product is assigned to'),
                new Field(name: 'created_at', type: 'date'),
                new Field(name: 'updated_at', type: 'date'),
            ],
            defaultLimit: 20,
            maxLimit: 100
        );
    }

    protected function getDescriptionLines(): array
    {
        return [
            'Look up product details',
            'Search products by SKU or name',
            'Filter products by status or type',
        ];
    }

    protected function getExtraSchemaProperties(): array
    {
        return [
            'store_id' => [
                'type' => 'integer',
                'description' => 'Store ID for store-scoped attribute values (name, price, status, visibility)',
            ],
        ];
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me all products',
            'Find product by SKU ABC123',
            'List enabled products',
            'Get products in category 5',
        ];
    }
}
