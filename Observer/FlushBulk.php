<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Writes the mass-action summary rows collected during the request.
 */
class FlushBulk implements ObserverInterface
{
    /** @var Recorder */
    private $recorder;

    public function __construct(Recorder $recorder)
    {
        $this->recorder = $recorder;
    }

    public function execute(Observer $observer)
    {
        try {
            $this->recorder->flushBulk();
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (summary): ' . $e->getMessage());
        }
    }
}
