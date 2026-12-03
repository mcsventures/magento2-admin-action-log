<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Eav\Model\Entity\AbstractEntity;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Mconnect\AdminActionLog\Model\EntityMap;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Remembers whether the object is new and what its values were before the save.
 * Uses the data the object was loaded with; reads one row by primary key only when that is missing.
 */
class SaveBefore implements ObserverInterface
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
            if ($spec === null || !$this->recorder->getConfig()->isGroupEnabled($spec['group'])) {
                return;
            }
            if ($this->recorder->getActor() === null) {
                return;
            }
            $isNew = $object->isObjectNew() || !$object->getId();
            $old = [];
            if (!$isNew) {
                $orig = $object->getOrigData();
                if (is_array($orig) && $orig) {
                    $old = $orig;
                } else {
                    $row = $this->readRow($object);
                    if ($row === null) {
                        $isNew = true;
                    } else {
                        $old = $row;
                    }
                }
            }
            $this->recorder->setPending($object, ['new' => $isNew, 'old' => $old]);
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (before save): ' . $e->getMessage());
        }
    }

    /**
     * One primary key read for flat entities. Returns [] when it cannot read, null when the row does not exist.
     */
    private function readRow(AbstractModel $object): ?array
    {
        $resource = $object->getResource();
        if ($resource instanceof AbstractEntity || !$resource instanceof AbstractDb) {
            return [];
        }
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getMainTable())
            ->where($resource->getIdFieldName() . ' = ?', $object->getId())
            ->limit(1);
        $row = $connection->fetchRow($select);
        return is_array($row) ? $row : null;
    }
}
