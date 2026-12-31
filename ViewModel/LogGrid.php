<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\AdminActionLog\Model\Config;
use Mconnect\AdminActionLog\Model\EntityMap;
use Mconnect\AdminActionLog\Model\Log;
use Mconnect\AdminActionLog\Model\ResourceModel\Log\Collection;
use Mconnect\AdminActionLog\Model\ResourceModel\Log\CollectionFactory;

class LogGrid implements ArgumentInterface
{
    public const PAGE_SIZE = 50;
    public const ROUTE = 'mconnect_actionlog/log/index';

    /** @var CollectionFactory */
    private $collectionFactory;

    /** @var RequestInterface */
    private $request;

    /** @var UrlInterface */
    private $urlBuilder;

    /** @var TimezoneInterface */
    private $timezone;

    /** @var Config */
    private $config;

    /** @var Collection|null */
    private $collection;

    /** @var array|null */
    private $filters;

    public function __construct(
        CollectionFactory $collectionFactory,
        RequestInterface $request,
        UrlInterface $urlBuilder,
        TimezoneInterface $timezone,
        Config $config
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->request = $request;
        $this->urlBuilder = $urlBuilder;
        $this->timezone = $timezone;
        $this->config = $config;
    }

    public function isModuleEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function getTypeOptions(): array
    {
        return EntityMap::TYPE_LABELS;
    }

    public function getActionOptions(): array
    {
        return EntityMap::ACTION_LABELS;
    }

    public function getTypeLabel(string $type): string
    {
        return EntityMap::TYPE_LABELS[$type] ?? $type;
    }

    public function getActionLabel(string $action): string
    {
        return EntityMap::ACTION_LABELS[$action] ?? $action;
    }

    /**
     * Cleaned filter values from the query string.
     */
    public function getFilters(): array
    {
        if ($this->filters === null) {
            $type = (string)$this->request->getParam('entity_type', '');
            $action = (string)$this->request->getParam('log_action', '');
            $this->filters = [
                'username' => mb_substr(trim((string)$this->request->getParam('username', '')), 0, 255, 'UTF-8'),
                'entity_type' => isset(EntityMap::TYPE_LABELS[$type]) ? $type : '',
                'entity_id' => mb_substr(trim((string)$this->request->getParam('entity_id', '')), 0, 255, 'UTF-8'),
                'log_action' => isset(EntityMap::ACTION_LABELS[$action]) ? $action : '',
                'from' => $this->cleanDate((string)$this->request->getParam('from', '')),
                'to' => $this->cleanDate((string)$this->request->getParam('to', '')),
            ];
        }
        return $this->filters;
    }

    public function hasFilters(): bool
    {
        return (bool)array_filter($this->getFilters(), static function ($v) {
            return $v !== '';
        });
    }

    public function getCurrentPage(): int
    {
        $page = (int)$this->request->getParam('p', 1);
        $last = $this->getLastPage();
        if ($page < 1) {
            return 1;
        }
        return $page > $last ? $last : $page;
    }

    public function getTotal(): int
    {
        return (int)$this->getBaseCollection()->getSize();
    }

    public function getLastPage(): int
    {
        return max(1, (int)ceil($this->getTotal() / self::PAGE_SIZE));
    }

    public function getRows(): Collection
    {
        $collection = $this->getBaseCollection();
        $collection->setPageSize(self::PAGE_SIZE);
        $collection->setCurPage($this->getCurrentPage());
        return $collection;
    }

    public function getFormUrl(): string
    {
        return $this->urlBuilder->getUrl(self::ROUTE);
    }

    public function getResetUrl(): string
    {
        return $this->urlBuilder->getUrl(self::ROUTE);
    }

    public function getPageUrl(int $page): string
    {
        $params = array_filter($this->getFilters(), static function ($v) {
            return $v !== '';
        });
        $params['p'] = $page;
        return $this->urlBuilder->getUrl(self::ROUTE, ['_query' => $params]);
    }

    public function getViewUrl(Log $row): string
    {
        return $this->urlBuilder->getUrl('mconnect_actionlog/log/view', ['id' => (int)$row->getId()]);
    }

    /**
     * Short text for the grid: up to three changed field names.
     */
    public function getChangeSummary(Log $row): string
    {
        $fields = [];
        foreach ($row->getChangeList() as $change) {
            if (isset($change['f'])) {
                $fields[] = (string)$change['f'];
            }
            if (count($fields) >= 3) {
                break;
            }
        }
        $count = (int)$row->getData('change_count');
        if (!$fields) {
            return $count ? (string)$count : '';
        }
        $text = implode(', ', $fields);
        return $count > count($fields) ? $text . ' (+' . ($count - count($fields)) . ')' : $text;
    }

    public function formatDate(?string $createdAtUtc): string
    {
        if (!$createdAtUtc) {
            return '';
        }
        try {
            return (string)$this->timezone->formatDateTime(
                new \DateTime($createdAtUtc, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
        } catch (\Throwable $e) {
            return $createdAtUtc . ' UTC';
        }
    }

    private function cleanDate(string $value): string
    {
        $value = trim($value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    private function toUtc(string $localDateTime): string
    {
        try {
            return (string)$this->timezone->convertConfigTimeToUtc($localDateTime);
        } catch (\Throwable $e) {
            return $localDateTime;
        }
    }

    private function getBaseCollection(): Collection
    {
        if ($this->collection === null) {
            $f = $this->getFilters();
            $collection = $this->collectionFactory->create();
            if ($f['username'] !== '') {
                $collection->addFieldToFilter('username', ['like' => addcslashes($f['username'], '%_\\') . '%']);
            }
            if ($f['entity_type'] !== '') {
                $collection->addFieldToFilter('entity_type', $f['entity_type']);
            }
            if ($f['entity_id'] !== '') {
                $collection->addFieldToFilter('entity_id', $f['entity_id']);
            }
            if ($f['log_action'] !== '') {
                $collection->addFieldToFilter('action', $f['log_action']);
            }
            if ($f['from'] !== '') {
                $collection->addFieldToFilter('created_at', ['gteq' => $this->toUtc($f['from'] . ' 00:00:00')]);
            }
            if ($f['to'] !== '') {
                $collection->addFieldToFilter('created_at', ['lteq' => $this->toUtc($f['to'] . ' 23:59:59')]);
            }
            $collection->setOrder('log_id', Collection::SORT_ORDER_DESC);
            $this->collection = $collection;
        }
        return $this->collection;
    }
}
