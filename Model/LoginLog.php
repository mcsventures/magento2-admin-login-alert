<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model;

use Magento\Framework\Model\AbstractModel;

class LoginLog extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(ResourceModel\LoginLog::class);
    }
}
