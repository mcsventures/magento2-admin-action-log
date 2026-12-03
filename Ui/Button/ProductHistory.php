<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Ui\Button;

class ProductHistory extends HistoryButton
{
    protected function getEntityType(): string
    {
        return 'product';
    }
}
