<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Model;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\Expiry;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseKeys;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;

class LicenseModel extends AdminModel
{
    public $typeAlias = 'com_applicenses.license';

    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_applicenses.license', 'license', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form instanceof Form) {
            return false;
        }

        return $form;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_applicenses.edit.license.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    public function getTable($name = 'License', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function save($data): bool
    {
        $clear = !empty($data['clear_serial']);
        unset($data['clear_serial'], $data['license_key'], $data['serial'], $data['activated_at'], $data['activation_count'], $data['created'], $data['created_by']);

        if (\array_key_exists('expires_at', $data)) {
            $parsed = Expiry::parse($data['expires_at']);

            if ($parsed === false) {
                $this->setError('COM_APPLICENSES_ERR_EXPIRY');

                return false;
            }

            $data['expires_at'] = $parsed;
        }

        $isNew = empty($data['id']);

        if (!parent::save($data)) {
            return false;
        }

        $id = (int) $this->getState($this->getName() . '.id');
        $manager = new LicenseManager();

        if ($clear && $id > 0) {
            $manager->unbind($id);
        } elseif ($isNew) {
            $manager->note($id, 'issued', 'COM_APPLICENSES_LOG_ISSUED');
        } else {
            $manager->note($id, 'updated', 'COM_APPLICENSES_LOG_UPDATED');
        }

        return true;
    }

    protected function prepareTable($table): void
    {
        $date = Factory::getDate()->toSql();
        $userId = (int) (Factory::getApplication()->getIdentity()->id ?? 0);

        if (empty($table->id)) {
            $table->created = $date;
            $table->created_by = $userId;

            if (trim((string) $table->license_key) === '') {
                $manager = new LicenseManager();

                do {
                    $table->license_key = LicenseKeys::mint();
                } while ($manager->findByKey((string) $table->license_key) !== null);
            }

            if ((string) $table->status !== 'revoked') {
                $table->status = 'active';
            }
        } else {
            $table->modified = $date;
            $table->modified_by = $userId;
        }

        if ($table->expires_at === '' || $table->expires_at === '0000-00-00 00:00:00') {
            $table->expires_at = null;
        }
    }
}
