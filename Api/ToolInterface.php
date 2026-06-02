<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Api;

interface ToolInterface
{
    public function getName(): string;

    public function getDescription(): string;

    public function getInputSchema(): array;

    public function execute(array $arguments): ToolResultInterface;
}
