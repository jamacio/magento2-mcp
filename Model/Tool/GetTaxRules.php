<?php

declare(strict_types=1);

namespace Jamacio\Mcp\Model\Tool;

use Jamacio\Mcp\Model\EntityTool\AbstractTool;
use Jamacio\Mcp\Model\EntityTool\Field;
use Jamacio\Mcp\Model\EntityTool\Schema;
use Jamacio\Mcp\Model\Helper\DateTimeHelper;
use Jamacio\Mcp\Model\Helper\StringHelper;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\AbstractResource;
use Jamacio\Mcp\Model\ResourceModel\EntityTool\TaxRuleResource;
use Jamacio\Mcp\Model\EntityTool\SchemaFactory;
use Jamacio\Mcp\Model\ToolResultFactory;

class GetTaxRules extends AbstractTool
{
    public function __construct(
        private readonly TaxRuleResource $taxRuleResource,
        private readonly SchemaFactory $schemaFactory,
        ToolResultFactory $resultFactory,
        StringHelper $stringHelper,
        DateTimeHelper $dateTimeHelper
    ) {
        parent::__construct($resultFactory, $stringHelper, $dateTimeHelper);
    }

    protected function getResource(): AbstractResource
    {
        return $this->taxRuleResource;
    }

    protected function buildSchema(): Schema
    {
        return $this->schemaFactory->create(
            entity: 'tax_rule',
            table: 'tax_calculation',
            fields: [
                new Field(name: 'tax_calculation_rule_id', type: 'integer', sortable: false, description: 'Rule ID'),
                new Field(name: 'rule_code', type: 'string', column: 'calc.code', description: 'Tax rule code'),
                new Field(name: 'rule_priority', type: 'integer', column: 'calc.priority'),
                new Field(name: 'rule_position', type: 'integer', column: 'calc.position'),
                new Field(name: 'rate_code', type: 'string', column: 'rate.code', description: 'Tax rate code'),
                new Field(name: 'rate', type: 'numeric', column: 'rate.rate', description: 'Tax rate percentage'),
                new Field(name: 'tax_country_id', type: 'string', column: 'rate.tax_country_id', allowGroupBy: true, description: 'Country code'),
                new Field(name: 'tax_region_id', type: 'integer', column: 'rate.tax_region_id', allowGroupBy: true),
                new Field(name: 'tax_postcode', type: 'string', column: 'rate.tax_postcode'),
                new Field(name: 'customer_tax_class', type: 'string', column: 'customer_class.class_name', sortable: false),
                new Field(name: 'product_tax_class', type: 'string', column: 'product_class.class_name', sortable: false),
            ],
            defaultLimit: 50,
            maxLimit: 200
        );
    }

    protected function getExamplePrompts(): array
    {
        return [
            'Show me tax rules',
            'List tax rates by country',
            'Find tax rules for US customers',
        ];
    }
}
