<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminActionLog\Model\Differ;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Product mass status change writes attribute values directly (Product\Action::updateAttributes), without
 * product save events. This writes one summary row: attribute codes, new values and the product count.
 */
class ProductAttributeUpdate implements ObserverInterface
{
    private const MAX_IDS = 50;

    /** @var Recorder */
    private $recorder;

    /** @var Differ */
    private $differ;

    public function __construct(Recorder $recorder, Differ $differ)
    {
        $this->recorder = $recorder;
        $this->differ = $differ;
    }

    public function execute(Observer $observer)
    {
        try {
            if (!$this->recorder->getConfig()->isGroupEnabled('product')) {
                return;
            }
            $actor = $this->recorder->getActor();
            if ($actor === null) {
                return;
            }
            $event = $observer->getEvent();
            $attributes = $event->getData('attributes_data');
            $productIds = $event->getData('product_ids');
            if (!is_array($attributes) || !is_array($productIds) || !$productIds) {
                return;
            }
            $changes = [];
            foreach ($attributes as $code => $value) {
                $code = (string)$code;
                $normalized = $this->differ->normalize($value);
                if ($normalized === null) {
                    continue;
                }
                $changes[] = [
                    'f' => $code,
                    'o' => '',
                    'n' => $this->differ->isSecretName($code) ? Differ::HIDDEN : $this->differ->cut($normalized),
                ];
            }
            $count = count($productIds);
            $ids = array_slice(array_map('strval', array_values($productIds)), 0, self::MAX_IDS);
            $changes[] = ['f' => 'records', 'o' => '', 'n' => (string)$count];
            $changes[] = [
                'f' => 'ids',
                'o' => '',
                'n' => implode(',', $ids) . ($count > self::MAX_IDS ? ' (first ' . self::MAX_IDS . ')' : ''),
            ];
            $storeId = (int)$event->getData('store_id');
            $this->recorder->insert(
                $actor,
                'mass',
                'product',
                '',
                $count . ' product(s): attribute update',
                $changes,
                $storeId > 0 ? 'store ' . $storeId : 'default'
            );
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (attribute update): ' . $e->getMessage());
        }
    }
}
