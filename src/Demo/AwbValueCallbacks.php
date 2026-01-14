<?php

namespace Storageitsolutions\LaravelRuleEngine\Demo;

class AwbValueCallbacks
{
    public function shippingCompanies(): array
    {
        return [
            ['value' => 'smsa', 'label' => 'SMSA'],
            ['value' => 'aramex', 'label' => 'Aramex'],
            ['value' => 'j&t', 'label' => 'J&T'],
            ['value' => 'third_mile', 'label' => 'Third Mile'],
        ];
    }

    public function paymentTypes(): array
    {
        return [
            ['value' => 'cc', 'label' => 'CC'],
            ['value' => 'cod', 'label' => 'COD'],
        ];
    }
}
