<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool\Product;

use Jamacio\Mcp\Model\EntityTool\Schema;
use Magento\Framework\DB\Select;

class StoreProductResource extends ProductResource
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
        $websiteTable = $this->resourceConnection->getTableName('store_website');
        $storeTable = $this->resourceConnection->getTableName('store');

        $select = $connection->select()->from([$schema->getTableAlias() => $table], []);

        $select->joinInner(
            ['store_website' => $websiteTable],
            'store_website.website_id = (SELECT website_id FROM ' . $storeTable . ' WHERE store_id = ' . $this->storeId . ')',
            []
        );

        $productWebsiteTable = $this->resourceConnection->getTableName('catalog_product_website');
        $select->joinInner(
            ['product_website' => $productWebsiteTable],
            'main_table.entity_id = product_website.product_id AND product_website.website_id = store_website.website_id',
            []
        );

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
                ['name_store' => $varcharTable],
                "main_table.entity_id = name_store.entity_id AND name_store.attribute_id = {$attrIds['name']} AND name_store.store_id = {$this->storeId}",
                []
            );
            $select->joinLeft(
                ['name_default' => $varcharTable],
                "main_table.entity_id = name_default.entity_id AND name_default.attribute_id = {$attrIds['name']} AND name_default.store_id = 0",
                []
            );
        }

        if ($attrIds['price'] ?? null) {
            $decimalTable = $this->resourceConnection->getTableName('catalog_product_entity_decimal');
            $select->joinLeft(
                ['price_store' => $decimalTable],
                "main_table.entity_id = price_store.entity_id AND price_store.attribute_id = {$attrIds['price']} AND price_store.store_id = {$this->storeId}",
                []
            );
            $select->joinLeft(
                ['price_default' => $decimalTable],
                "main_table.entity_id = price_default.entity_id AND price_default.attribute_id = {$attrIds['price']} AND price_default.store_id = 0",
                []
            );
        }

        if ($attrIds['status'] ?? null) {
            $intTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
            $select->joinLeft(
                ['status_store' => $intTable],
                "main_table.entity_id = status_store.entity_id AND status_store.attribute_id = {$attrIds['status']} AND status_store.store_id = {$this->storeId}",
                []
            );
            $select->joinLeft(
                ['status_default' => $intTable],
                "main_table.entity_id = status_default.entity_id AND status_default.attribute_id = {$attrIds['status']} AND status_default.store_id = 0",
                []
            );
        }

        if ($attrIds['visibility'] ?? null) {
            $intTable = $this->resourceConnection->getTableName('catalog_product_entity_int');
            $select->joinLeft(
                ['visibility_store' => $intTable],
                "main_table.entity_id = visibility_store.entity_id AND visibility_store.attribute_id = {$attrIds['visibility']} AND visibility_store.store_id = {$this->storeId}",
                []
            );
            $select->joinLeft(
                ['visibility_default' => $intTable],
                "main_table.entity_id = visibility_default.entity_id AND visibility_default.attribute_id = {$attrIds['visibility']} AND visibility_default.store_id = 0",
                []
            );
        }

        return $select;
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        $rows = parent::fetchAll($select, $schema, $arguments);

        foreach ($rows as &$row) {
            if (isset($row['name_store']) && $row['name_store'] !== null) {
                $row['name'] = $row['name_store'];
            } elseif (isset($row['name_default'])) {
                $row['name'] = $row['name_default'];
            }

            if (isset($row['price_store']) && $row['price_store'] !== null) {
                $row['price'] = $row['price_store'];
            } elseif (isset($row['price_default'])) {
                $row['price'] = $row['price_default'];
            }

            if (isset($row['status_store']) && $row['status_store'] !== null) {
                $row['status'] = $row['status_store'];
            } elseif (isset($row['status_default'])) {
                $row['status'] = $row['status_default'];
            }

            if (isset($row['visibility_store']) && $row['visibility_store'] !== null) {
                $row['visibility'] = $row['visibility_store'];
            } elseif (isset($row['visibility_default'])) {
                $row['visibility'] = $row['visibility_default'];
            }
        }

        return $rows;
    }
}
