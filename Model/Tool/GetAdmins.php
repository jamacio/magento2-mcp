<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AdminResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetAdmins extends AbstractTool
{
    public function __construct(
        private readonly AdminResource $adminResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->adminResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'admin',
            table: 'admin_user',
            fields: [
                new Field(name: 'user_id', type: 'integer', sortable: false),
                new Field(name: 'username', type: 'string'),
                new Field(name: 'firstname', type: 'string'),
                new Field(name: 'lastname', type: 'string'),
                new Field(name: 'email', type: 'string'),
                new Field(name: 'is_active', type: 'integer', allowGroupBy: true),
                new Field(name: 'role_name', type: 'string', column: 'role.role_name', sortable: false),
                new Field(name: 'logdate', type: 'datetime', column: 'main_table.logdate', sortable: false),
                new Field(name: 'lognum', type: 'integer', sortable: false),
                new Field(name: 'created', type: 'date'),
                new Field(name: 'modified', type: 'date'),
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
            'Show me admin users',
            'List all administrators',
        ];
    }
}
