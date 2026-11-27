<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;

return new class () implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(JVERSION, '5.3.0', '<')) {
            Factory::getApplication()->enqueueMessage('com_applicenses requires Joomla 5.3 or Joomla 6.', 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (\in_array($type, ['install', 'update', 'discover_install'], true)) {
            if (!$this->migrate()) {
                return false;
            }

            echo '<p>' . Text::_('COM_APPLICENSES_POSTFLIGHT') . '</p>';
        }

        return true;
    }

    private function migrate(): bool
    {
        $db = Factory::getDbo();

        try {
            $columns = $db->getTableColumns('#__applicenses_licenses', false);

            if (\is_array($columns) && !isset($columns['issued_to']) && !isset($columns['ISSUED_TO'])) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                    . ' ADD ' . $db->quoteName('issued_to') . " varchar(255) NOT NULL DEFAULT ''"
                )->execute();
            }

            $columns = $db->getTableColumns('#__applicenses_licenses', false);

            if (\is_array($columns) && !isset($columns['app_id']) && !isset($columns['APP_ID'])) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                    . ' ADD ' . $db->quoteName('app_id') . ' int unsigned NOT NULL DEFAULT 0'
                )->execute();
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                    . ' ADD KEY ' . $db->quoteName('idx_applicenses_app') . ' (' . $db->quoteName('app_id') . ')'
                )->execute();
            }

            $db->setQuery(
                'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__applicenses_apps') . ' (
                  `id` int unsigned NOT NULL AUTO_INCREMENT,
                  `title` varchar(255) NOT NULL DEFAULT \'\',
                  `code` varchar(64) NOT NULL,
                  `note` text NULL,
                  `created` datetime NOT NULL,
                  `created_by` int unsigned NOT NULL DEFAULT 0,
                  `modified` datetime NULL DEFAULT NULL,
                  `modified_by` int unsigned NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `idx_applicenses_apps_code` (`code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci'
            )->execute();
        } catch (\Throwable $exception) {
            Factory::getApplication()->enqueueMessage('Applicenses: ' . $exception->getMessage(), 'error');

            return false;
        }

        return true;
    }
};
