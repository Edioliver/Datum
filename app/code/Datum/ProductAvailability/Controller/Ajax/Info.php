<?php

declare(strict_types=1);

namespace Datum\ProductAvailability\Controller\Ajax;

use Datum\ProductAvailability\ViewModel\ProductAvailability;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Returns the featured product's current salable quantity as JSON, polled on a fixed interval by
 * the Knockout component (see view/frontend/web/js/view/stock.js) so the homepage reflects stock
 * changes caused by other shoppers, admin edits or import/integration jobs - not just checkout
 * actions performed in the current browser tab.
 */
class Info implements HttpGetActionInterface
{
    public function __construct(
        private readonly JsonFactory $resultJsonFactory,
        private readonly HttpResponse $response,
        private readonly ProductAvailability $viewModel
    ) {
    }

    public function execute(): ResultInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store, must-revalidate', true);

        $result = $this->resultJsonFactory->create();

        if (!$this->viewModel->isEnabled()) {
            return $result->setData(['qty' => 0.0, 'is_in_stock' => false]);
        }

        $stockInfo = $this->viewModel->getStockInfo();

        return $result->setData([
            'qty' => $stockInfo['qty'],
            'is_in_stock' => $stockInfo['is_in_stock'],
        ]);
    }
}