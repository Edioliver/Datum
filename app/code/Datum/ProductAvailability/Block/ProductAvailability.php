<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\Block;

use Datum\ProductAvailability\ViewModel\ProductAvailability as ProductAvailabilityViewModel;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Pricing\Render;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;

/**
 * Renders the single "featured product" card on the homepage: title, price and base image are
 * server-rendered, while the salable quantity is bootstrapped here and then kept fresh in the
 * browser by a Knockout component (see getJsLayout()) that polls the
 * Datum\ProductAvailability\Controller\Ajax\Info endpoint on a fixed interval - see stock.js.
 *
 * All product/stock resolution lives in ViewModel\ProductAvailability; this block only orchestrates
 * template/layout concerns (price rendering, jsLayout composition, FPC identities).
 */
class ProductAvailability extends Template implements IdentityInterface
{
    private const AJAX_INFO_ROUTE = 'productavailability/ajax/info';

    public function __construct(
        Template\Context $context,
        private readonly ProductAvailabilityViewModel $viewModel,
        private readonly Json $serializer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getViewModel(): ProductAvailabilityViewModel
    {
        return $this->viewModel;
    }

    /**
     * Renders the price the same way category/search listings do (product.price.render.default),
     * so configurable/bundle/tier pricing and tax display settings are handled correctly instead of
     * a plain convertAndFormat(getFinalPrice()).
     */
    public function getProductPriceHtml(): string
    {
        $product = $this->viewModel->getProduct();
        if (!$product) {
            return '';
        }

        $priceRender = $this->getLayout()->getBlock('product.price.render.default');
        if (!$priceRender) {
            return '';
        }

        return $priceRender->render(FinalPrice::PRICE_CODE, $product, ['zone' => Render::ZONE_ITEM_LIST]);
    }

    /**
     * @inheritDoc
     *
     * Merges the current salable quantity and the polling endpoint URL into the
     * "product_availability_stock" component declared statically in the layout XML `jsLayout`
     * argument, so the Knockout view model can render immediately with a warm value on first paint
     * and knows where to poll for updates.
     */
    public function getJsLayout()
    {
        $layout = $this->serializer->unserialize(parent::getJsLayout());
        $componentName = 'product_availability_stock';

        if ($this->viewModel->getProduct() && isset($layout['components'][$componentName])) {
            $stockInfo = $this->viewModel->getStockInfo();

            $layout['components'][$componentName]['config'] = array_replace_recursive(
                $layout['components'][$componentName]['config'] ?? [],
                [
                    'initialQty' => $stockInfo['qty'],
                    'initialIsInStock' => $stockInfo['is_in_stock'],
                    'infoUrl' => $this->getUrl(self::AJAX_INFO_ROUTE),
                ]
            );
        }

        return $this->serializer->serialize($layout);
    }

    /**
     * @inheritDoc
     */
    public function getIdentities(): array
    {
        $product = $this->viewModel->getProduct();

        return $product ? $product->getIdentities() : [];
    }
}