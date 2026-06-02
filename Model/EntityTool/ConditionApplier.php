<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

class ConditionApplier
{
    public function __construct(
        private readonly DateTimeHelper $dateTimeHelper,
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    public function apply(Select $select, string $field, mixed $condition): void
    {
        $condition = $this->decodeCondition($condition);

        if (!is_array($condition)) {
            $select->where("{$field} = ?", $condition);
            return;
        }

        foreach ($condition as $operator => $value) {
            $this->applyOperator($select, $field, strtolower($operator), $value);
        }
    }

    public function applyString(Select $select, string $field, mixed $condition): void
    {
        $condition = $this->decodeCondition($condition);

        if (is_string($condition) && str_contains($condition, '%')) {
            $condition = ['like' => $condition];
        }

        $this->apply($select, $field, $condition);
    }

    public function applyDate(Select $select, string $field, mixed $condition): void
    {
        $condition = $this->prepareDateCondition($condition);
        $this->apply($select, $field, $condition);
    }

    private function decodeCondition(mixed $condition): mixed
    {
        if (is_string($condition) && (str_starts_with($condition, '{') || str_starts_with($condition, '['))) {
            $decoded = json_decode($condition, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        return $condition;
    }

    private function normalizeDate(string $date, string $defaultTime): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date . ' ' . $defaultTime;
        }
        return $date;
    }

    private function applyOperator(Select $select, string $field, string $operator, mixed $value): void
    {
        $condition = $this->buildOperatorCondition($field, $operator, $value);
        if ($condition) {
            $select->where($condition);
        }
    }

    public function buildCondition(string $field, mixed $condition, string $type = 'string'): ?string
    {
        $condition = $this->decodeCondition($condition);

        if ($type === 'date') {
            $condition = $this->prepareDateCondition($condition);
        } elseif ($type === 'string' && is_string($condition) && str_contains($condition, '%')) {
            $condition = ['like' => $condition];
        }

        $connection = $this->resourceConnection->getConnection();

        if (!is_array($condition)) {
            return $connection->quoteInto("$field = ?", $condition);
        }

        $parts = [];
        foreach ($condition as $operator => $value) {
            $part = $this->buildOperatorCondition($field, strtolower($operator), $value);
            if ($part !== null) {
                $parts[] = $part;
            }
        }

        return $parts ? implode(' AND ', $parts) : null;
    }

    private function prepareDateCondition(mixed $condition): mixed
    {
        $condition = $this->decodeCondition($condition);
        if (is_array($condition)) {
            foreach (['gte', 'eq', 'lt'] as $op) {
                if (isset($condition[$op])) {
                    $normalized = $this->normalizeDate($condition[$op], '00:00:00');
                    $condition[$op] = $this->dateTimeHelper->convertLocalToUtc($normalized);
                }
            }
            foreach (['lte', 'gt'] as $op) {
                if (isset($condition[$op])) {
                    $normalized = $this->normalizeDate($condition[$op], '23:59:59');
                    $condition[$op] = $this->dateTimeHelper->convertLocalToUtc($normalized);
                }
            }
        } elseif (is_string($condition)) {
            $normalized = $this->normalizeDate($condition, '00:00:00');
            $condition = $this->dateTimeHelper->convertLocalToUtc($normalized);
        }

        return $condition;
    }

    private function buildOperatorCondition(string $field, string $operator, mixed $value): ?string
    {
        $connection = $this->resourceConnection->getConnection();
        return match ($operator) {
            'eq' => $connection->quoteInto("$field = ?", $value),
            'neq' => $connection->quoteInto("$field != ?", $value),
            'gt' => $connection->quoteInto("$field > ?", $value),
            'gte' => $connection->quoteInto("$field >= ?", $value),
            'lt' => $connection->quoteInto("$field < ?", $value),
            'lte' => $connection->quoteInto("$field <= ?", $value),
            'like' => $connection->quoteInto("$field LIKE ?", $value),
            'nlike', 'not_like' => $connection->quoteInto("$field NOT LIKE ?", $value),
            'in' => is_array($value) && !empty($value)
                ? $field . ' IN (' . implode(',', array_map([$connection, 'quote'], $value)) . ')'
                : null,
            'nin', 'not_in' => is_array($value) && !empty($value)
                ? $field . ' NOT IN (' . implode(',', array_map([$connection, 'quote'], $value)) . ')'
                : null,
            'null' => $value ? "$field IS NULL" : "$field IS NOT NULL",
            default => null,
        };
    }
}
