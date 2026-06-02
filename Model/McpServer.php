<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model;

use Psr\Log\LoggerInterface;

class McpServer
{
    public function __construct(
        private readonly Router $router,
        private readonly LoggerInterface $logger
    ) {
    }

    public function handle(string $jsonRpcRequest): array
    {
        $requestId = null;

        try {
            $data = json_decode($jsonRpcRequest, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'jsonrpc' => '2.0',
                    'id' => null,
                    'error' => ['code' => -32700, 'message' => 'Parse error']
                ];
            }

            $requestId = $data['id'] ?? null;
            $method = $data['method'] ?? null;
            $params = $data['params'] ?? [];

            $result = $this->router->dispatch($method, $params);

            return [
                'jsonrpc' => '2.0',
                'id' => $requestId,
                'result' => $result
            ];
        } catch (\InvalidArgumentException $e) {
            return [
                'jsonrpc' => '2.0',
                'id' => $requestId,
                'error' => ['code' => -32601, 'message' => $e->getMessage()]
            ];
        } catch (\Throwable $e) {
            $this->logger->error('MCP Error: ' . $e->getMessage(), ['exception' => $e]);
            return [
                'jsonrpc' => '2.0',
                'id' => $requestId,
                'error' => ['code' => -32603, 'message' => 'Internal error']
            ];
        }
    }
}
