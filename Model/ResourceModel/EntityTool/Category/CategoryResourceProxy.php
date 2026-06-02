<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool\Category;

use Jamacio\Mcp\Model\EntityTool\ConditionApplier;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

class CategoryResourceProxy extends AbstractResource
{
    private ?AbstractResource $currentResource = null;
    private ?CategoryResource $defaultResource = null;
    private ?StoreCategoryResource $storeResource = null;

    public function __construct(
        ResourceConnection $resourceConnection,
        ConditionApplier $conditionApplier,
        DateTimeHelper $dateTimeHelper,
        CategoryResource $defaultResource,
        StoreCategoryResource $storeResource
    ) {
        parent::__construct($resourceConnection, $conditionApplier, $dateTimeHelper);
        $this->defaultResource = $defaultResource;
        $this->storeResource = $storeResource;
    }

    private function getResource(Schema $schema, array $arguments): AbstractResource
    {
        if ($this->currentResource === null) {
            if (isset($arguments['store_id']) && $arguments['store_id'] !== '') {
                $this->storeResource->setStoreId((int)$arguments['store_id']);
                $this->currentResource = $this->storeResource;
            } else {
                $this->currentResource = $this->defaultResource;
            }
        }

        return $this->currentResource;
    }

    public function getList(
        Schema $schema,
        array $filters = [],
        int $limit = 0,
        int $offset = 0,
        string $sortBy = '',
        string $sortDir = 'DESC',
        array $aggregations = [],
        array $groupBy = []
    ): \Jamacio\Mcp\Model\EntityTool\ListResult {
        $resource = $this->getResource($schema, $filters);
        return $resource->getList($schema, $filters, $limit, $offset, $sortBy, $sortDir, $aggregations, $groupBy);
    }
}
