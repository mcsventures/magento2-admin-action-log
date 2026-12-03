<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Observer;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\AdminActionLog\Model\Differ;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Logs a configuration value removed because "Use Default" or "Use Website" was ticked.
 */
class ConfigDeleteAfter implements ObserverInterface
{
    public const INHERITED = '(uses parent scope)';

    /** @var Recorder */
    private $recorder;

    /** @var Differ */
    private $differ;

    /** @var ConfigSaveAfter */
    private $configSave;

    public function __construct(Recorder $recorder, Differ $differ, ConfigSaveAfter $configSave)
    {
        $this->recorder = $recorder;
        $this->differ = $differ;
        $this->configSave = $configSave;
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
            $old = $this->configSave->isMasked($value, $path)
                ? Differ::HIDDEN
                : $this->differ->cut((string)$value->getOldValue());
            $this->recorder->record(
                $actor,
                'reset',
                'config',
                $path,
                $path,
                [['f' => $path, 'o' => $old, 'n' => self::INHERITED]],
                $this->configSave->getScope($value)
            );
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (config delete): ' . $e->getMessage());
        }
    }
}
