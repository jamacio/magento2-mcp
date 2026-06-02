<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Controller\Server;

use Jamacio\Mcp\Model\McpServer;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Integration\Model\Oauth\Token as OauthToken;
use Magento\Integration\Model\Oauth\TokenFactory;

class Index implements HttpPostActionInterface, CsrfAwareActionInterface
{
    public function __construct(
        private readonly McpServer $mcpServer,
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly TokenFactory $tokenFactory
    ) {
    }

    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    public function execute()
    {
        $authHeader = $this->request->getHeader('Authorization');
        $token = $this->extractBearerToken($authHeader ?: null);

        if (!$token) {
            return $this->jsonFactory->create()->setData([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32001, 'message' => 'Missing or invalid Authorization header']
            ]);
        }

        $tokenModel = $this->tokenFactory->create();
        $tokenModel->loadByToken($token);

        if (!$tokenModel->getId() || $tokenModel->getRevoked() || $tokenModel->getType() != OauthToken::TYPE_ACCESS) {
            return $this->jsonFactory->create()->setData([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32001, 'message' => 'Invalid token']
            ]);
        }

        $body = $this->request->getContent();
        $response = $this->mcpServer->handle($body);

        return $this->jsonFactory->create()->setData($response);
    }

    private function extractBearerToken(?string $authHeader): ?string
    {
        if (!$authHeader) {
            return null;
        }

        if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
