<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Model;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;

class AppModel extends AdminModel
{
    public $typeAlias = 'com_applicenses.app';

    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_applicenses.app', 'app', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form instanceof Form) {
            return false;
        }

        return $form;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_applicenses.edit.app.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    public function getTable($name = 'App', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function save($data): bool
    {
        $userId = (int) (Factory::getApplication()->getIdentity()->id ?? 0);
        $result = (new AppCatalog())->save(\is_array($data) ? $data : [], $userId);

        if (empty($result['ok'])) {
            $this->setError((string) ($result['message'] ?? 'COM_APPLICENSES_ERR_APP'));

            return false;
        }

        $this->setState($this->getName() . '.id', (int) ($result['app']['id'] ?? 0));

        return true;
    }

    public function delete(&$pks): bool
    {
        $catalog = new AppCatalog();

        foreach ((array) $pks as $pk) {
            $result = $catalog->delete((int) $pk);

            if (empty($result['ok'])) {
                $this->setError((string) ($result['message'] ?? 'COM_APPLICENSES_ERR_APP'));

                return false;
            }
        }

        return true;
    }
}
