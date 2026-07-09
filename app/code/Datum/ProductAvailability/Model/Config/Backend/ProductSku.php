<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\Model\Config\Backend;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Validates that the configured SKU matches an existing, enabled product before persisting it.
 */
class ProductSku extends Value
{
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly ProductRepositoryInterface $productRepository,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $sku = trim((string)$this->getValue());

        if ($sku === '') {
            return parent::beforeSave();
        }

        try {
            $product = $this->productRepository->get($sku, false, null, true);
        } catch (NoSuchEntityException $e) {
            throw new LocalizedException(
                __('No product could be found with SKU "%1". Please choose an existing SKU.', $sku)
            );
        }

        if ((int)$product->getStatus() !== Status::STATUS_ENABLED) {
            throw new LocalizedException(
                __('The product with SKU "%1" is disabled. Please choose an enabled product.', $sku)
            );
        }

        if ((int)$product->getVisibility() === Visibility::VISIBILITY_NOT_VISIBLE) {
            throw new LocalizedException(
                __(
                    'The product with SKU "%1" is set to "Not Visible Individually" (e.g. a '
                    . 'configurable/bundle child). Please choose a product that is visible on its own.',
                    $sku
                )
            );
        }

        return parent::beforeSave();
    }
}
