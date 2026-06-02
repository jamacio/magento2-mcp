<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\Category\CategoryResourceProxy;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetCategories extends AbstractTool
{
    public function __construct(
        private readonly CategoryResourceProxy $categoryResourceProxy,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->categoryResourceProxy;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'category',
            table: 'catalog_category_entity',
            fields: [
                new Field(name: 'entity_id', type: 'integer', sortable: false),
                new Field(name: 'name', type: 'string', column: 'name_attr.value', description: 'Category name'),
                new Field(name: 'parent_id', type: 'integer'),
                new Field(name: 'path', type: 'string', sortable: false),
                new Field(name: 'position', type: 'integer', sortable: false),
                new Field(name: 'level', type: 'integer', allowGroupBy: true),
                new Field(name: 'children_count', type: 'integer'),
                new Field(name: 'is_active', type: 'integer', column: 'is_active_attr.value', allowGroupBy: true, description: 'Category active status (1=Active, 0=Inactive)'),
                new Field(name: 'include_in_menu', type: 'integer', column: 'include_in_menu_attr.value', allowGroupBy: true, description: 'Show in menu (1=Yes, 0=No)'),
                new Field(name: 'created_at', type: 'date'),
                new Field(name: 'updated_at', type: 'date'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function getExtraSchemaProperties(): array
    {
        return [
            'store_id' => [
                'type' => 'integer',
                'description' => 'Store ID for store-scoped attribute values',
            ],
        ];
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me all categories',
            'List active categories',
            'Get categories in menu',
        ];
    }
}
