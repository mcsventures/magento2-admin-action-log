<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model;

use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Mconnect\AdminActionLog\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Writes log rows. One INSERT per recorded save; mass actions are buffered and written once at the end of the request.
 */
class Recorder
{
    private const BULK_IDS = 50;

    /** @var Config */
    private $config;

    /** @var LogResource */
    private $resource;

    /** @var AuthSession */
    private $authSession;

    /** @var RequestInterface */
    private $request;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var LoggerInterface */
    private $logger;

    /** @var array */
    private $bulk = [];

    /** @var array<int, array> */
    private $pending = [];

    public function __construct(
        Config $config,
        LogResource $resource,
        AuthSession $authSession,
        RequestInterface $request,
        RemoteAddress $remoteAddress,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->authSession = $authSession;
        $this->request = $request;
        $this->remoteAddress = $remoteAddress;
        $this->logger = $logger;
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Signed-in admin as ['id' => int, 'username' => string], or null when there is none.
     */
    public function getActor(): ?array
    {
        try {
            if (!$this->authSession->isLoggedIn()) {
                return null;
            }
            $user = $this->authSession->getUser();
            if (!$user || !$user->getId()) {
                return null;
            }
            return ['id' => (int)$user->getId(), 'username' => (string)$user->getUserName()];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Remember state of an object between its save_before and save_after events.
     */
    public function setPending(object $object, array $state): void
    {
        $this->pending[spl_object_id($object)] = $state;
    }

    public function takePending(object $object): ?array
    {
        $key = spl_object_id($object);
        if (!isset($this->pending[$key])) {
            return null;
        }
        $state = $this->pending[$key];
        unset($this->pending[$key]);
        return $state;
    }

    public function getRequestAction(): string
    {
        try {
            if (method_exists($this->request, 'getFullActionName')) {
                return substr((string)$this->request->getFullActionName(), 0, 255);
            }
        } catch (\Throwable $e) {
            return '';
        }
        return '';
    }

    public function isBulkRequest(): bool
    {
        try {
            $action = (string)$this->request->getActionName();
        } catch (\Throwable $e) {
            return false;
        }
        return stripos($action, 'mass') === 0;
    }

    /**
     * @param array $actor from getActor()
     * @param array $changes list of ['f', 'o', 'n']
     */
    public function record(
        array $actor,
        string $action,
        string $entityType,
        string $entityId,
        string $label,
        array $changes,
        string $scope = ''
    ): void {
        try {
            if ($this->isBulkRequest() && !$this->config->logBulkRows()) {
                $this->addToBulk($actor, $action, $entityType, $entityId);
                return;
            }
            $this->insert($actor, $action, $entityType, $entityId, $label, $changes, $scope);
        } catch (\Throwable $e) {
            $this->logger->error('Admin action log write failed: ' . $e->getMessage(), [
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ]);
        }
    }

    /**
     * Writes one row immediately, bypassing mass-action buffering.
     */
    public function insert(
        array $actor,
        string $action,
        string $entityType,
        string $entityId,
        string $label,
        array $changes,
        string $scope = ''
    ): void {
        $json = $changes ? json_encode(
            $changes,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
        ) : null;
        $this->resource->addRecord([
            'created_at' => gmdate('Y-m-d H:i:s'),
            'user_id' => $actor['id'],
            'username' => substr($actor['username'], 0, 255),
            'ip' => substr($this->getIp(), 0, 45),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $this->cut($entityId, 255),
            'entity_label' => $this->cut($label, 255),
            'scope' => $this->cut($scope, 64),
            'request_action' => $this->getRequestAction(),
            'change_count' => min(65535, count($changes)),
            'changes' => $json === false ? null : $json,
        ]);
    }

    /**
     * Writes the buffered mass-action summary rows. Called on controller_action_postdispatch.
     */
    public function flushBulk(): void
    {
        if (!$this->bulk) {
            return;
        }
        $bulk = $this->bulk;
        $this->bulk = [];
        foreach ($bulk as $row) {
            try {
                $changes = [
                    ['f' => 'action', 'o' => '', 'n' => $row['action']],
                    ['f' => 'records', 'o' => '', 'n' => (string)$row['count']],
                    ['f' => 'ids', 'o' => '', 'n' => implode(',', $row['ids'])
                        . ($row['count'] > count($row['ids']) ? ' (first ' . self::BULK_IDS . ')' : '')],
                ];
                $this->insert(
                    $row['actor'],
                    'mass',
                    $row['type'],
                    '',
                    $row['count'] . ' record(s): ' . $row['action'],
                    $changes
                );
            } catch (\Throwable $e) {
                $this->logger->error('Admin action log summary write failed: ' . $e->getMessage());
            }
        }
    }

    private function addToBulk(array $actor, string $action, string $entityType, string $entityId): void
    {
        $key = $entityType . '|' . $action;
        if (!isset($this->bulk[$key])) {
            $this->bulk[$key] = [
                'actor' => $actor,
                'type' => $entityType,
                'action' => $action,
                'count' => 0,
                'ids' => [],
            ];
        }
        $this->bulk[$key]['count']++;
        if (count($this->bulk[$key]['ids']) < self::BULK_IDS && $entityId !== '') {
            $this->bulk[$key]['ids'][] = $entityId;
        }
    }

    private function getIp(): string
    {
        try {
            return (string)$this->remoteAddress->getRemoteAddress();
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function cut(string $value, int $length): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $length, 'UTF-8');
        }
        return substr($value, 0, $length);
    }
}
