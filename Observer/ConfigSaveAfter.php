<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Config\Model\Config\Backend\Encrypted;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminActionLog\Model\Differ;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Logs a configuration value saved in Stores > Configuration when it differs from the value in effect before.
 */
class ConfigSaveAfter implements ObserverInterface
{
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
            $value = $observer->getEvent()->getData('data_object');
            if (!$value instanceof Value || !$this->recorder->getConfig()->isGroupEnabled('config')) {
                return;
            }
            $actor = $this->recorder->getActor();
            if ($actor === null) {
                return;
            }
            $path = (string)$value->getPath();
            if ($path === '') {
                return;
            }
            $new = $this->toString($value->getValue());
            $old = (string)$value->getOldValue();
            if ($new === $old || $this->differ->same($old, $new)) {
                return;
            }
            $fieldConfig = $value->getData('field_config');
            if ($old === '' && $new === '0' && is_array($fieldConfig)
                && in_array($fieldConfig['type'] ?? '', ['select', 'checkbox'], true)
            ) {
                // A Yes/No or dropdown with no saved value stored as 0 on the first save of the section.
                return;
            }
            if ($this->isMasked($value, $path)) {
                $old = Differ::HIDDEN;
                $new = Differ::HIDDEN;
            } else {
                $old = $this->differ->cut($old);
                $new = $this->differ->cut($new);
            }
            $this->recorder->record(
                $actor,
                'update',
                'config',
                $path,
                $path,
                [['f' => $path, 'o' => $old, 'n' => $new]],
                $this->getScope($value)
            );
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (config save): ' . $e->getMessage());
        }
    }

    /**
     * @param mixed $raw
     */
    private function toString($raw): string
    {
        if ($raw === null) {
            return '';
        }
        if (is_scalar($raw)) {
            return (string)$raw;
        }
        $json = json_encode($raw);
        return $json === false ? '' : $json;
    }

    public function isMasked(Value $value, string $path): bool
    {
        if ($value instanceof Encrypted) {
            return true;
        }
        $fieldConfig = $value->getData('field_config');
        if (is_array($fieldConfig) && isset($fieldConfig['type']) && $fieldConfig['type'] === 'obscure') {
            return true;
        }
        return $this->differ->isSecretName($path);
    }

    public function getScope(Value $value): string
    {
        $scope = (string)$value->getScope();
        if ($scope === '' || $scope === 'default') {
            return 'default';
        }
        return $scope . ' ' . (int)$value->getScopeId();
    }
}
