<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

use Jamacio\Mcp\Api\ToolInterface;
use Jamacio\Mcp\Api\ToolResultInterface;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ToolResultFactory;

abstract class AbstractTool implements ToolInterface
{
    private ?Schema $schema = null;

    public function __construct(
        private readonly ToolResultFactory $resultFactory,
        private readonly StringHelper $stringHelper,
        private readonly DateTimeHelper $dateTimeHelper
    ) {
    }

    abstract protected function buildSchema(): Schema;
    abstract protected function getResource(): AbstractResource;

    protected function getSchema(): Schema
    {
        if ($this->schema === null) {
            $this->schema = $this->buildSchema();
        }
        return $this->schema;
    }

    public function getName(): string
    {
        return 'get_' . $this->stringHelper->pluralize($this->getSchema()->getEntity());
    }

    protected function getDescriptionLines(): array
    {
        return [];
    }

    protected function getExamplePrompts(): array
    {
        $entity = $this->getSchema()->getEntity();
        $entities = $this->stringHelper->pluralize($entity);
        return [
            "Show me recent {$entities}",
            "List all {$entities}",
        ];
    }

    public function getDescription(): string
    {
        $schema = $this->getSchema();
        $entity = $schema->getEntity();
        $entities = $this->stringHelper->pluralize($entity);
        $limit = $schema->getDefaultLimit();
        $maxLimit = $schema->getMaxLimit();

        $lines = [
            "Get list of {$entities} from Magento store with optional filters.",
            "",
            "Use this tool when you need to:",
            "- Retrieve {$entity} details",
            "- Search for specific {$entities}",
            "- Analyze {$entity} data",
        ];

        foreach ($this->getDescriptionLines() as $line) {
            $lines[] = "- {$line}";
        }

        $lines[] = "";
        $lines[] = "All filter parameters are optional. Returns {$entity} list with pagination.";
        $lines[] = "Default limit is {$limit} {$entities}, maximum is {$maxLimit}.";
        $lines[] = "";
        $lines[] = "Example prompts:";

        foreach ($this->getExamplePrompts() as $prompt) {
            $lines[] = "- \"{$prompt}\"";
        }

        return implode("\n", $lines);
    }

    protected function getExtraSchemaProperties(): array
    {
        return [];
    }

    protected function getOutputFields(): array
    {
        return array_map(
            fn(Field $field) => $field->getName(),
            $this->getSchema()->getFields()
        );
    }

    public function getInputSchema(): array
    {
        $schema = $this->getSchema();
        $properties = [];
        $filterProperties = [];

        $aggFields = $schema->getAggregateFields();
        $groupByOptions = $schema->getGroupByOptions();

        $aggregationItem = [
            'type' => 'object',
            'properties' => [
                'function' => [
                    'type' => 'string',
                    'enum' => ['count'],
                    'description' => 'Aggregation function'
                ],
            ],
            'required' => ['function'],
        ];

        if (!empty($aggFields)) {
            $aggFieldNames = array_values(array_map(fn($f) => $f->getName(), $aggFields));
            $aggregationItem['properties']['field'] = [
                'type' => 'string',
                'enum' => $aggFieldNames,
                'description' => 'Field to aggregate (required for sum/avg/min/max)'
            ];
            $aggregationItem['properties']['function']['enum'] = AbstractResource::AGGREGATE_FUNCTIONS;
        }

        if (!empty($groupByOptions)) {
            $properties['group_by'] = [
                'type' => 'array',
                'items' => [
                    'type' => 'string',
                    'enum' => $groupByOptions,
                ],
                'description' => 'Group results by one or more fields or time periods'
            ];
        }

        $properties['aggregations'] = [
            'type' => 'array',
            'items' => $aggregationItem,
            'description' => 'List of aggregations (if provided, returns aggregated data instead of list)',
        ];

        foreach ($schema->getFilterableFields() as $field) {
            $type = $field->getType();
            $description = $field->getDescription() ?? ucfirst(str_replace('_', ' ', $field->getName()));

            $filterProperties[$field->getName()] = $this->getOperatorsForType($type, $description);
        }

        foreach ($this->getExtraSchemaProperties() as $name => $prop) {
            $filterProperties[$name] = $prop;
        }

        $properties['filters'] = [
            'type' => 'object',
            'description' => 'Filter conditions for the query',
            'properties' => $filterProperties,
        ];

        $properties['limit'] = [
            'type' => 'integer',
            'description' => "Maximum items to return"
                . " (default: {$schema->getDefaultLimit()}, max: {$schema->getMaxLimit()})",
            'default' => $schema->getDefaultLimit(),
            'maximum' => $schema->getMaxLimit()
        ];

        $properties['offset'] = [
            'type' => 'integer',
            'description' => 'Number of items to skip for pagination',
            'default' => 0
        ];

        $sortFields = $schema->getSortableFieldNames();
        if (!empty($sortFields)) {
            $properties['sort_by'] = [
                'type' => 'string',
                'enum' => $sortFields,
                'description' => 'Field to sort by',
                'default' => $sortFields[0] ?? 'created_at'
            ];

            $properties['sort_dir'] = [
                'type' => 'string',
                'enum' => ['asc', 'desc'],
                'description' => 'Sort direction',
                'default' => 'desc'
            ];
        }

        return [
            'type' => 'object',
            'properties' => $properties,
        ];
    }

