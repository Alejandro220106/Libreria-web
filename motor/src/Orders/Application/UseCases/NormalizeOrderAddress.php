<?php

namespace Src\Orders\Application\UseCases;

use Src\IntegrationLog\Application\Contracts\IntegrationLogger;
use Src\IntegrationLog\Domain\Enums\LogDirection;
use Src\IntegrationLog\Domain\Enums\LogStatus;
use Src\IntegrationLog\Domain\Enums\LogSystem;
use Src\Orders\Application\Contracts\AddressNormalizer;
use Src\Orders\Domain\Contracts\OrderRepository;
use Src\Orders\Domain\Entities\Order;
use Src\Orders\Domain\Services\AddressTrustCheck;
use Throwable;

/**
 * Normalizes an order's shipping address with the AI model (#49, #50, #173).
 *
 * Only a valid, confident and trustworthy reply is saved. An invalid reply, low confidence,
 * a reply the address text contradicts or a provider failure leaves the address pending
 * review, so no order ships to a wrong address, and nothing is thrown so the engine keeps
 * processing other orders.
 */
class NormalizeOrderAddress
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly AddressNormalizer $normalizer,
        private readonly IntegrationLogger $logger,
        private readonly AddressTrustCheck $trustCheck,
    ) {}

    public function handle(int $orderId): void
    {
        $order = $this->orders->find($orderId);

        // Idempotent: an address already normalized or flagged is not sent again.
        if ($order === null || $order->addressStatus !== 'unprocessed') {
            return;
        }

        try {
            // The adapter validates the reply against the schema and logs the call.
            $address = $this->normalizer->normalize($order->addressText, (string) $order->wooId);
        } catch (Throwable) {
            $this->orders->markAddressPendingReview($order->id);

            return;
        }

        if ($address['confianza'] < (float) config('ai.min_confidence')) {
            $this->sendToReview($order, 'Low confidence');

            return;
        }

        // A high confidence proves nothing if the text told the model what to answer (H1, #173).
        $reason = $this->trustCheck->reasonToReject($order->addressText, $address['provincia']);
        if ($reason !== null) {
            $this->sendToReview($order, $reason);

            return;
        }

        $this->orders->markAddressNormalized($order->id, $address);
    }

    /**
     * Logs why the reply was not saved and leaves the address for a person to check.
     * The reason is a fixed sentence: the address itself never reaches the log.
     */
    private function sendToReview(Order $order, string $reason): void
    {
        $this->logger->record(
            direction: LogDirection::Outgoing,
            system: LogSystem::Ai,
            operation: 'normalize_address',
            status: LogStatus::Failure,
            correlationId: (string) $order->wooId,
            error: $reason,
        );
        $this->orders->markAddressPendingReview($order->id);
    }
}
