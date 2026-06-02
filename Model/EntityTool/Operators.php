<?php
declare(strict_types=1);

namespace Jamacio\Mcp\Model\EntityTool;

class Operators
{
    public static function string(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'eq' => ['type' => 'string', 'description' => 'Equals'],
                'neq' => ['type' => 'string', 'description' => 'Not equals'],
                'in' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => 'In list of values'
                ],
                'nin' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => 'Not in list of values'
                ],
                'like' => ['type' => 'string', 'description' => 'SQL LIKE pattern (use % as wildcard)'],
                'nlike' => ['type' => 'string', 'description' => 'SQL NOT LIKE pattern']
            ]
        ];
    }

    public static function numeric(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'eq' => ['type' => 'number', 'description' => 'Equals'],
                'neq' => ['type' => 'number', 'description' => 'Not equals'],
                'gt' => ['type' => 'number', 'description' => 'Greater than'],
                'gte' => ['type' => 'number', 'description' => 'Greater than or equal'],
                'lt' => ['type' => 'number', 'description' => 'Less than'],
                'lte' => ['type' => 'number', 'description' => 'Less than or equal'],
                'in' => [
                    'type' => 'array',
                    'items' => ['type' => 'number'],
                    'description' => 'In list of values'
                ],
                'nin' => [
                    'type' => 'array',
                    'items' => ['type' => 'number'],
                    'description' => 'Not in list of values'
                ]
            ]
        ];
    }

    public static function date(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'eq' => ['type' => 'string', 'description' => 'Equals (YYYY-MM-DD or YYYY-MM-DD HH:MM:SS)'],
                'neq' => ['type' => 'string', 'description' => 'Not equals'],
                'gt' => ['type' => 'string', 'description' => 'After date'],
                'gte' => ['type' => 'string', 'description' => 'On or after date'],
                'lt' => ['type' => 'string', 'description' => 'Before date'],
                'lte' => ['type' => 'string', 'description' => 'On or before date']
            ]
        ];
    }

    public static function stringField(string $description = ''): array
    {
        $result = self::string();
        if ($description) {
            $result['description'] = $description;
        }
        return $result;
    }

    public static function integerField(string $description = ''): array
    {
        $result = self::numeric();
        if ($description) {
            $result['description'] = $description;
        }
        return $result;
    }

    public static function numericField(string $description = ''): array
    {
        $result = self::numeric();
        if ($description) {
            $result['description'] = $description;
        }
        return $result;
    }

    public static function dateField(string $description = ''): array
    {
        $result = self::date();
        if ($description) {
            $result['description'] = $description;
        }
        return $result;
    }
}
