<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Auth;

use Magento\Authorization\Model\UserContextInterface;

class McpUserContext implements UserContextInterface
{
    private ?int $userId = null;
    private ?int $userType = null;

    public function setUser(int $userId, int $userType): void
    {
        $this->userId = $userId;
        $this->userType = $userType;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getUserType(): ?int
    {
        return $this->userType;
    }
}
