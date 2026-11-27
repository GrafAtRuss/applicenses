<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;

class AppsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'code', 'a.code',
                'created', 'a.created',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.title', $direction = 'asc'): void
    {
        $app = Factory::getApplication();
        $this->setState('filter.search', $app->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string'));
        parent::populateState($ordering, $direction);
    }

    protected function getListQuery(): DatabaseQuery
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->select(
                '(SELECT COUNT(*) FROM ' . $db->quoteName('#__applicenses_licenses')
                . ' AS l WHERE l.app_id = a.id) AS key_count'
            )
            ->from($db->quoteName('#__applicenses_apps', 'a'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . $db->escape($search, true) . '%';
            $quoted = $db->quote($like, false);
            $query->where('('
                . $db->quoteName('a.title') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('a.code') . ' LIKE ' . $quoted
                . ')');
        }

        $orderCol = (string) $this->getState('list.ordering', 'a.title');
        $orderDir = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $allowed = [
            'a.id' => 'a.id',
            'id' => 'a.id',
            'a.title' => 'a.title',
            'title' => 'a.title',
            'a.code' => 'a.code',
            'code' => 'a.code',
            'a.created' => 'a.created',
            'created' => 'a.created',
        ];
        $query->order(($allowed[$orderCol] ?? 'a.title') . ' ' . $orderDir);

        return $query;
    }
}
