<?php

namespace App\Helper\Traits;

use App\Repository\AbstractListRepository;
use Symfony\Component\HttpFoundation\InputBag;

trait ListFilterTrait
{
    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        $default = [...$this->getListRepository()->getDefaultFilter(), 'order' => self::FILTER_ORDER, 'page' => 1, 'search' => ''];
        $filter = $this->requestStack->getSession()->get(self::FILTER_SESSION);

        return $defaultFilter || !$filter || array_diff_key($default, $filter) ? $default : $this->keepPageInRange($filter);
    }

    /**
     * @param InputBag<string> $query
     */
    public function saveFilter(InputBag $query): void
    {
        $filter = [...$this->getListRepository()->readFilter($query), 'page' => max(1, (int) $query->get('page')), 'search' => (string) $query->get('search')];

        if (!$query->get('orderNew')) {
            $filter['order'] = $this->getFilter()['order'];
        }

        foreach ($query->all('orders') as $key => $order) {
            $filter['order'][$key] = strtoupper($order);
        }

        $this->requestStack->getSession()->set(self::FILTER_SESSION, $filter);
    }

    /**
     * @return AbstractListRepository<object>
     */
    abstract private function getListRepository(): AbstractListRepository;

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     */
    abstract private function keepPageInRange(array $filter): array;
}
