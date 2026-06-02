<?php
declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

class Field
{
    public function __construct(
        private string $name,
        private string $type = 'string',
        private bool|string $column = true,
        private bool $filter = true,
        private bool $sortable = true,
        private ?string $description = null,
        private bool $allowAggregate = false,
        private bool $allowGroupBy = false,
        private array $groupByOptions = [],
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getColumn(): bool|string
    {
        return $this->column;
    }

    public function hasColumn(): bool
    {
        return $this->column !== false;
    }

    public function isFilterable(): bool
    {
        return $this->filter;
    }

    public function isSortable(): bool
    {
        return $this->sortable && $this->hasColumn();
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getSelectColumn(string $tableAlias): ?string
    {
        if ($this->column === false) {
            return null;
        }

        if ($this->column === true) {
            return "{$tableAlias}.{$this->name}";
        }

        return $this->column;
    }

    public function getFilterColumn(string $tableAlias): string
    {
        if (is_string($this->column)) {
            return $this->column;
        }

        return "{$tableAlias}.{$this->name}";
    }

    public function allowsAggregate(): bool
    {
        return $this->allowAggregate;
    }

    public function allowsGroupBy(): bool
    {
        return $this->allowGroupBy;
    }

    public function getGroupByOptions(): array
    {
        return $this->groupByOptions;
    }

    public function hasGroupByOptions(): bool
    {
        return !empty($this->groupByOptions);
    }
}
