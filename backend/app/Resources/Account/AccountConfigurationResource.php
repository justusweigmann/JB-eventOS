<?php

namespace HiEvents\Resources\Account;

use HiEvents\DomainObjects\AccountConfigurationDomainObject;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AccountConfigurationDomainObject
 */
class AccountConfigurationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->getId(),
            'name' => $this->getName(),
            'is_system_default' => $this->getIsSystemDefault(),
            'default_for_currency' => $this->getDefaultForCurrency(),
            'application_fees' => [
                'percentage' => $this->getPercentageApplicationFee(),
                'fixed' => $this->getFixedApplicationFee(),
                'currency' => $this->getApplicationFeeCurrency(),
            ],
            'bypass_application_fees' => $this->getBypassApplicationFees(),
        ];
    }
}
