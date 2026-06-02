<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model;

use Jamacio\Mcp\Api\ToolInterface;

class ToolRegistry
{
    /** @var ToolInterface[] */
    public function __construct(private array $tools = [])
    {
    }

    public function get(string $name): ?ToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    /** @return ToolInterface[] */
    public function getAll(): array
    {
        return $this->tools;
    }
}
