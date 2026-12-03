<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_AdminActionLog::log';

    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu('Mconnect_AdminActionLog::log');
        $resultPage->getConfig()->getTitle()->prepend(
            __('Admin Action Log Entry #%1', (int)$this->getRequest()->getParam('id'))
        );
        return $resultPage;
    }
}
