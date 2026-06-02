<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\CustomerResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetCustomers extends AbstractTool
{
    public function __construct(
        private readonly CustomerResource $customerResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->customerResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'customer',
            table: 'customer_entity',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false),
                new Field(name: 'email', type: 'string'),
                new Field(name: 'firstname', type: 'string'),
                new Field(name: 'lastname', type: 'string'),
                new Field(name: 'group_id', type: 'integer', allowGroupBy: true, description: 'Customer group ID'),
                new Field(name: 'group_name', type: 'string', column: 'group.customer_group_code', sortable: false),
                new Field(name: 'website_id', type: 'integer', allowGroupBy: true),
                new Field(name: 'store_id', type: 'integer', allowGroupBy: true),
                new Field(name: 'is_active', type: 'integer', allowGroupBy: true, description: 'Customer active status'),
                new Field(name: 'created_at', type: 'date', allowGroupBy: true, groupByOptions: ['month', 'day']),
                new Field(name: 'updated_at', type: 'date'),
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
            'Show me customers',
            'Find customer by email',
            'List active customers',
        ];
    }
}
