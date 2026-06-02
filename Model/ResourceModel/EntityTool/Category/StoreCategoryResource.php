<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool\Category;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class StoreCategoryResource extends CategoryResource
{
    private int $storeId;

    public function setStoreId(int $storeId): void
    {
        $this->storeId = $storeId;
    }

    protected function createSelect(Schema $schema): Select
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName($schema->getTable());
        $storeGroupTable = $this->resourceConnection->getTableName('store_group');

        $select = $connection->select()
            ->from([$schema->getTableAlias() => $table], []);

        $select->joinCross(
            ['store_group' => $storeGroupTable],
            ''
        )->where('store_group.group_id = ?', $this->storeId);

        if ($schema->hasField('name')) {
            $nameAttrId = $this->getAttributeId('name');
            if ($nameAttrId) {
                $varcharTable = $this->resourceConnection->getTableName('catalog_category_entity_varchar');
                $select->joinLeft(
                    ['name_store' => $varcharTable],
                    "main_table.entity_id = name_store.entity_id AND name_store.attribute_id = {$nameAttrId} AND name_store.store_id = {$this->storeId}",
                    []
                );
                $select->joinLeft(
                    ['name_default' => $varcharTable],
                    "main_table.entity_id = name_default.entity_id AND name_default.attribute_id = {$nameAttrId} AND name_default.store_id = 0",
                    []
                );
            }
        }

        if ($schema->hasField('is_active')) {
            $isActiveAttrId = $this->getAttributeId('is_active');
            if ($isActiveAttrId) {
                $intTable = $this->resourceConnection->getTableName('catalog_category_entity_int');
                $select->joinLeft(
                    ['is_active_store' => $intTable],
                    "main_table.entity_id = is_active_store.entity_id AND is_active_store.attribute_id = {$isActiveAttrId} AND is_active_store.store_id = {$this->storeId}",
                    []
                );
                $select->joinLeft(
                    ['is_active_default' => $intTable],
                    "main_table.entity_id = is_active_default.entity_id AND is_active_default.attribute_id = {$isActiveAttrId} AND is_active_default.store_id = 0",
                    []
                );
            }
        }

        if ($schema->hasField('include_in_menu')) {
            $includeInMenuAttrId = $this->getAttributeId('include_in_menu');
            if ($includeInMenuAttrId) {
                $intTable = $this->resourceConnection->getTableName('catalog_category_entity_int');
                $select->joinLeft(
                    ['include_menu_store' => $intTable],
                    "main_table.entity_id = include_menu_store.entity_id AND include_menu_store.attribute_id = {$includeInMenuAttrId} AND include_menu_store.store_id = {$this->storeId}",
                    []
                );
                $select->joinLeft(
                    ['include_menu_default' => $intTable],
                    "main_table.entity_id = include_menu_default.entity_id AND include_menu_default.attribute_id = {$includeInMenuAttrId} AND include_menu_default.store_id = 0",
                    []
                );
            }
        }

        $select->where('main_table.path LIKE CONCAT((SELECT path FROM ' . $table . ' WHERE entity_id = (SELECT root_category_id FROM ' . $storeGroupTable . ' WHERE group_id = ' . $this->storeId . ')), \'/%\')');

        return $select;
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        $rows = parent::fetchAll($select, $schema, $arguments);

        foreach ($rows as &$row) {
            if (isset($row['name'])) {
                continue;
            }
            if (isset($row['name_store']) && $row['name_store'] !== null) {
                $row['name'] = $row['name_store'];
            } elseif (isset($row['name_default'])) {
                $row['name'] = $row['name_default'];
            }

            if (isset($row['is_active'])) {
                continue;
            }
            if (isset($row['is_active_store']) && $row['is_active_store'] !== null) {
                $row['is_active'] = $row['is_active_store'];
            } elseif (isset($row['is_active_default'])) {
                $row['is_active'] = $row['is_active_default'];
            }

            if (isset($row['include_in_menu'])) {
                continue;
            }
            if (isset($row['include_menu_store']) && $row['include_menu_store'] !== null) {
                $row['include_in_menu'] = $row['include_menu_store'];
            } elseif (isset($row['include_menu_default'])) {
                $row['include_in_menu'] = $row['include_menu_default'];
            }
        }

        return $rows;
    }
}
