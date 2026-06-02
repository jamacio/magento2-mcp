<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\ResourceModel\EntityTool;

use Jamacio\Mcp\Model\EntityTool\ConditionApplier;
use Jamacio\Mcp\Model\EntityTool\ListResult;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

abstract class AbstractResource
{
    public const AGGREGATE_FUNCTIONS = ['sum', 'count', 'avg', 'min', 'max'];

    public function __construct(
        protected readonly ResourceConnection $resourceConnection,
        protected readonly ConditionApplier $conditionApplier,
        protected readonly DateTimeHelper $dateTimeHelper
    ) {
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
    ): ListResult {
        $isAggregate = !empty($aggregations);

        $select = $this->createSelect($schema);

        $select->columns($this->getColumns($schema, $aggregations, $groupBy));

        if ($isAggregate && !empty($groupBy)) {
            foreach ($groupBy as $group) {
                $select->group($this->getGroupByExpression($schema, $group));
            }
        }

        $hasAggregateField = !empty(array_filter($aggregations, fn($a) => !empty($a['field'])));
        $this->applyRequiredJoins($select, $schema, !$hasAggregateField);

        $appliedFilters = $this->applyFilters($select, $schema, $filters);

        if ($isAggregate) {
            $sortBy = $this->resolveAggregateSortBy($sortBy, $aggregations, $groupBy);
        }

        $this->applySorting($select, $schema, $sortBy, $sortDir, $isAggregate);

        $select->limit($schema->normalizeLimit($limit), max(0, $offset));

        $rows = $this->fetchAll($select, $schema, $filters);

        return new ListResult(
            rows: $rows,
            appliedFilters: $appliedFilters
        );
    }

    protected function getColumns(Schema $schema, array $aggregations, array $groupBy): array
    {
        if (empty($aggregations)) {
            return $schema->getSelectColumns();
        }

        $tableAlias = $schema->getTableAlias();
        $columns = [];

        foreach ($aggregations as $aggregation) {
            if (empty($aggregation['function'])) {
                continue;
            }

            $function = strtolower($aggregation['function']);
            if (!in_array($function, self::AGGREGATE_FUNCTIONS)) {
                continue;
            }

            if ($function === 'count') {
                $columns['count'] = new \Zend_Db_Expr('COUNT(*)');
                continue;
            }

            if (!isset($aggregation['field'])) {
                continue;
            }

            $field = $aggregation['field'];
            $sqlFunction = strtoupper($function);
            $column = $schema->getField($field)->getSelectColumn($tableAlias);
            $alias = $function . '_' . $field;
            $columns[$alias] = new \Zend_Db_Expr("$sqlFunction($column)");
        }

        foreach ($groupBy as $group) {
            $columns[$group] = $this->getGroupByExpression($schema, $group);
        }

        return $columns;
    }

    protected function getGroupByExpression(Schema $schema, string $groupBy)
    {
        $groupByType = $schema->getGroupByType($groupBy);
        $column = $schema->getGroupByField($groupBy);

        if ($groupByType === 'month' && $column) {
            $convertedDate = $this->getSqlConvertTzExpr($column);
            return new \Zend_Db_Expr("DATE_FORMAT({$convertedDate}, '%Y-%m')");
        }
        if ($groupByType === 'day' && $column) {
            $convertedDate = $this->getSqlConvertTzExpr($column);
            return new \Zend_Db_Expr("DATE({$convertedDate})");
        }

        if ($column) {
            return $column;
        }

        return $schema->getTableAlias() . '.' . $groupBy;
    }

    protected function getSqlConvertTzExpr(string $dateColumn): string
    {
        $offset = $this->dateTimeHelper->getUtcOffset();
        return "CONVERT_TZ({$dateColumn}, '+00:00', '{$offset}')";
    }

    protected function createSelect(Schema $schema): Select
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName($schema->getTable());

        $select = $connection->select()->from([$schema->getTableAlias() => $table], []);

        return $select;
    }

    protected function fetchAll(Select $select, Schema $schema, array $arguments): array
    {
        return $this->resourceConnection->getConnection()->fetchAll($select);
    }

    protected function applyFilters(Select $select, Schema $schema, array $arguments): array
    {
        $appliedFilters = [];

        foreach ($schema->getFilterableFields() as $field) {
            if ($field->getColumn() === false) {
                continue;
            }

            $name = $field->getName();

            if (!isset($arguments[$name]) || $arguments[$name] === '') {
                continue;
            }

            $column = $field->getFilterColumn($schema->getTableAlias());
            $type = $field->getType();
            $value = $arguments[$name];

            if ($type === 'date') {
                $this->conditionApplier->applyDate($select, $column, $value);
            } elseif ($type === 'string') {
                $this->conditionApplier->applyString($select, $column, $value);
            } else {
                $this->conditionApplier->apply($select, $column, $value);
            }

            $appliedFilters[] = $name . ': ' . (is_array($value) ? json_encode($value) : $value);
        }

        return $appliedFilters;
    }

    protected function applyRequiredJoins(Select $select, Schema $schema, bool $addJoinedFieldsToSelect = true): void
    {
    }

    protected function applySorting(
        Select $select,
        Schema $schema,
        string $sortBy,
        string $sortDir,
        bool $isAggregate = false
    ): void {
        $sortFields = $schema->getSortableFieldNames();
        if (!$isAggregate && !in_array($sortBy, $sortFields)) {
            return;
        }

        $sortDir = strtoupper($sortDir);
        if (!in_array($sortDir, ['ASC', 'DESC'])) {
            $sortDir = 'DESC';
        }

        if (!$isAggregate) {
            $sortBy = "{$schema->getTableAlias()}.{$sortBy}";
        } elseif (!$sortBy) {
            $sortBy = '1';
        }

        $select->order("{$sortBy} {$sortDir}");
    }

    private function resolveAggregateSortBy(string $sortBy, array $aggregations, array $groupBy): string
    {
        if (in_array($sortBy, $groupBy)) {
            return $sortBy;
        }

        $result = '';
        foreach ($aggregations as $agg) {
            if (!isset($agg['field'], $agg['function'])) {
                continue;
            }

            $function = strtolower($agg['function']);
            if ($function === 'count') {
                continue;
            }

            if ($agg['field'] !== $sortBy) {
                continue;
            }

            $result = $function . '_' . $sortBy;
            break;
        }

        return $result;
    }
}
