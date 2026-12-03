<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;
use Mconnect\AdminActionLog\Model\EntityMap;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Writes one row for a recorded delete.
 */
class DeleteAfter implements ObserverInterface
{
    /** @var EntityMap */
    private $entityMap;

    /** @var Recorder */
    private $recorder;

    public function __construct(EntityMap $entityMap, Recorder $recorder)
    {
        $this->entityMap = $entityMap;
        $this->recorder = $recorder;
    }

    public function execute(Observer $observer)
    {
        try {
            $event = $observer->getEvent();
            $object = $event->getData('data_object');
            if (!$object instanceof AbstractModel) {
                return;
            }
            $spec = $this->entityMap->getByEventName((string)$event->getName());
            if ($spec === null || !empty($spec['no_delete']) || !empty($spec['comment'])) {
                return;
            }
            if (!$this->recorder->getConfig()->isGroupEnabled($spec['group'])) {
                return;
            }
            if (!empty($spec['role_groups_only']) && (string)$object->getData('role_type') !== 'G') {
                return;
            }
            $actor = $this->recorder->getActor();
            if ($actor === null) {
                return;
            }
            $label = '';
            foreach ($spec['label'] as $field) {
                $value = $object->getData($field);
                if (is_scalar($value) && (string)$value !== '') {
                    $label = (string)$value;
                    break;
                }
            }
            $this->recorder->record($actor, 'delete', $spec['type'], (string)$object->getId(), $label, []);
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (after delete): ' . $e->getMessage());
        }
    }
}
