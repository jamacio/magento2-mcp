<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\OrderItemResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetOrderItems extends AbstractTool
{
    public function __construct(
        private readonly OrderItemResource $orderItemResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->orderItemResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'order_item',
            table: 'sales_order_item',
            fields: [
                new Field(name: 'item_id', type: 'integer', sortable: false),
                new Field(name: 'order_id', type: 'integer', description: 'Order entity ID'),
                new Field(name: 'sku', type: 'string', description: 'Product SKU'),
                new Field(name: 'name', type: 'string', description: 'Product name'),
                new Field(name: 'product_type', type: 'string'),
                new Field(name: 'qty_ordered', type: 'numeric', allowAggregate: true),
                new Field(name: 'qty_invoiced', type: 'numeric'),
                new Field(name: 'qty_shipped', type: 'numeric'),
                new Field(name: 'qty_refunded', type: 'numeric'),
                new Field(name: 'qty_canceled', type: 'numeric'),
                new Field(name: 'price', type: 'currency', allowAggregate: true),
                new Field(name: 'base_price', type: 'currency'),
                new Field(name: 'row_total', type: 'currency', allowAggregate: true),
                new Field(name: 'base_row_total', type: 'currency'),
                new Field(name: 'discount_amount', type: 'currency'),
                new Field(name: 'tax_amount', type: 'currency'),
                new Field(name: 'created_at', type: 'date'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me items for order 100000001',
            'List all order items',
            'Find products sold in orders',
        ];
    }
}
