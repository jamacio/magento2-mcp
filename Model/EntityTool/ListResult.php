<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

class ListResult
{
    public function __construct(
        private array $rows,
        private array $appliedFilters = []
    ) {
    }

    public function getRows(): array
    {
        return $this->rows;
    }

    public function getAppliedFilters(): array
    {
        return $this->appliedFilters;
    }

    public function isEmpty(): bool
    {
        return empty($this->rows);
    }

    public function count(): int
    {
        return count($this->rows);
    }
}
