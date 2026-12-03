<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;
use Mconnect\AdminActionLog\Model\Differ;
use Mconnect\AdminActionLog\Model\EntityMap;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Writes one row for a recorded save.
 */
class SaveAfter implements ObserverInterface
{
    /** @var EntityMap */
    private $entityMap;

    /** @var Recorder */
    private $recorder;

    /** @var Differ */
    private $differ;

    public function __construct(EntityMap $entityMap, Recorder $recorder, Differ $differ)
    {
        $this->entityMap = $entityMap;
        $this->recorder = $recorder;
        $this->differ = $differ;
    }

    public function execute(Observer $observer)
    {
        try {
            $event = $observer->getEvent();
            $object = $event->getData('data_object');
            if (!$object instanceof AbstractModel) {
                return;
            }
            $state = $this->recorder->takePending($object);
            if ($state === null) {
                return;
            }
            $spec = $this->entityMap->getByEventName((string)$event->getName());
            $actor = $this->recorder->getActor();
            if ($spec === null || $actor === null) {
                return;
            }
            if (!empty($spec['role_groups_only']) && (string)$object->getData('role_type') !== 'G') {
                return;
            }
            $isNew = (bool)$state['new'];

            if (!empty($spec['comment'])) {
                if ($isNew) {
                    $this->recordComment($actor, $object, $spec);
                }
                return;
            }

            if (!empty($spec['parent'])) {
                if ($isNew && !empty($spec['no_create'])) {
                    return;
                }
                $addressType = (string)$object->getData('address_type');
                $changes = $this->differ->diff($object, (array)$state['old'], $spec, $addressType . ': ');
                if (!$changes) {
                    return;
                }
                $this->recorder->record(
                    $actor,
                    'update',
                    $spec['type'],
                    (string)$object->getData($spec['parent']),
                    ucfirst($addressType) . ' address',
                    $changes
                );
                return;
            }

            $changes = $isNew ? [] : $this->differ->diff($object, (array)$state['old'], $spec);
            if (!$isNew && !$changes && empty($spec['empty'])) {
                return;
            }
            $this->recorder->record(
                $actor,
                $isNew ? 'create' : 'update',
                $spec['type'],
                (string)$object->getId(),
                $this->getLabel($object, $spec),
                $changes,
                $this->getScope($object, $spec)
            );
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (after save): ' . $e->getMessage());
        }
    }

    private function recordComment(array $actor, AbstractModel $object, array $spec): void
    {
        $changes = [];
        foreach (['comment', 'status', 'is_customer_notified', 'is_visible_on_front'] as $field) {
            $value = $this->differ->normalize($object->getData($field));
            if ($value !== null && $value !== '') {
                $changes[] = ['f' => $field, 'o' => '', 'n' => $this->differ->cut($value)];
            }
        }
        $this->recorder->record(
            $actor,
            'comment',
            $spec['type'],
            (string)$object->getData($spec['parent']),
            'Order comment',
            $changes
        );
    }

    private function getLabel(AbstractModel $object, array $spec): string
    {
        foreach ($spec['label'] as $field) {
            $value = $object->getData($field);
            if (is_scalar($value) && (string)$value !== '') {
                return (string)$value;
            }
        }
        return '';
    }

    private function getScope(AbstractModel $object, array $spec): string
    {
        if (in_array($spec['type'], ['product', 'category'], true)) {
            $storeId = (int)$object->getData('store_id');
            return $storeId > 0 ? 'store ' . $storeId : 'default';
        }
        return '';
    }
}
