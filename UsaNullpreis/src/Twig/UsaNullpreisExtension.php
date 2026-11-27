<?php declare(strict_types=1);

namespace UsaNullpreis\Twig;

use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFunction;

class UsaNullpreisExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly SystemConfigService $systemConfig
    ) {}

    public function getGlobals(): array
    {
        return [
            'usaNullpreisCustomerGroupId' => $this->systemConfig->get('UsaNullpreis.config.customerGroupId') ?? '',
            'usaNullpreisRuleId'          => $this->systemConfig->get('UsaNullpreis.config.ruleId') ?? '',
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('usa_nullpreis_is_blocked', [$this, 'isBlockedByOrderState']),
        ];
    }

    public function isBlockedByOrderState(?OrderEntity $order, SalesChannelContext $context): bool
    {
        if ($order === null) {
            return false;
        }

        $blockedStateId = $this->systemConfig->get(
            'UsaNullpreis.config.blockedOrderStateId',
            $context->getSalesChannelId()
        );

        if (empty($blockedStateId)) {
            return false;
        }

        return $order->getStateId() === $blockedStateId;
    }
}
