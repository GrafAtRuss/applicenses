<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Table;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class AppTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__applicenses_apps', 'id', $db);
    }

    public function check(): bool
    {
        $this->title = trim((string) ($this->title ?? ''));
        $this->note = (string) ($this->note ?? '');
        $reason = (new AppCatalog($this->getDbo()))->reject((string) $this->title, (string) $this->code, (int) $this->id);

        if ($reason !== null) {
            $this->setError(Text::_($reason));

            return false;
        }

        $this->code = AppCatalog::normalize((string) $this->code);

        return true;
    }
}
