<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Helper;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class DateTimeHelper
{
    public function __construct(
        private readonly TimezoneInterface $timezone
    ) {
    }

    public function convertLocalToUtc(string $datetime): string
    {
        try {
            $configTimezone = $this->timezone->getConfigTimezone();
            $localDate = new \DateTime($datetime, new \DateTimeZone($configTimezone));
            $localDate->setTimezone(new \DateTimeZone('UTC'));
            return $localDate->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return $datetime;
        }
    }

    public function convertUtcToLocal(string $datetime): string
    {
        if (empty($datetime)) {
            return '';
        }

        try {
            $utcDate = new \DateTime($datetime, new \DateTimeZone('UTC'));
            $configTimezone = $this->timezone->getConfigTimezone();
            $utcDate->setTimezone(new \DateTimeZone($configTimezone));
            return $utcDate->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return $datetime;
        }
    }

    public function getUtcOffset(): string
    {
        try {
            $configTimezone = $this->timezone->getConfigTimezone();
            $now = new \DateTime('now', new \DateTimeZone($configTimezone));
            return $now->format('P');
        } catch (\Exception $e) {
            return '+00:00';
        }
    }

    public function getConfigTimezone(): string
    {
        return $this->timezone->getConfigTimezone();
    }
}
