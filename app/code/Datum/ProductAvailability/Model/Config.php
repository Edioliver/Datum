<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads Product Availability store configuration (Stores > Settings > Configuration > Catalog > Product Availability).
 */
class Config
{
    private const XML_PATH_ENABLED = 'product_availability/general/enabled';
    private const XML_PATH_PRODUCT_SKU = 'product_availability/general/product_sku';
    private const XML_PATH_BADGE_LABEL = 'product_availability/general/badge_label';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getProductSku(?int $storeId = null): ?string
    {
        $sku = trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_PRODUCT_SKU,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));

        return $sku !== '' ? $sku : null;
    }

    public function getBadgeLabel(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_BADGE_LABEL, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
