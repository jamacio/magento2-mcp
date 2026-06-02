<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\CreditmemoResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetCreditmemos extends AbstractTool
{
    public function __construct(
        private readonly CreditmemoResource $creditmemoResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->creditmemoResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'creditmemo',
            table: 'sales_creditmemo',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false),
                new Field(name: 'increment_id', type: 'string'),
                new Field(name: 'order_id', type: 'integer', description: 'Order entity ID'),
                new Field(name: 'state', type: 'integer', allowGroupBy: true, description: 'Credit memo state (1=Open, 2=Refunded, 3=Canceled)'),
                new Field(name: 'grand_total', type: 'currency', allowAggregate: true),
                new Field(name: 'base_grand_total', type: 'currency'),
                new Field(name: 'base_currency_code', type: 'string'),
                new Field(name: 'order_currency_code', type: 'string'),
                new Field(name: 'customer_email', type: 'string', column: 'order.customer_email'),
                new Field(name: 'customer_firstname', type: 'string', column: 'order.customer_firstname', sortable: false),
                new Field(name: 'customer_lastname', type: 'string', column: 'order.customer_lastname', sortable: false),
                new Field(name: 'created_at', type: 'date', allowGroupBy: true, groupByOptions: ['month', 'day']),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function transformRows(array $rows): array
    {
        $stateLabels = [1 => 'Open', 2 => 'Refunded', 3 => 'Canceled'];
        foreach ($rows as &$row) {
            if (isset($row['state'])) {
                $row['state'] = $stateLabels[(int)$row['state']] ?? $row['state'];
            }
        }
        return $rows;
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me recent credit memos',
            'List refunded orders',
        ];
    }
}
