<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\QuoteResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetQuotes extends AbstractTool
{
    public function __construct(
        private readonly QuoteResource $quoteResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->quoteResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'quote',
            table: 'quote',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false),
                new Field(name: 'customer_id', type: 'integer', description: 'Customer ID (null for guest)'),
                new Field(name: 'customer_email', type: 'string'),
                new Field(name: 'customer_firstname', sortable: false),
                new Field(name: 'customer_lastname', sortable: false),
                new Field(name: 'base_grand_total', type: 'currency', description: 'Quote grand total based on base currency', allowAggregate: true),
                new Field(name: 'base_currency_code', type: 'string'),
                new Field(name: 'store_id', type: 'integer', allowGroupBy: true),
                new Field(name: 'is_active', type: 'string', sortable: false, allowGroupBy: true, description: 'Whether quote is active (1) or converted to order (0)'),
                new Field(name: 'created_at', type: 'date', allowGroupBy: true, groupByOptions: ['month', 'day'], description: 'Quote creation date'),
                new Field(name: 'updated_at', type: 'date'),
                new Field(name: 'converted_at', type: 'date', sortable: false),
                new Field(name: 'items_count', type: 'integer', column: 'items_count_sub.items_count', sortable: false, description: 'Number of items in quote'),
                new Field(name: 'items_qty', type: 'numeric', allowAggregate: true, description: 'Total quantity of all items in quote (can include decimals)'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function transformRows(array $rows): array
    {
        foreach ($rows as &$row) {
            if (isset($row['is_active'])) {
                $row['is_active'] = $row['is_active'] ? 'Active' : 'Inactive';
            }
        }
        return $rows;
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me active shopping carts',
            'Find abandoned carts',
            'List quotes from last month',
        ];
    }
}
