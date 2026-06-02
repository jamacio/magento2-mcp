<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Exception;
use Jamacio\Mcp\Api\ToolInterface;
use Jamacio\Mcp\Api\ToolResultInterface;
use Jamacio\Mcp\Model\ToolResultFactory;
use Magento\AdvancedSearch\Model\Client\ClientResolver as SearchClientResolver;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;

class GetSystemVersions implements ToolInterface
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly ToolResultFactory $resultFactory,
        private readonly ProductMetadataInterface $productMetadata,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SearchClientResolver $searchClientResolver,
        private readonly DeploymentConfig $deploymentConfig,
        private readonly Curl $curl,
        private readonly Json $json
    ) {
    }

    public function getName(): string
    {
        return 'get_system_versions';
    }

    public function getDescription(): string
    {
        return 'Get versions of system components running on the server.

Use this tool when you need to:
- Check system compatibility
- Debug environment issues
- Verify server requirements
- Document infrastructure setup
- Check search engine version
- Check cache/session configuration

Returns: Magento, PHP, MySQL/MariaDB, Composer, OpenSearch/ElasticSearch, Cache backend, Session storage.

Example prompts:
- "What PHP version is running?"
- "Show me MySQL version"
- "What are the system versions?"
- "Check server environment"
- "What search engine is installed?"
- "What cache backend is used?"';
    }

    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => new \stdClass(),
            'examples' => [new \stdClass()]
        ];
    }

    public function execute(array $arguments): ToolResultInterface
    {
        $lines = [];

        $lines[] = 'Magento: ' . $this->productMetadata->getVersion()
            . ' (' . $this->productMetadata->getEdition() . ')';
        $lines[] = 'PHP: ' . PHP_VERSION;

        $connection = $this->resourceConnection->getConnection();
        $mysqlVersion = $connection->fetchOne('SELECT VERSION()');
        $lines[] = 'MySQL: ' . $mysqlVersion;

        $lines[] = 'Composer: ' . $this->getComposerVersion();
        $lines[] = 'Search Engine: ' . $this->getSearchEngineVersion();
        $lines[] = 'Cache: ' . $this->getCacheBackendInfo();
        $lines[] = 'Session: ' . $this->getSessionStorageInfo();

        return $this->resultFactory->createText(implode("\n", $lines));
    }

    private function getComposerVersion(): string
    {
        try {
            if (defined('Composer\Composer::VERSION')) {
                return \Composer\Composer::VERSION;
            }

            $composerLockPath = BP . '/composer.lock';
            if (file_exists($composerLockPath)) {
                $lockContent = file_get_contents($composerLockPath);
                $lockData = $this->json->unserialize($lockContent);
                if (isset($lockData['plugin-api-version'])) {
                    return $lockData['plugin-api-version'] . ' (from lock)';
                }
            }

            return 'unknown';
        } catch (Exception $e) {
            return 'error: ' . $e->getMessage();
        }
    }

    private function getSearchEngineVersion(): string
    {
        try {
            $engine = $this->scopeConfig->getValue('catalog/search/engine');
            if (!$engine) {
                return 'not configured';
            }

            $searchClient = $this->searchClientResolver->create($engine);

            if (method_exists($searchClient, 'getOpenSearchClient')) {
                $info = $searchClient->getOpenSearchClient()->info();
                if (isset($info['version']['number'])) {
                    return 'OpenSearch ' . $info['version']['number'];
                }
            }

            $host = $this->scopeConfig->getValue('catalog/search/' . $engine . '_server_hostname') ?: 'localhost';
            $port = $this->scopeConfig->getValue('catalog/search/' . $engine . '_server_port') ?: '9200';
            $url = 'http://' . $host . ':' . $port;

            $this->curl->setTimeout(5);
            $this->curl->get($url);
            $response = $this->json->unserialize($this->curl->getBody());

            $distribution = $response['version']['distribution'] ?? 'ElasticSearch';
            $version = $response['version']['number'] ?? 'unknown';

            return ucfirst($distribution) . ' ' . $version;
        } catch (Exception $e) {
            return 'unavailable (' . $e->getMessage() . ')';
        }
    }

    private function getCacheBackendInfo(): string
    {
        try {
            $cacheBackend = $this->deploymentConfig->get('cache/frontend/default/backend');

            if ($cacheBackend === \Magento\Framework\Cache\Backend\Redis::class
                || $cacheBackend === 'Cm_Cache_Backend_Redis'
            ) {
                return 'Redis';
            }

            return 'Filesystem';
        } catch (Exception $e) {
            return 'unknown';
        }
    }

    private function getSessionStorageInfo(): string
    {
        try {
            $sessionSave = $this->deploymentConfig->get('session/save');

            if ($sessionSave === 'redis') {
                return 'Redis';
            }

            if ($sessionSave === 'db') {
                return 'Database';
            }

            return 'Files';
        } catch (Exception $e) {
            return 'unknown';
        }
    }
}
