<?php

namespace MamoPay\Api\Objects;

use MamoPay\Api\Traits\PropertySetterTrait;

/**
 * This object represents MamoPay Recipient Info.
 */
class RecipientInfo
{

    const RECIPIENT_TYPE_INDIVIDUAL = 'individual';
    const RECIPIENT_TYPE_BUSINESS = 'business';

    const RELATIONSHIP_BUSINESS_ASSOCIATE_PARTNER = 'business_associate_partner';
    const RELATIONSHIP_CUSTOMER = 'customer';
    const RELATIONSHIP_EMPLOYEE = 'employee';
    const RELATIONSHIP_BRANCH_REPRESENTATIVE_OFFICE = 'branch_representative_office';
    const RELATIONSHIP_SUBSIDIARY_COMPANY = 'subsidiary_company';
    const RELATIONSHIP_HOLDING_COMPANY = 'holding_company';
    const RELATIONSHIP_SUPPLIER = 'supplier';
    const RELATIONSHIP_CREDITOR = 'creditor';
    const RELATIONSHIP_DEBTOR = 'debtor';
    const RELATIONSHIP_FRANCHISEE_FRANCHISOR = 'franchisee_franchisor';
    const RELATIONSHIP_OTHERS = 'others';
    const RELATIONSHIP_PET_SITTER = 'pet_sitter';
    const RELATIONSHIP_FRIEND = 'friend';
    const RELATIONSHIP_PARENT = 'parent';
    const RELATIONSHIP_SELF = 'self';
    const RELATIONSHIP_SIBLING = 'sibling';
    const RELATIONSHIP_SPOUSE = 'spouse';
    const RELATIONSHIP_VENDOR = 'vendor';

    const IDENTITY_DOCUMENT_PASSPORT = 'passport';
    const IDENTITY_DOCUMENT_ALIEN_REGISTRATION_NUMBER = 'alien_registration_number';
    const IDENTITY_DOCUMENT_CUSTOMER_IDENTIFICATION_NUMBER = 'customer_identification_number';
    const IDENTITY_DOCUMENT_DRIVERS_LICENSE_NUMBER = 'drivers_license_number';
    const IDENTITY_DOCUMENT_EMPLOYEE_IDENTIFICATION_NUMBER = 'employee_identification_number';
    const IDENTITY_DOCUMENT_NATIONAL_IDENTITY_NUMBER = 'national_identity_number';
    const IDENTITY_DOCUMENT_SOCIAL_SECURITY_NUMBER = 'social_security_number';
    const IDENTITY_DOCUMENT_TAX_IDENTIFICATION_NUMBER = 'tax_identification_number';
    const IDENTITY_DOCUMENT_CERTIFICATE_OF_INCORPORATION_NUMBER = 'certificate_of_incorporation_number';

    use PropertySetterTrait;

    /** @var string Recipient id (returned by the API; use this rather than identifier) */
    public string $id;

    /** @var string Recipient identifier (same value as id, kept for backward compatibility) */
    public string $identifier;

    /** @var string Recipient type (individual/business) */
    public string $recipient_type;

    /** @var string Recipient First name */
    public string $first_name;

    /** @var string Recipient Last name */
    public string $last_name;    

    /** @var string Recipient name */
    public string $name;

    /** @var string Recipient relationship */
    public string $relationship;

    /** @var string|null Recipient email */
    public ?string $email;

    /** @var string|null Recipient Emirates ID number */
    public ?string $eid_number;

    /** @var string|null Business name, when recipient_type is business */
    public ?string $business_name;

    /** @var string|null Phone number. Required for some corridors (for example India) */
    public ?string $phone_number;

    /** @var string|null Identity document type, see IDENTITY_DOCUMENT_* constants. Required for some corridors */
    public ?string $identity_document_type;

    /** @var string|null Business registration number, when recipient_type is business. Required for some corridors */
    public ?string $business_registration_number;

    /** @var string|null Nationality, ISO 3166-1 alpha-3 country code (e.g. ARE, GBR) */
    public ?string $nationality;

    /** @var string|null Date of birth, YYYY-MM-DD. Cannot be a future date */
    public ?string $date_of_birth;

    /**
     * @var string Reason for payouts
     * @deprecated No longer part of the documented recipient API
     */
    public string $reason;

    /** @var Address Address details */
    public Address $address;

    /** @var Bank Bank details */
    public Bank $bank;

    /** @var string Timestamp when recipient was created */
    public string $created_at;

    /** @var object Additional recipient metadata */
    public object $recipient_meta;
}
