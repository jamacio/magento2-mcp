<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\CartPriceRuleResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetCartPriceRules extends AbstractTool
{
    public function __construct(
        private readonly CartPriceRuleResource $cartPriceRuleResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->cartPriceRuleResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'cart_price_rule',
            table: 'salesrule',
            fields: [
                new Field(name: 'rule_id', type: 'integer', sortable: false),
                new Field(name: 'name', type: 'string'),
                new Field(name: 'description', type: 'string', sortable: false),
                new Field(name: 'is_active', type: 'integer', allowGroupBy: true, description: 'Rule active status (1=Active, 0=Inactive)'),
                new Field(name: 'coupon_type', type: 'integer', allowGroupBy: true, description: 'Coupon type (1=No Coupon, 2=Specific Coupon, 3=Auto Coupon)'),
                new Field(name: 'uses_per_coupon', type: 'integer'),
                new Field(name: 'uses_per_customer', type: 'integer'),
                new Field(name: 'simple_action', type: 'string', allowGroupBy: true, description: 'Discount action type (by_fixed, by_percent, cart_fixed, buy_x_get_y)'),
                new Field(name: 'discount_amount', type: 'numeric'),
                new Field(name: 'discount_qty', type: 'numeric'),
                new Field(name: 'discount_step', type: 'numeric', sortable: false),
                new Field(name: 'apply_to_shipping', type: 'integer', allowGroupBy: true),
                new Field(name: 'simple_free_shipping', type: 'integer', allowGroupBy: true),
                new Field(name: 'stop_rules_processing', type: 'integer', allowGroupBy: true),
                new Field(name: 'from_date', type: 'date', sortable: false),
                new Field(name: 'to_date', type: 'date', sortable: false),
                new Field(name: 'sort_order', type: 'integer'),
                new Field(name: 'times_used', type: 'integer', allowAggregate: true),
                new Field(name: 'created_at', type: 'date'),
                new Field(name: 'updated_at', type: 'date'),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function transformRows(array $rows): array
    {
        $couponTypes = [1 => 'No Coupon', 2 => 'Specific Coupon', 3 => 'Auto Coupon'];
        $actionLabels = [
            'by_percent' => 'Percent of product price discount',
            'by_fixed' => 'Fixed amount discount',
            'cart_fixed' => 'Fixed amount discount for whole cart',
            'buy_x_get_y' => 'Buy X get Y free',
        ];

        foreach ($rows as &$row) {
            if (isset($row['coupon_type'])) {
                $row['coupon_type'] = $couponTypes[(int)$row['coupon_type']] ?? $row['coupon_type'];
            }
            if (isset($row['simple_action']) && isset($actionLabels[$row['simple_action']])) {
                $row['simple_action'] = $actionLabels[$row['simple_action']];
            }
        }
        return $rows;
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me cart price rules',
            'List active shopping cart rules',
            'Find rules with fixed amount discount',
        ];
    }
}
