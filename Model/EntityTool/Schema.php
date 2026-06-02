<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

class Schema
{
    /** @var array<string, Field> */
    private array $visibleFields;

    public function __construct(
        private string $entity,
        private string $table,
        array $fields,
        private string $tableAlias = 'main_table',
        private int $defaultLimit = 50,
        private int $maxLimit = 200,
    ) {
        $this->visibleFields = [];
        foreach ($fields as $field) {
            $this->visibleFields[$field->getName()] = $field;
        }
    }

    public function getEntity(): string
    {
        return $this->entity;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getTableAlias(): string
    {
        return $this->tableAlias;
    }

    /** @return Field[] */
    public function getFields(): array
    {
        return $this->visibleFields;
    }

    public function getField(string $name): ?Field
    {
        return $this->visibleFields[$name] ?? null;
    }

    public function hasField(string $name): bool
    {
        return isset($this->visibleFields[$name]);
    }

    public function getDefaultLimit(): int
    {
        return $this->defaultLimit;
    }

    public function getMaxLimit(): int
    {
        return $this->maxLimit;
    }

    public function getSelectColumns(): array
    {
        $columns = [];

        foreach ($this->visibleFields as $field) {
            $column = $field->getSelectColumn($this->tableAlias);
            if ($column === null) {
                continue;
            }

            if ($field->getColumn() === true) {
                $columns[] = $column;
            } else {
                $columns[$field->getName()] = $column;
            }
        }

        return $columns;
    }

    /** @return Field[] */
    public function getFilterableFields(): array
    {
        return array_filter($this->visibleFields, fn(Field $f) => $f->isFilterable());
    }

    public function getSortableFieldNames(): array
    {
        $names = [];
        foreach ($this->visibleFields as $field) {
            if ($field->isSortable()) {
                $names[] = $field->getName();
            }
        }
        return $names;
    }

    public function normalizeLimit(int $limit): int
    {
        if ($limit < 1) {
            return $this->defaultLimit;
        }
        if ($limit > $this->maxLimit) {
            return $this->maxLimit;
        }
        return $limit;
    }

    /** @return Field[] */
    public function getAggregateFields(): array
    {
        return array_filter($this->visibleFields, fn(Field $f) => $f->allowsAggregate());
    }

    public function getGroupByOptions(): array
    {
        $options = [];

        foreach ($this->visibleFields as $field) {
            if (!$field->allowsGroupBy()) {
                continue;
            }

            if ($field->hasGroupByOptions()) {
                foreach ($field->getGroupByOptions() as $type) {
                    $options[] = $type;
                }
            } else {
                $options[] = $field->getName();
            }
        }

        return $options;
    }

    public function hasGroupByOption(string $groupBy): bool
    {
        return in_array($groupBy, $this->getGroupByOptions());
    }

    public function getGroupByField(string $groupBy): ?string
    {
        foreach ($this->visibleFields as $field) {
            if (!$field->allowsGroupBy()) {
                continue;
            }

            $name = $field->getName();

            if ($field->hasGroupByOptions() && in_array($groupBy, $field->getGroupByOptions())) {
                return "{$this->tableAlias}.{$name}";
            }

            if ($name === $groupBy) {
                $column = $field->getColumn();
                return is_string($column) ? $column : "{$this->tableAlias}.{$name}";
            }
        }

        return null;
    }

    public function getGroupByType(string $groupBy): ?string
    {
        foreach ($this->visibleFields as $field) {
            if ($field->hasGroupByOptions() && in_array($groupBy, $field->getGroupByOptions())) {
                return $groupBy;
            }
        }

        return null;
    }

    public function getCurrencyFieldNames(): array
    {
        $names = [];
        foreach ($this->visibleFields as $field) {
            if ($field->allowsAggregate() && $field->getType() === 'currency') {
                $names[] = $field->getName();
            }
        }
        return $names;
    }

    /** @return Field[] */
    public function getSortableAggregateFields(): array
    {
        return array_filter(
            $this->visibleFields,
            fn(Field $f) => $f->allowsAggregate() && $f->isSortable()
        );
    }

    public function getSortableGroupByOptions(): array
    {
        $options = [];

        foreach ($this->visibleFields as $field) {
            if (!$field->isSortable() || !$field->allowsGroupBy()) {
                continue;
            }

            if ($field->hasGroupByOptions()) {
                foreach ($field->getGroupByOptions() as $type) {
                    $options[] = $type;
                }
            } else {
                $options[] = $field->getName();
            }
        }

        return $options;
    }
}
