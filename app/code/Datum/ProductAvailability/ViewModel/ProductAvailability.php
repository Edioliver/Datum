<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\ViewModel;

use Datum\ProductAvailability\Model\Config;
use Datum\ProductAvailability\Model\Stock\InfoProvider;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolves the homepage featured product (title/image/badge/initial stock) for the current store,
 * rejecting SKUs that are disabled or not individually visible even if they passed validation at
 * configuration time (e.g. a configurable's child later switched to "Not Visible Individually").
 */
class ProductAvailability implements ArgumentInterface
{
    /**
     * @var Product|null|false false once resolution has been attempted and failed
     */
    private $product;

    public function __construct(
        private readonly Config $config,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly InfoProvider $stockInfoProvider,
        private readonly ImageFactory $imageFactory
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled($this->getStoreId()) && $this->getProduct() !== null;
    }

    public function getProduct(): ?Product
    {
        if ($this->product === null) {
            $this->product = false;
            $storeId = $this->getStoreId();
            $sku = $this->config->getProductSku($storeId);

            if ($sku !== null) {
                try {
                    /** @var Product $product */
                    $product = $this->productRepository->get($sku, false, $storeId);
                    if ($this->isAvailable($product)) {
                        $this->product = $product;
                    }
                } catch (NoSuchEntityException $e) {
                    $this->product = false;
                }
            }
        }

        return $this->product ?: null;
    }

    public function getBadgeLabel(): string
    {
        return $this->config->getBadgeLabel($this->getStoreId());
    }

    public function getProductImageUrl(string $imageId = 'category_page_list'): string
    {
        $product = $this->getProduct();
        if (!$product) {
            return '';
        }

        return (string)$this->imageFactory->create($product, $imageId)->getImageUrl();
    }

    /**
     * @return array{sku: string, qty: float, is_in_stock: bool}
     */
    public function getStockInfo(): array
    {
        $product = $this->getProduct();
        if (!$product) {
            return ['sku' => '', 'qty' => 0.0, 'is_in_stock' => false];
        }

        try {
            return $this->stockInfoProvider->getStockInfo($product->getSku(), $this->getStoreId());
        } catch (LocalizedException $e) {
            return ['sku' => $product->getSku(), 'qty' => 0.0, 'is_in_stock' => false];
        }
    }

    private function isAvailable(Product $product): bool
    {
        return (int)$product->getStatus() === Status::STATUS_ENABLED
            && (int)$product->getVisibility() !== Visibility::VISIBILITY_NOT_VISIBLE;
    }

    private function getStoreId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }
}
