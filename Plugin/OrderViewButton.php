<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Plugin;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Sales\Block\Adminhtml\Order\View;
use Mconnect\AdminActionLog\Model\Config;
use Mconnect\AdminActionLog\ViewModel\LogGrid;

/**
 * Adds an "Action Log" button to the admin order view page.
 */
class OrderViewButton
{
    /** @var AuthorizationInterface */
    private $authorization;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var Config */
    private $config;

    public function __construct(AuthorizationInterface $authorization, UrlInterface $urlBuilder, Config $config)
    {
        $this->authorization = $authorization;
        $this->urlBuilder = $urlBuilder;
        $this->config = $config;
    }

    /**
     * @return null
     */
    public function beforeSetLayout(View $subject, LayoutInterface $layout)
    {
        try {
            $orderId = (int)$subject->getOrderId();
            if ($orderId > 0
                && $this->config->showHistoryButtons()
                && $this->authorization->isAllowed('Mconnect_AdminActionLog::log')
            ) {
                $url = $this->urlBuilder->getUrl(LogGrid::ROUTE, ['_query' => [
                    'entity_type' => 'order',
                    'entity_id' => (string)$orderId,
                ]]);
                $subject->addButton('mconnect_action_log', [
                    'label' => __('Action Log'),
                    'onclick' => sprintf("setLocation('%s')", $url),
                ]);
            }
        } catch (\Throwable $e) {
            return null;
        }
        return null;
    }
}
