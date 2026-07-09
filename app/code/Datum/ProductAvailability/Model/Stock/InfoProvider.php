<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\Model\Stock;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\InventorySalesApi\Api\AreProductsSalableInterface;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;
use Magento\InventorySalesApi\Api\StockResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolves the current salable quantity for a given SKU/store, using the storefront-facing
 * GetProductSalableQtyInterface (reservation-aware: open carts/orders are subtracted live, unlike
 * the legacy cataloginventory_stock_item.qty, which only reflects raw physical stock).
 */
class InfoProvider
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly StockResolverInterface $stockResolver,
        private readonly GetProductSalableQtyInterface $getProductSalableQty,
        private readonly AreProductsSalableInterface $areProductsSalable
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function getStockInfo(string $sku, int $storeId): array
    {
        $product = $this->productRepository->get($sku, false, $storeId);
        $website = $this->storeManager->getWebsite($product->getStore()->getWebsiteId());
        $stockId = (int)$this->stockResolver->execute(SalesChannelInterface::TYPE_WEBSITE, $website->getCode())
            ->getStockId();

        $qty = max(0.0, $this->getProductSalableQty->execute($sku, $stockId));

        $salableResults = $this->areProductsSalable->execute([$sku], $stockId);
        $isInStock = !empty($salableResults) && $salableResults[0]->isSalable();

        return [
            'sku' => $product->getSku(),
            'qty' => $qty,
            'is_in_stock' => $isInStock,
        ];
    }
}