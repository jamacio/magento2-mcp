<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class StockResource extends AbstractResource
{
    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
        $productTable = $this->resourceConnection->getTableName('catalog_product_entity');

        $select->joinInner(
            ['product' => $productTable],
            'stock.product_id = product.entity_id',
            []
        );

        $select->where('product.type_id = ?', 'simple');
    }

    protected function applyFilters(Select $select, Schema $schema, array $arguments): array
    {
        $appliedFilters = parent::applyFilters($select, $schema, $arguments);

        if (!empty($arguments['product_ids'])) {
            $select->where('stock.product_id IN (?)', $arguments['product_ids']);
            $appliedFilters[] = 'product_ids: [' . implode(', ', $arguments['product_ids']) . ']';
        }

        if (!empty($arguments['stock_status'])) {
            if ($arguments['stock_status'] === 'in_stock') {
                $select->where('stock.is_in_stock = 1');
                $appliedFilters[] = 'stock_status: in_stock';
            } elseif ($arguments['stock_status'] === 'out_of_stock') {
                $select->where('stock.is_in_stock = 0');
                $appliedFilters[] = 'stock_status: out_of_stock';
            }
        }

        if (isset($arguments['qty_from']) && $arguments['qty_from'] !== '') {
            $select->where('stock.qty >= ?', (float)$arguments['qty_from']);
            $appliedFilters[] = 'qty_from: ' . $arguments['qty_from'];
        }

        if (isset($arguments['qty_to']) && $arguments['qty_to'] !== '') {
            $select->where('stock.qty <= ?', (float)$arguments['qty_to']);
            $appliedFilters[] = 'qty_to: ' . $arguments['qty_to'];
        }

        if (!empty($arguments['low_stock'])) {
            $select->where('stock.qty <= stock.min_qty');
            $appliedFilters[] = 'low_stock: true';
        }

        return $appliedFilters;
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        $rows = parent::fetchAll($select, $schema, $arguments);

        $productIds = array_unique(array_column($rows, 'product_id'));
        if (!empty($productIds)) {
            $connection = $this->resourceConnection->getConnection();
            $eavTable = $this->resourceConnection->getTableName('catalog_product_entity_varchar');

            $nameAttrId = $connection->fetchOne(
                $connection->select()
                    ->from(['eav' => $this->resourceConnection->getTableName('eav_attribute')], ['attribute_id'])
                    ->where('entity_type_id = ?', 4)
                    ->where('attribute_code = ?', 'name')
            );

            if ($nameAttrId) {
                $nameRows = $connection->fetchPairs(
                    $connection->select()
                        ->from(['varchar' => $eavTable], ['entity_id', 'value'])
                        ->where('attribute_id = ?', $nameAttrId)
                        ->where('store_id = ?', 0)
                        ->where('entity_id IN (?)', $productIds)
                );

                foreach ($rows as &$row) {
                    $row['product_name'] = $nameRows[$row['product_id']] ?? '';
                }
            }
        }

        return $rows;
    }
}
