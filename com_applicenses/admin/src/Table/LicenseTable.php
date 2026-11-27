<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Table;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class LicenseTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__applicenses_licenses', 'id', $db);
    }

    public function check(): bool
    {
        $this->status = (string) $this->status === 'revoked' ? 'revoked' : 'active';
        $this->title = (string) ($this->title ?? '');
        $this->product = (string) ($this->product ?? '');
        $this->note = (string) ($this->note ?? '');
        $this->issued_to = trim((string) ($this->issued_to ?? ''));
        $this->app_id = (int) ($this->app_id ?? 0);

        if ($this->app_id <= 0) {
            $this->setError(Text::_('COM_APPLICENSES_ERR_APP_REQUIRED'));

            return false;
        }

        if ((new AppCatalog($this->getDbo()))->get($this->app_id) === null) {
            $this->setError(Text::_('COM_APPLICENSES_ERR_APP'));

            return false;
        }

        if ($this->expires_at === '' || $this->expires_at === '0000-00-00 00:00:00') {
            $this->expires_at = null;
        }

        if (trim((string) $this->license_key) === '') {
            $this->setError(Text::_('COM_APPLICENSES_ERR_KEY'));

            return false;
        }

        return true;
    }
}