    public function execute(array $arguments): ToolResultInterface
    {
        $schema = $this->getSchema();
        $resource = $this->getResource();

        $filters = (array)($arguments['filters'] ?? []);

        $limit = (int)($arguments['limit'] ?? 0);
        $offset = max(0, (int)($arguments['offset'] ?? 0));
        $sortBy = (string)($arguments['sort_by'] ?? '');
        $sortDir = (string)($arguments['sort_dir'] ?? 'DESC');

        $aggregations = (array)($arguments['aggregations'] ?? []);
        $groupBy = (array)($arguments['group_by'] ?? []);

        $result = $resource->getList(
            $schema,
            $filters,
            $limit,
            $offset,
            $sortBy,
            $sortDir,
            $aggregations,
            $groupBy
        );

        if (!empty($aggregations)) {
            $formatted = $this->formatAggregateOutput(
                $result->getRows(),
                $aggregations,
                $groupBy,
                $result->getAppliedFilters()
            );
        } else {
            $rows = $this->transformRows($result->getRows());
            $formatted = $this->formatOutput($rows, $result->getAppliedFilters(), $offset);
        }

        return $this->resultFactory->createText($formatted);
    }

    protected function formatAggregateOutput(
        array $rows,
        array $aggregations,
        array $groupBy,
        array $appliedFilters
    ): string {
        $entity = $this->getSchema()->getEntity();
        $columnNames = $this->getAggregateColumnNames($aggregations);
        $lines = [];

        $labels = [];
        foreach ($aggregations as $agg) {
            $function = strtoupper($agg['function']);
            if ($function === 'COUNT') {
                $labels[] = 'count';
            } else {
                $field = $agg['field'] ?? '';
                $labels[] = strtolower($function) . ' of ' . str_replace('_', ' ', $field);
            }
        }

        $description = ucfirst($entity) . ' — ' . implode(', ', $labels);
        if (!empty($groupBy)) {
            $groupByLabel = implode(', ', array_map(fn($g) => str_replace('_', ' ', $g), $groupBy));
            $lines[] = "$description by $groupByLabel:";
        } else {
            $lines[] = "$description:";
        }

        $lines[] = '';
        $lines = array_merge($lines, $this->formatAggregateRows($rows, $columnNames, $groupBy));

        if (!empty($appliedFilters)) {
            $lines[] = '';
            $lines[] = 'Filters: ' . implode(', ', $appliedFilters);
        }

        return implode("\n", $lines);
    }

    private function formatAggregateRows(array $rows, array $columnNames, array $groupBy): array
    {
        if (empty($rows)) {
            return ['No data found.'];
        }

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = '  ' . $this->formatAggregateRow($row, $columnNames, $groupBy);
        }

