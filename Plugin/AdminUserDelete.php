<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Plugin;

use Magento\Framework\Model\AbstractModel;
use Magento\User\Model\ResourceModel\User as UserResource;
use Mconnect\AdminActionLog\Model\Recorder;

/**
 * Core deletes admin users with direct SQL in the resource model, so admin_user_delete_after never fires.
 * This plugin writes the delete row instead.
 */
class AdminUserDelete
{
    /** @var Recorder */
    private $recorder;

    public function __construct(Recorder $recorder)
    {
        $this->recorder = $recorder;
    }

    /**
     * @param UserResource $subject
     * @param mixed $result
     * @param AbstractModel $user
     * @return mixed
     */
    public function afterDelete(UserResource $subject, $result, AbstractModel $user)
    {
        try {
            if ($result !== true || !$this->recorder->getConfig()->isGroupEnabled('admin_users')) {
                return $result;
            }
            $actor = $this->recorder->getActor();
            if ($actor === null) {
                return $result;
            }
            $username = $user->getData('username');
            $this->recorder->record(
                $actor,
                'delete',
                'admin_user',
                (string)$user->getId(),
                is_scalar($username) ? (string)$username : '',
                []
            );
        } catch (\Throwable $e) {
            $this->recorder->getLogger()->error('Admin action log (admin user delete): ' . $e->getMessage());
        }
        return $result;
    }
}
