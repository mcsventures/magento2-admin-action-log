<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Ui\Button;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Mconnect\AdminActionLog\Model\Config;
use Mconnect\AdminActionLog\ViewModel\LogGrid;

/**
 * "Action Log" button for edit forms. Each subclass sets the entity type.
 */
abstract class HistoryButton implements ButtonProviderInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var AuthorizationInterface */
    private $authorization;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var Config */
    private $config;

    public function __construct(
        RequestInterface $request,
        AuthorizationInterface $authorization,
        UrlInterface $urlBuilder,
        Config $config
    ) {
        $this->request = $request;
        $this->authorization = $authorization;
        $this->urlBuilder = $urlBuilder;
        $this->config = $config;
    }

    abstract protected function getEntityType(): string;

    /**
     * @return array
     */
    public function getButtonData()
    {
        $id = (int)$this->request->getParam('id');
        if ($id <= 0
            || !$this->config->showHistoryButtons()
            || !$this->authorization->isAllowed('Mconnect_AdminActionLog::log')
        ) {
            return [];
        }
        $url = $this->urlBuilder->getUrl(LogGrid::ROUTE, ['_query' => [
            'entity_type' => $this->getEntityType(),
            'entity_id' => (string)$id,
        ]]);
        return [
            'label' => __('Action Log'),
            'on_click' => sprintf("location.href = '%s';", $url),
            'class' => 'action-secondary',
            'sort_order' => 15,
        ];
    }
}
