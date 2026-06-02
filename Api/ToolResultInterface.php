<?php
declare(strict_types=1);

namespace Jamacio\Mcp\Api;

interface ToolResultInterface
{
    public function getContent(): array;

    public function isError(): bool;

    public function toArray(): array;
}
