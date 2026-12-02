<?php
declare(strict_types=1);

namespace Mconnect\AdminLoginAlert\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\AdminLoginAlert\Model\Config;
use Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog\Collection;
use Mconnect\AdminLoginAlert\Model\ResourceModel\LoginLog\CollectionFactory;

class History implements ArgumentInterface
{
    public const PAGE_SIZE = 50;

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

    /**
     * Returns '' (all), '1' (success) or '0' (failed).
     */
    public function getResultFilter(): string
    {
        $value = (string)$this->request->getParam('result', '');
        return in_array($value, ['0', '1'], true) ? $value : '';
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

    public function getPageUrl(int $page, ?string $result = null): string
    {
        $params = ['p' => $page];
        $result = $result === null ? $this->getResultFilter() : $result;
        if ($result !== '') {
            $params['result'] = $result;
        }
        return $this->urlBuilder->getUrl('mconnect_loginalert/history/index', ['_query' => $params]);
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

    private function getBaseCollection(): Collection
    {
        if ($this->collection === null) {
            $collection = $this->collectionFactory->create();
            $filter = $this->getResultFilter();
            if ($filter !== '') {
                $collection->addFieldToFilter('result', (int)$filter);
            }
            $collection->setOrder('created_at', Collection::SORT_ORDER_DESC);
            $collection->addOrder('entity_id', Collection::SORT_ORDER_DESC);
            $this->collection = $collection;
        }
        return $this->collection;
    }
}
