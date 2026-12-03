<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\AdminActionLog\Model\Log;
use Mconnect\AdminActionLog\Model\LogFactory;
use Mconnect\AdminActionLog\Model\ResourceModel\Log as LogResource;

class LogDetail implements ArgumentInterface
{
    /** @var RequestInterface */
    private $request;

    /** @var LogFactory */
    private $logFactory;

    /** @var LogResource */
    private $resource;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var LogGrid */
    private $grid;

    /** @var Log|null|false */
    private $row = false;

    public function __construct(
        RequestInterface $request,
        LogFactory $logFactory,
        LogResource $resource,
        UrlInterface $urlBuilder,
        LogGrid $grid
    ) {
        $this->request = $request;
        $this->logFactory = $logFactory;
        $this->resource = $resource;
        $this->urlBuilder = $urlBuilder;
        $this->grid = $grid;
    }

    public function getRow(): ?Log
    {
        if ($this->row === false) {
            $this->row = null;
            $id = (int)$this->request->getParam('id');
            if ($id > 0) {
                $log = $this->logFactory->create();
                $this->resource->load($log, $id);
                if ($log->getId()) {
                    $this->row = $log;
                }
            }
        }
        return $this->row;
    }

    public function getGrid(): LogGrid
    {
        return $this->grid;
    }

    public function getBackUrl(): string
    {
        return $this->urlBuilder->getUrl(LogGrid::ROUTE);
    }

    public function getEntityHistoryUrl(Log $row): string
    {
        return $this->urlBuilder->getUrl(LogGrid::ROUTE, ['_query' => [
            'entity_type' => (string)$row->getData('entity_type'),
            'entity_id' => (string)$row->getData('entity_id'),
        ]]);
    }
}
