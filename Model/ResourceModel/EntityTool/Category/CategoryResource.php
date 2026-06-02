<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool\Category;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Magento\Framework\DB\Select;

class CategoryResource extends AbstractResource
{
    protected function createSelect(Schema $schema): Select
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName($schema->getTable());

        $select = $connection->select()->from([$schema->getTableAlias() => $table], []);

        if ($schema->hasField('name')) {
            $nameAttrId = $this->getAttributeId('name');
            if ($nameAttrId) {
                $varcharTable = $this->resourceConnection->getTableName('catalog_category_entity_varchar');
                $select->joinLeft(
                    ['name_attr' => $varcharTable],
                    "main_table.entity_id = name_attr.entity_id AND name_attr.attribute_id = {$nameAttrId} AND name_attr.store_id = 0",
                    []
                );
            }
        }

        if ($schema->hasField('is_active')) {
            $isActiveAttrId = $this->getAttributeId('is_active');
            if ($isActiveAttrId) {
                $intTable = $this->resourceConnection->getTableName('catalog_category_entity_int');
                $select->joinLeft(
                    ['is_active_attr' => $intTable],
                    "main_table.entity_id = is_active_attr.entity_id AND is_active_attr.attribute_id = {$isActiveAttrId} AND is_active_attr.store_id = 0",
                    []
                );
            }
        }

        if ($schema->hasField('include_in_menu')) {
            $includeInMenuAttrId = $this->getAttributeId('include_in_menu');
            if ($includeInMenuAttrId) {
                $intTable = $this->resourceConnection->getTableName('catalog_category_entity_int');
                $select->joinLeft(
                    ['include_in_menu_attr' => $intTable],
                    "main_table.entity_id = include_in_menu_attr.entity_id AND include_in_menu_attr.attribute_id = {$includeInMenuAttrId} AND include_in_menu_attr.store_id = 0",
                    []
                );
            }
        }

        return $select;
    }

    protected function getAttributeId(string $code): ?int
    {
        $connection = $this->resourceConnection->getConnection();
        $id = $connection->fetchOne(
            $connection->select()
                ->from($this->resourceConnection->getTableName('eav_attribute'), ['attribute_id'])
                ->where('entity_type_id = ?', 3)
                ->where('attribute_code = ?', $code)
        );
        return $id ? (int)$id : null;
    }

    protected function getSelectColumnsCallback(Schema $schema): array
    {
        $columns = [];
        foreach ($schema->getFields() as $field) {
            $name = $field->getName();

            if ($name === 'name') {
                $columns['name'] = 'name_attr.value';
            } elseif ($name === 'is_active') {
                $columns['is_active'] = 'is_active_attr.value';
            } elseif ($name === 'include_in_menu') {
                $columns['include_in_menu'] = 'include_in_menu_attr.value';
            } else {
                $col = $field->getSelectColumn($schema->getTableAlias());
                if ($col !== null) {
                    if ($field->getColumn() === true) {
                        $columns[] = $col;
                    } else {
                        $columns[$name] = $col;
                    }
                }
            }
        }
        return $columns;
    }

    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
    }
}
