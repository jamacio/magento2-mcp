<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\CouponResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetCoupons extends AbstractTool
{
    public function __construct(
        private readonly CouponResource $couponResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->couponResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'coupon',
            table: 'salesrule_coupon',
            fields: [
                new Field(name: 'coupon_id', type: 'integer', sortable: false),
                new Field(name: 'rule_id', type: 'integer', description: 'Associated sales rule ID'),
                new Field(name: 'code', type: 'string', description: 'Coupon code'),
                new Field(name: 'usage_limit', type: 'integer'),
                new Field(name: 'usage_per_customer', type: 'integer'),
                new Field(name: 'times_used', type: 'integer', allowAggregate: true),
                new Field(name: 'expiration_date', type: 'date'),
                new Field(name: 'is_primary', type: 'integer', allowGroupBy: true, description: 'Is primary coupon for the rule'),
                new Field(name: 'type', type: 'integer', allowGroupBy: true, description: 'Coupon type (0=Generated, 1=Manual)'),
                new Field(name: 'rule_name', type: 'string', column: 'rule.name', sortable: false),
                new Field(name: 'rule_is_active', type: 'integer', column: 'rule.is_active', allowGroupBy: true, sortable: false),
                new Field(name: 'created_at', type: 'date'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function transformRows(array $rows): array
    {
        foreach ($rows as &$row) {
            if (isset($row['type'])) {
                $row['type'] = (int)$row['type'] === 1 ? 'Manual' : 'Auto-generated';
            }
            if (isset($row['is_primary'])) {
                $row['is_primary'] = (int)$row['is_primary'] === 1 ? 'Yes' : 'No';
            }
            if (isset($row['rule_is_active'])) {
                $row['rule_is_active'] = (int)$row['rule_is_active'] === 1 ? 'Active' : 'Inactive';
            }
        }
        return $rows;
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me coupon codes',
            'Find coupons by code SUMMER20',
            'List expired coupons',
        ];
    }
}
