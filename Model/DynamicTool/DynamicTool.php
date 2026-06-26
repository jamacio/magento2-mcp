<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\DynamicTool;

use Jamacio\Mcp\Api\ToolInterface;
use Jamacio\Mcp\Api\ToolResultInterface;
use Jamacio\Mcp\Model\Auth\McpUserContext;
use Jamacio\Mcp\Model\ToolResultFactory;
use Magento\Authorization\Model\ResourceModel\Role\CollectionFactory as RoleCollectionFactory;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\Api\SimpleDataObjectConverter;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Reflection\MethodsMap;
use Magento\Framework\Reflection\TypeProcessor;
use Magento\Framework\Webapi\Authorization;
use Magento\Framework\Webapi\ServiceInputProcessor;
use Magento\Framework\Webapi\ServiceOutputProcessor;

class DynamicTool implements ToolInterface
{
    private ?array $inputSchema = null;

    public function __construct(
        private readonly string $name,
        private readonly string $description,
        private readonly string $routePath,
        private readonly string $httpMethod,
        private readonly string $serviceClass,
        private readonly string $serviceMethod,
        private readonly array $routeParameters,
        private readonly array $aclResources,
        private readonly ServiceInputProcessor $inputProcessor,
        private readonly ServiceOutputProcessor $outputProcessor,
        private readonly ObjectManagerInterface $objectManager,
        private readonly ToolResultFactory $resultFactory,
        private readonly MethodsMap $methodsMap,
        private readonly TypeProcessor $typeProcessor,
        private readonly Authorization $authorization,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getInputSchema(): array
    {
        if ($this->inputSchema !== null) {
            return $this->inputSchema;
        }

        $properties = [];

        try {
            $methodParams = $this->methodsMap->getMethodParams(
                $this->serviceClass,
                $this->serviceMethod
            );

            foreach ($methodParams as $param) {
                $paramName = $param[MethodsMap::METHOD_META_NAME];
                $paramType = $param[MethodsMap::METHOD_META_TYPE];
                $snakeName = SimpleDataObjectConverter::camelCaseToSnakeCase($paramName);

                $properties[$snakeName] = $this->createPropertySchema($paramType, $paramName);
            }
        } catch (\Throwable $e) {
            $properties['params'] = [
                'type' => 'object',
                'description' => 'Request parameters',
            ];
        }

        if (empty($properties)) {
            $properties['_'] = [
                'type' => 'object',
                'description' => 'Request body or parameters',
            ];
        }

        $this->inputSchema = [
            'type' => 'object',
            'properties' => $properties,
        ];

        return $this->inputSchema;
    }

    public function execute(array $arguments): ToolResultInterface
    {
        try {
            if (!empty($this->aclResources) && !$this->isAllowed()) {
                return $this->resultFactory->createError(
                    'Access denied. Integration is not authorized for this endpoint.'
                );
            }

            $inputData = [];
            foreach ($arguments as $key => $value) {
                $camelKey = SimpleDataObjectConverter::snakeCaseToCamelCase($key);
                $inputData[$camelKey] = $value;
            }

            $missingObjectParams = $this->getMissingObjectParams($inputData);

            foreach ($missingObjectParams as $paramName) {
                $inputData[$paramName] = $paramName === 'searchCriteria'
                    ? ['pageSize' => 10]
                    : [];
            }

            if (isset($inputData['searchCriteria']) && is_array($inputData['searchCriteria'])) {
                $inputData['searchCriteria']['pageSize'] ??= 10;
            }

            $processedArgs = $this->inputProcessor->process(
                $this->serviceClass,
                $this->serviceMethod,
                $inputData
            );

            $serviceInstance = $this->objectManager->get($this->serviceClass);
            $result = call_user_func_array(
                [$serviceInstance, $this->serviceMethod],
                $processedArgs
            );

            $output = $this->outputProcessor->process(
                $result,
                $this->serviceClass,
                $this->serviceMethod
            );

            $formattedText = json_encode(
                $output,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );

            return $this->resultFactory->createText($formattedText ?: '[]');
        } catch (\Throwable $e) {
            return $this->resultFactory->createError(
                'Error calling ' . $this->name . ': ' . $e->getMessage()
            );
        }
    }

    private function createPropertySchema(string $type, string $paramName): array
    {
        $resolvedType = $this->resolveJsonType($type);

        if ($resolvedType === 'object' && str_contains($type, 'SearchCriteriaInterface')) {
            return [
                'type' => 'object',
                'description' => 'Search criteria. Defaults to {"pageSize":10} when omitted.',
                'properties' => [
                    'pageSize' => [
                        'type' => 'integer',
                        'description' => 'Page size (default: 10)',
                    ],
                    'currentPage' => [
                        'type' => 'integer',
                        'description' => 'Current page number',
                    ],
                    'filterGroups' => [
                        'type' => 'array',
                        'description' => 'List of filter groups',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'filters' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'field' => ['type' => 'string'],
                                            'value' => ['type' => 'string'],
                                            'conditionType' => [
                                                'type' => 'string',
                                                'description' => 'eq, in, like, gt, lt, etc.',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'sortOrders' => [
                        'type' => 'array',
                        'description' => 'List of sort orders',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'field' => ['type' => 'string'],
                                'direction' => [
                                    'type' => 'string',
                                    'description' => 'ASC or DESC',
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        }

        $schema = ['type' => $resolvedType];

        if ($resolvedType === 'object' || $resolvedType === 'array') {
            $schema['description'] = $paramName
                . ' (type: ' . $type . ' — provide as JSON)';
        } else {
            $schema['description'] = $paramName;
        }

        return $schema;
    }

    private function getMissingObjectParams(array $inputData): array
    {
        $missing = [];

        try {
            $methodParams = $this->methodsMap->getMethodParams(
                $this->serviceClass,
                $this->serviceMethod
            );

            foreach ($methodParams as $param) {
                $paramName = $param[MethodsMap::METHOD_META_NAME];
                $paramType = $param[MethodsMap::METHOD_META_TYPE];
                $hasDefault = $param[MethodsMap::METHOD_META_HAS_DEFAULT_VALUE];

                if (!array_key_exists($paramName, $inputData) && !$hasDefault) {
                    $normalizedType = ltrim($paramType, '\\');
                    if (class_exists($normalizedType) || interface_exists($normalizedType)) {
                        $missing[] = $paramName;
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $missing;
    }

    private function isAllowed(): bool
    {
        $mcpContext = $this->objectManager->get(McpUserContext::class);
        $integrationId = $mcpContext->getUserId();

        if ($integrationId === null) {
            return $this->authorization->isAllowed($this->aclResources);
        }

        try {
            $roleCollection = $this->objectManager->create(RoleCollectionFactory::class)->create();
            $role = $roleCollection->setUserFilter(
                $integrationId,
                UserContextInterface::USER_TYPE_INTEGRATION
            )->getFirstItem();

            if (!$role->getId()) {
                return false;
            }

            $acl = $this->objectManager->get(AclBuilder::class)->getAcl();

            foreach ($this->aclResources as $resource) {
                if (!$acl->isAllowed($role->getId(), $resource)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function resolveJsonType(string $type): string
    {
        $normalized = ltrim($type, '\\');

        if (class_exists($normalized) || interface_exists($normalized)) {
            return 'object';
        }

        return match (strtolower($type)) {
            'int', 'integer' => 'integer',
            'float', 'double' => 'number',
            'bool', 'boolean' => 'boolean',
            'array' => 'array',
            default => 'string',
        };
    }
}
