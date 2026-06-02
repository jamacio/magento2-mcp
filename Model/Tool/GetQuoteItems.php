<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\QuoteItemResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetQuoteItems extends AbstractTool
{
    public function __construct(
        private readonly QuoteItemResource $quoteItemResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->quoteItemResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'quote_item',
            table: 'quote_item',
            fields: [
                new Field(name: 'item_id', type: 'integer', sortable: false),
                new Field(name: 'quote_id', type: 'integer', description: 'Quote entity ID'),
                new Field(name: 'sku', type: 'string'),
                new Field(name: 'name', type: 'string', description: 'Product name'),
                new Field(name: 'product_type', type: 'string'),
                new Field(name: 'qty', type: 'numeric', allowAggregate: true),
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
}
