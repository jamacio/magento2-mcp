<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class QuoteResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $itemsTable = $this->resourceConnection->getTableName('quote_item');
        $itemsCountSelect = $this->resourceConnection->getConnection()->select()
            ->from(['items_sub' => $itemsTable], [
                'quote_id' => 'items_sub.quote_id',
                'items_count' => new \Zend_Db_Expr('COUNT(*)')
            ])
            ->group('items_sub.quote_id');

        $select->joinLeft(
            ['items_count_sub' => $itemsCountSelect],
            'main_table.entity_id = items_count_sub.quote_id',
            []
        );
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        $rows = parent::fetchAll($select, $schema, $arguments);

        foreach ($rows as &$row) {
            if (!isset($row['items_count']) || $row['items_count'] === null) {
                $row['items_count'] = 0;
            }
            if (isset($row['is_active'])) {
                $row['is_active'] = $row['is_active'] ? 'Active' : 'Inactive';
            }
        }

        return $rows;
    }
}
