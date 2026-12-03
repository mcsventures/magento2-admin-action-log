<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model;

use Magento\Framework\Model\AbstractModel;

class Log extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(ResourceModel\Log::class);
    }

    /**
     * @return array list of ['f' => field, 'o' => old, 'n' => new]
     */
    public function getChangeList(): array
    {
        $json = (string)$this->getData('changes');
        if ($json === '') {
            return [];
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}
