<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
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
            // Install SQL is skipped when the manifest charset is not exactly "utf8",
            // and it is not run again on update. Create the tables here either way.
            $this->executeInstallSql($db);
            $this->ensureLicenseColumns($db);
        } catch (\Throwable $exception) {
            Factory::getApplication()->enqueueMessage('Applicenses: ' . $exception->getMessage(), 'error');

            return false;
        }

        return true;
    }

    private function executeInstallSql($db): void
    {
        $path = JPATH_ADMINISTRATOR . '/components/com_applicenses/sql/install.mysql.utf8.sql';

        if (!is_file($path)) {
            throw new \RuntimeException('SQL file not found: ' . $path);
        }

        $buffer = file_get_contents($path);

        if ($buffer === false || trim($buffer) === '') {
            throw new \RuntimeException('SQL file is empty: ' . $path);
        }

        foreach (Installer::splitSql($buffer) as $query) {
            $query = trim($query);

            if ($query === '') {
                continue;
            }

            $db->setQuery($query)->execute();
        }
    }

    private function ensureLicenseColumns($db): void
    {
        $columns = $db->getTableColumns('#__applicenses_licenses', false);

        if (!\is_array($columns)) {
            return;
        }

        $names = array_change_key_case($columns, CASE_LOWER);

        if (!isset($names['issued_to'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                . ' ADD ' . $db->quoteName('issued_to') . " varchar(255) NOT NULL DEFAULT ''"
            )->execute();
        }

        if (!isset($names['app_id'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                . ' ADD ' . $db->quoteName('app_id') . ' int unsigned NOT NULL DEFAULT 0'
            )->execute();
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName('#__applicenses_licenses')
                . ' ADD KEY ' . $db->quoteName('idx_applicenses_app') . ' (' . $db->quoteName('app_id') . ')'
            )->execute();
        }
    }
};
