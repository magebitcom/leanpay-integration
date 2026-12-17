<?php
declare(strict_types=1);

namespace Leanpay\Payment\Controller\Checkout;

use Exception;
use Leanpay\Payment\Controller\AbstractAction;
use Leanpay\Payment\Model\Method\Leanpay;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;

class Api extends AbstractAction
{
    public const ORDER_STATUS_SUCCESS = 'SUCCESS';
    public const ORDER_STATUS_CANCEL = [
        'FAILED', 'CANCELED', 'EXPIRED'
    ];

    /**
     * Allowed difference between the notification amount and the order total (rounding)
     */
    private const AMOUNT_TOLERANCE = 0.011;

    /**
     * Execute action based on request and return result
     *
     * Note: Request will be added as operation argument in future
     *
     * @return Raw
     * @throws Exception
     */
    public function execute()
    {
        $responseBody = $this->driver->fileGetContents('php://input');
        $result = $this->resultRawFactory->create()->setContents('');
        if (empty($responseBody)) {
            $this->logger->error('Leanpay notification rejected: empty request body');
            return $result;
        }

        $leanpayData = json_decode($responseBody, true);

        if (!$this->isValidNotification($leanpayData)) {
            $this->logger->error('Leanpay notification rejected: missing fields or invalid signature');
            return $result;
        }

        $order = $this->findOrder((string)$leanpayData['vendorTransactionId']);

        if (!$this->isNotificationForOrder($order, $leanpayData)) {
            $this->logger->error(
                'Leanpay notification rejected: payment method or amount does not match order id: ' . $order->getId()
            );
            return $result;
        }

        try {
            switch (true) {
                case $leanpayData['status'] === self::ORDER_STATUS_SUCCESS:
                    $this->orderSuccess($order);
                    break;

                case in_array($leanpayData['status'], self::ORDER_STATUS_CANCEL, true):
                    $this->orderCancel($order);
                    break;
            }
        } catch (Exception $exception) {
            $this->logger->error(
                'There was error while trying to parse Leanpay API data: ' . $exception->getMessage()
            );
        }

        return $result;
    }

    /**
     * Check the notification fields and signature
     *
     * @param mixed $leanpayData
     * @return bool
     */
    private function isValidNotification($leanpayData): bool
    {
        if (!is_array($leanpayData)
            || !isset($leanpayData['md5Signature'], $leanpayData['vendorTransactionId'], $leanpayData['status'])
            || !array_key_exists('leanPayTransactionId', $leanpayData)
            || !array_key_exists('amount', $leanpayData)
            || !is_string($leanpayData['md5Signature'])
            || !is_string($leanpayData['status'])
            || !is_scalar($leanpayData['vendorTransactionId'])
            || !is_numeric($leanpayData['amount'])
            || ($leanpayData['leanPayTransactionId'] !== null && !is_scalar($leanpayData['leanPayTransactionId']))
        ) {
            return false;
        }

        $md5Secret = $this->helper->generateMD5Secret(
            $leanpayData['leanPayTransactionId'],
            $leanpayData['vendorTransactionId'],
            (float)$leanpayData['amount'],
            $leanpayData['status']
        );

        return hash_equals($md5Secret, $leanpayData['md5Signature']);
    }

    /**
     * Check that the order was paid with Leanpay and the notification amount matches the order total
     *
     * @param Order $order
     * @param array $leanpayData
     * @return bool
     */
    private function isNotificationForOrder(Order $order, array $leanpayData): bool
    {
        $payment = $order->getPayment();
        if (!$payment || $payment->getMethod() !== Leanpay::CODE) {
            return false;
        }

        $amount = (float)$leanpayData['amount'];

        $baseGrandTotal = (float)$order->getBaseGrandTotal();
        // The token request sends the base total, or the base total converted to the order currency
        $totals = [
            $baseGrandTotal,
            (float)$order->getGrandTotal(),
            $baseGrandTotal * (float)($order->getBaseToOrderRate() ?: 1)
        ];

        foreach ($totals as $total) {
            if (abs($amount - $total) < self::AMOUNT_TOLERANCE) {
                return true;
            }
        }

        return false;
    }

    /**
     * Set order to cancel
     *
     * @param Order $order
     */
    protected function orderCancel(Order $order)
    {
        $order->cancel();

        $this->orderRepository->save($order);
    }

    /**
     * Process order placement
     *
     * @param Order $order
     * @throws LocalizedException
     *
     * @return void
     */
    protected function orderSuccess(Order $order)
    {
        if (!$order->canInvoice()) {
            $this->logger->error("Can't Create invoice, order id: " . $order->getId());

            return;
        }

        $invoice = $this->invoiceService->prepareInvoice($order);

        if (!$invoice->getTotalQty()) {
            $this->logger->error("You can't create an invoice without products order id: " . $order->getId());

            return;
        }

        // Register as invoice item
        $invoice->setRequestedCaptureCase(Invoice::CAPTURE_OFFLINE);
        $invoice->register();

        // Save the invoice to the order
        $transaction = $this->transaction
            ->addObject($invoice)
            ->addObject($invoice->getOrder());

        $transaction->save();

        $this->invoiceSender->send($invoice);

        $order->addCommentToStatusHistory(__('Notified customer about invoice #%1.', $invoice->getId()))
            ->setIsCustomerNotified(true);

        $order->setStatus(Order::STATE_PROCESSING);
        $order->setState(Order::STATE_PROCESSING);

        $this->orderRepository->save($order);
    }
}
