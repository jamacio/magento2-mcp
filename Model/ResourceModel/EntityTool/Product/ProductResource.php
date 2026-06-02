<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool\Product;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Magento\Framework\DB\Select;

class ProductResource extends AbstractResource
{
    protected function createSelect(Schema $schema): Select
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName($schema->getTable());

        $select = $connection->select()->from([$schema->getTableAlias() => $table], []);

        if ($schema->hasField('category_id')) {
            $categoryProductTable = $this->resourceConnection->getTableName('catalog_category_product');
            $select->joinLeft(
                ['cat_prod' => $categoryProductTable],
                'main_table.entity_id = cat_prod.product_id',
                []
            );
        }

        $eavAttributes = ['name', 'price', 'cost', 'special_price', 'special_from_date', 'special_to_date', 'status', 'visibility'];
        $attrIds = $this->getAttributeIds($eavAttributes);

        if ($attrIds['name'] ?? null) {
            $varcharTable = $this->resourceConnection->getTableName('catalog_product_entity_varchar');
            $select->joinLeft(
                ['name_attr' => $varcharTable],
                "main_table.entity_id = name_attr.entity_id AND name_attr.attribute_id = {$attrIds['name']} AND name_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['price'] ?? null) {
            $decimalTable = $this->resourceConnection->getTableName('catalog_product_entity_decimal');
            $select->joinLeft(
                ['price_attr' => $decimalTable],
                "main_table.entity_id = price_attr.entity_id AND price_attr.attribute_id = {$attrIds['price']} AND price_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['cost'] ?? null) {
            $decimalTable = $this->resourceConnection->getTableName('catalog_product_entity_decimal');
            $select->joinLeft(
                ['cost_attr' => $decimalTable],
                "main_table.entity_id = cost_attr.entity_id AND cost_attr.attribute_id = {$attrIds['cost']} AND cost_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['special_price'] ?? null) {
            $decimalTable = $this->resourceConnection->getTableName('catalog_product_entity_decimal');
            $select->joinLeft(
                ['special_price_attr' => $decimalTable],
                "main_table.entity_id = special_price_attr.entity_id AND special_price_attr.attribute_id = {$attrIds['special_price']} AND special_price_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['special_from_date'] ?? null) {
            $datetimeTable = $this->resourceConnection->getTableName('catalog_product_entity_datetime');
            $select->joinLeft(
                ['special_from_attr' => $datetimeTable],
                "main_table.entity_id = special_from_attr.entity_id AND special_from_attr.attribute_id = {$attrIds['special_from_date']} AND special_from_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['special_to_date'] ?? null) {
            $datetimeTable = $this->resourceConnection->getTableName('catalog_product_entity_datetime');
            $select->joinLeft(
                ['special_to_attr' => $datetimeTable],
                "main_table.entity_id = special_to_attr.entity_id AND special_to_attr.attribute_id = {$attrIds['special_to_date']} AND special_to_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['status'] ?? null) {
            $intTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
            $select->joinLeft(
                ['status_attr' => $intTable],
                "main_table.entity_id = status_attr.entity_id AND status_attr.attribute_id = {$attrIds['status']} AND status_attr.store_id = 0",
                []
            );
        }

        if ($attrIds['visibility'] ?? null) {
            $intTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
            $select->joinLeft(
                ['visibility_attr' => $intTable],
                "main_table.entity_id = visibility_attr.entity_id AND visibility_attr.attribute_id = {$attrIds['visibility']} AND visibility_attr.store_id = 0",
                []
            );
        }

        return $select;
    }

    protected function getAttributeIds(array $codes): array
    {
        $connection = $this->resourceConnection->getConnection();
        $result = [];

        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resourceConnection->getTableName('eav_attribute'), ['attribute_id', 'attribute_code'])
                ->where('entity_type_id = ?', 4)
                ->where('attribute_code IN (?)', $codes)
        );

        foreach ($rows as $row) {
            $result[$row['attribute_code']] = (int)$row['attribute_id'];
        }

        foreach ($codes as $code) {
            if (!isset($result[$code])) {
                $result[$code] = null;
            }
        }

        return $result;
    }

    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
    }
}