        return $lines;
    }

    private function formatAggregateRow(array $row, array $columnNames, array $groupBy): string
    {
        $valueParts = [];
        foreach (array_unique($columnNames) as $colName) {
            $value = $this->formatAggregateValue($row[$colName] ?? 0, $colName);
            $valueParts[$colName] = "$colName: $value";
        }

        $result = implode(', ', $valueParts);
        $groupParts = [];
        foreach ($groupBy as $group) {
            $groupParts[] = $row[$group] ?? 'Unknown';
        }

        if ($groupParts) {
            $result = implode(' | ', $groupParts) . ': ' . $result;
        }

        return $result;
    }

    private function getAggregateColumnNames(array $aggregations): array
    {
        $names = [];
        foreach ($aggregations as $agg) {
            $function = strtolower($agg['function']);
            $field = $agg['field'] ?? '';
            $names[] = $function === 'count' ? 'count' : $function . '_' . $field;
        }

        return $names;
    }

    protected function formatAggregateValue(mixed $value, string $columnName): string
    {
        if (str_starts_with($columnName, 'count')) {
            return number_format((int)$value);
        }

        $field = preg_replace('/^(sum|avg|min|max)_/', '', $columnName);
        $fieldDef = $this->getSchema()->getField($field);

        if ($fieldDef && $fieldDef->getType() === 'currency') {
            return number_format((float)$value, 2);
        }

        $floatValue = (float)$value;
        if (floor($floatValue) == $floatValue) {
            return number_format((int)$floatValue);
        }

        return number_format($floatValue, 1);
    }

    protected function transformRows(array $rows): array
    {
        return $rows;
    }

    protected function formatOutput(array $rows, array $appliedFilters, int $offset): string
    {
        $schema = $this->getSchema();
        $entity = $schema->getEntity();
        $entities = $this->stringHelper->pluralize($entity);
        $count = count($rows);

        if ($count === 0) {
            $result = "No {$entities} found.";
            if (!empty($appliedFilters)) {
                $result .= "\nFilters: " . implode(', ', $appliedFilters);
            }
            return $result;
        }

        $lines = [];

        $entityLabel = $count === 1 ? $entity : $entities;
        $header = "Found {$count} {$entityLabel}";
        if ($offset > 0) {
            $header .= " (offset: {$offset})";
        }
        $lines[] = $header . ':';
        $lines[] = '';

        $outputFields = $this->getOutputFields();
        foreach ($rows as $index => $row) {
            $lines[] = ucfirst($entity) . ' ' . ($index + 1 + $offset) . ':';

            foreach ($outputFields as $fieldName) {
                if (!array_key_exists($fieldName, $row)) {
                    continue;
                }

                $field = $schema->getField($fieldName);
                $formattedValue = $this->formatValue($row[$fieldName], $field);
                $lines[] = "  {$fieldName}: {$formattedValue}";
            }
            $lines[] = '';
        }

        if (!empty($appliedFilters)) {
            $lines[] = 'Filters: ' . implode(', ', $appliedFilters);
        }

        return implode("\n", $lines);
    }

    protected function formatValue(mixed $value, ?Field $field): string
    {
        if ($value === null) {
            return '';
        }

        if ($field !== null && in_array($field->getType(), ['date', 'datetime'])) {
            return $this->dateTimeHelper->convertUtcToLocal((string)$value);
        }

        if ($field === null || !is_numeric($value)) {
            return (string)$value;
        }

        return match ($field->getType()) {
            'currency' => number_format((float)$value, 2),
            'numeric', 'float' => (string)(float)$value,
            'integer', 'int' => (string)(int)$value,
            default => (string)$value,
        };
    }

    protected function getOperatorsForType(string $type, string $description): array
    {
        return match ($type) {
            'numeric', 'currency', 'float' => Operators::numericField($description),
            'integer', 'int' => Operators::integerField($description),
            'date', 'datetime' => Operators::dateField($description),
            default => Operators::stringField($description),
        };
    }
}
