<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model;

use Jamacio\Mcp\Model\DynamicTool\DynamicToolRegistry;

class Router
{
    public function __construct(
        private readonly DynamicToolRegistry $toolRegistry,
        private readonly string $serverInstructions = ''
    ) {
    }

    public function dispatch(string $method, array $params): array
    {
        return match ($method) {
            'initialize' => $this->handleInitialize(),
            'notifications/initialized' => [],
            'tools/list' => $this->handleToolsList(),
            'tools/call' => $this->handleToolsCall($params),
            default => throw new \InvalidArgumentException("Method not found: {$method}")
        };
    }

    private function handleInitialize(): array
    {
        $result = [
            'protocolVersion' => '2024-11-05',
            'serverInfo' => [
                'name' => 'jamacio-magento-mcp',
                'version' => '1.0.0'
            ],
            'capabilities' => [
                'tools' => new \stdClass()
            ]
        ];

        if ($this->serverInstructions) {
            $result['instructions'] = $this->serverInstructions;
        }

        return $result;
    }

    private function handleToolsList(): array
    {
        $tools = [];

        foreach ($this->toolRegistry->getAll() as $tool) {
            $tools[] = [
                'name' => $tool->getName(),
                'description' => $tool->getDescription(),
                'inputSchema' => $tool->getInputSchema()
            ];
        }

        return ['tools' => $tools];
    }

    private function handleToolsCall(array $params): array
    {
        $toolName = $params['name'] ?? '';
        $arguments = $params['arguments'] ?? [];

        $tool = $this->toolRegistry->get($toolName);

        if (!$tool) {
            throw new \InvalidArgumentException("Unknown tool: {$toolName}");
        }

        return $tool->execute($arguments)->toArray();
    }
}
