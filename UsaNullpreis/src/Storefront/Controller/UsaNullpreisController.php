<?php declare(strict_types=1);

namespace UsaNullpreis\Storefront\Controller;

use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Framework\Routing\StorefrontRouteScope;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [StorefrontRouteScope::ID]])]
class UsaNullpreisController extends StorefrontController
{
    public function __construct(
        private readonly EntityRepository $orderRepository,
        private readonly SystemConfigService $systemConfigService,
    ) {
    }

    #[Route(
        path: '/usa-nullpreis/status/{orderId}',
        name: 'frontend.usa-nullpreis.status',
        methods: ['GET'],
        defaults: ['XmlHttpRequest' => true]
    )]
    public function status(string $orderId, SalesChannelContext $salesChannelContext): JsonResponse
    {
        $criteria = new Criteria([$orderId]);
        $criteria->addAssociation('stateMachineState');

        /** @var OrderEntity|null $order */
        $order = $this->orderRepository
            ->search($criteria, $salesChannelContext->getContext())
            ->first();

        if ($order === null) {
            return new JsonResponse(['success' => false, 'error' => 'Order not found'], 404);
        }

        $blockedStateId = $this->systemConfigService->get(
            'UsaNullpreis.config.blockedOrderStateId',
            $salesChannelContext->getSalesChannelId()
        );

        $pluginAllowed = empty($blockedStateId) || $order->getStateId() !== $blockedStateId;

        return new JsonResponse([
            'success' => true,
            'salesChannelId' => $salesChannelContext->getSalesChannelId(),
            'currency' => $salesChannelContext->getCurrency()->getIsoCode(),
            'orderStateId' => $order->getStateId(),
            'blockedStateId' => $blockedStateId,
            'pluginAllowed' => $pluginAllowed,
        ]);
    }
}
