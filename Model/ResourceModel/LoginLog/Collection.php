<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Mconnect\AdminLoginAlert\Model\LoginLog;
use Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog as LoginLogResource;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'entity_id';

    protected function _construct()
    {
        $this->_init(LoginLog::class, LoginLogResource::class);
    }
}
