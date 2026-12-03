<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Ui\Button;

class CustomerHistory extends HistoryButton
{
    protected function getEntityType(): string
    {
        return 'customer';
    }
}
