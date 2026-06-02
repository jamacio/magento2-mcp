<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model;

use Jamacio\Mcp\Api\ToolResultInterface;

class ToolResult implements ToolResultInterface
{
    public function __construct(
        private readonly array $content,
        private readonly bool $isError = false
    ) {
    }

    public function getContent(): array
    {
        return $this->content;
    }

    public function isError(): bool
    {
        return $this->isError;
    }

    public function toArray(): array
    {
        $result = ['content' => $this->content];
        if ($this->isError) {
            $result['isError'] = true;
        }
        return $result;
    }
}
