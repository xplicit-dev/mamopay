<?php

namespace MamoPay\Api\Objects;

use MamoPay\Api\Traits\PropertySetterTrait;

/**
 * This object represents Bank Details.
 */
class Bank
{
    use PropertySetterTrait;

    /** @var string IBAN */
    public string $iban;

    /** @var string Account number */
    public string $account_number;

    /** @var string Bank name */
    public string $name;

    /** @var string BIC code */
    public string $bic_code;

    /** @var string Bank address */
    public string $address;

    /** @var string Bank country */
    public string $country;

    /** @var string|null Bank sort code (for example for UK banks) */
    public ?string $sort_code;

    /** @var string|null Bank routing number, digits only (for example for US banks) */
    public ?string $routing_number;

    /** @var string|null Account type: cacc (current) or svgs (savings) */
    public ?string $account_type;

    const ACCOUNT_TYPE_CURRENT = 'cacc';
    const ACCOUNT_TYPE_SAVINGS = 'svgs';
}
