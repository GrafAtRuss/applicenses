<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Model;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;

class LicensesModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'license_key', 'a.license_key',
                'title', 'a.title',
                'issued_to', 'a.issued_to',
                'product', 'a.product',
                'status', 'a.status',
                'expires_at', 'a.expires_at',
                'serial', 'a.serial',
                'created', 'a.created',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.id', $direction = 'desc'): void
    {
        $app = Factory::getApplication();
        $this->setState('filter.search', $app->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string'));
        $this->setState('filter.status', $app->getUserStateFromRequest($this->context . '.filter.status', 'filter_status', '', 'cmd'));
        $this->setState('filter.app', $app->getUserStateFromRequest($this->context . '.filter.app', 'filter_app', '', 'string'));
        parent::populateState($ordering, $direction);
    }

    protected function getListQuery(): DatabaseQuery
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->select($db->quoteName('p.title', 'app_title'))
            ->select($db->quoteName('p.code', 'app_code'))
            ->from($db->quoteName('#__applicenses_licenses', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__applicenses_apps', 'p')
                . ' ON ' . $db->quoteName('p.id') . ' = ' . $db->quoteName('a.app_id')
            );

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . $db->escape($search, true) . '%';
            $quoted = $db->quote($like, false);
            $query->where('('
                . $db->quoteName('a.license_key') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('a.title') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('a.product') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('a.serial') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('a.issued_to') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('p.title') . ' LIKE ' . $quoted
                . ' OR ' . $db->quoteName('p.code') . ' LIKE ' . $quoted
                . ')');
        }

        $status = (string) $this->getState('filter.status');
        $now = $db->quote(Factory::getDate()->toSql());

        if ($status === 'revoked') {
            $query->where($db->quoteName('a.status') . ' = ' . $db->quote('revoked'));
        } elseif ($status === 'expired') {
            $query->where($db->quoteName('a.status') . ' = ' . $db->quote('active'));
            $query->where($db->quoteName('a.expires_at') . ' IS NOT NULL');
            $query->where($db->quoteName('a.expires_at') . ' < ' . $now);
        } elseif ($status === 'active') {
            $query->where($db->quoteName('a.status') . ' = ' . $db->quote('active'));
            $query->where('(' . $db->quoteName('a.expires_at') . ' IS NULL OR ' . $db->quoteName('a.expires_at') . ' >= ' . $now . ')');
        } elseif ($status === 'bound') {
            $query->where($db->quoteName('a.serial') . ' IS NOT NULL AND ' . $db->quoteName('a.serial') . " <> ''");
        } elseif ($status === 'unbound') {
            $query->where('(' . $db->quoteName('a.serial') . ' IS NULL OR ' . $db->quoteName('a.serial') . " = '')");
        }

        $appCode = AppCatalog::normalize((string) $this->getState('filter.app'));

        if (trim((string) $this->getState('filter.app')) !== '') {
            $query->where($appCode === '' ? '0 = 1' : $db->quoteName('p.code') . ' = ' . $db->quote($appCode));
        }

        $orderCol = (string) $this->getState('list.ordering', 'a.id');
        $orderDir = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $allowed = [
            'a.id' => 'a.id',
            'id' => 'a.id',
            'a.license_key' => 'a.license_key',
            'license_key' => 'a.license_key',
            'a.title' => 'a.title',
            'title' => 'a.title',
            'a.product' => 'a.product',
            'product' => 'a.product',
            'a.status' => 'a.status',
            'status' => 'a.status',
            'a.expires_at' => 'a.expires_at',
            'expires_at' => 'a.expires_at',
            'a.created' => 'a.created',
            'created' => 'a.created',
        ];
        $query->order(($allowed[$orderCol] ?? 'a.id') . ' ' . $orderDir);

        return $query;
    }
}
