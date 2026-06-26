<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\DynamicTool;

use Jamacio\Mcp\Api\ToolInterface;
use Jamacio\Mcp\Model\ToolResultFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Reflection\MethodsMap;
use Magento\Framework\Reflection\TypeProcessor;
use Magento\Framework\Webapi\Authorization;
use Magento\Framework\Webapi\ServiceInputProcessor;
use Magento\Framework\Webapi\ServiceOutputProcessor;
use Magento\Webapi\Model\ConfigInterface;

class DynamicToolRegistry
{
    private ?array $tools = null;

    public function __construct(
        private readonly ConfigInterface $webapiConfig,
        private readonly ServiceInputProcessor $inputProcessor,
        private readonly ServiceOutputProcessor $outputProcessor,
        private readonly ObjectManagerInterface $objectManager,
        private readonly ToolResultFactory $resultFactory,
        private readonly MethodsMap $methodsMap,
        private readonly TypeProcessor $typeProcessor,
        private readonly Authorization $authorization,
    ) {
    }

    public function get(string $name): ?ToolInterface
    {
        $this->initialize();
        return $this->tools[$name] ?? null;
    }

    /** @return ToolInterface[] */
    public function getAll(): array
    {
        $this->initialize();
        return $this->tools;
    }

    private function initialize(): void
    {
        if ($this->tools !== null) {
            return;
        }

        $this->tools = [];
        $services = $this->webapiConfig->getServices();
        $routes = $services['routes'] ?? [];

        foreach ($routes as $url => $methods) {
            foreach ($methods as $httpMethod => $config) {
                try {
                    $tool = $this->createTool($httpMethod, $url, $config);
                    $this->tools[$tool->getName()] = $tool;
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }
    }

    private function createTool(string $httpMethod, string $url, array $config): DynamicTool
    {
        $serviceClass = $config['service']['class'] ?? '';
        $serviceMethod = $config['service']['method'] ?? '';

        $aclResources = array_keys($config['resources'] ?? []);
        $name = $this->normalizeName($httpMethod, $url);
        $description = $this->buildDescription($httpMethod, $url, $serviceClass, $serviceMethod);

        return new DynamicTool(
            name: $name,
            description: $description,
            routePath: $url,
            httpMethod: $httpMethod,
            serviceClass: $serviceClass,
            serviceMethod: $serviceMethod,
            routeParameters: $config['parameters'] ?? [],
            aclResources: $aclResources,
            inputProcessor: $this->inputProcessor,
            outputProcessor: $this->outputProcessor,
            objectManager: $this->objectManager,
            resultFactory: $this->resultFactory,
            methodsMap: $this->methodsMap,
            typeProcessor: $this->typeProcessor,
            authorization: $this->authorization,
        );
    }

    private function normalizeName(string $method, string $url): string
    {
        $method = strtolower($method);

        $path = preg_replace('/\{(\w+)\}/', '_by_$1', $url);
        $path = preg_replace('/:(\w+)/', '_by_$1', $path);
        $path = trim($path, '/');
        $path = str_replace(['/', '-'], '_', $path);

        return "{$method}_{$path}";
    }

    private function buildDescription(
        string $method,
        string $url,
        string $serviceClass,
        string $serviceMethod
    ): string {
        $methodLabels = [
            'GET' => 'Retrieve',
            'POST' => 'Create',
            'PUT' => 'Update',
            'DELETE' => 'Delete',
            'PATCH' => 'Patch',
        ];

        $label = $methodLabels[strtoupper($method)] ?? $method;

        $parts = explode('\\', $serviceClass);
        $interfaceName = (string)end($parts);
        $interfaceName = preg_replace('/Interface$/', '', $interfaceName);
        $interfaceName = preg_replace('/([a-z])([A-Z])/', '$1 $2', $interfaceName);

        return sprintf(
            '%s %s.%s — %s %s',
            $label,
            $interfaceName,
            $serviceMethod,
            strtoupper($method),
            $url
        );
    }
}
