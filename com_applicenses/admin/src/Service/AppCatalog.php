<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * Directory of applications a key can be assigned to.
 * `title` is the name shown to people, `code` is what the application sends.
 */
final class AppCatalog
{
    private DatabaseInterface $db;

    public function __construct(?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);
    }

    public static function normalize(string $code): string
    {
        $code = strtolower(trim($code));

        if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $code)) {
            return '';
        }

        return $code;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        $query = $this->db->getQuery(true)
            ->select('a.*')
            ->select(
                '(SELECT COUNT(*) FROM ' . $this->db->quoteName('#__applicenses_licenses')
                . ' AS l WHERE l.app_id = a.id) AS key_count'
            )
            ->from($this->db->quoteName('#__applicenses_apps', 'a'))
            ->order($this->db->quoteName('a.title') . ' ASC');

        $rows = $this->db->setQuery($query)->loadObjectList() ?: [];
        $items = [];

        foreach ($rows as $row) {
            $items[] = $this->toArray($row);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__applicenses_apps'))
            ->where($this->db->quoteName('id') . ' = ' . (int) $id);

        $row = $this->db->setQuery($query)->loadObject();

        return $row ? $this->toArray($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $code = self::normalize($code);

        if ($code === '') {
            return null;
        }

        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__applicenses_apps'))
            ->where($this->db->quoteName('code') . ' = ' . $this->db->quote($code));

        $row = $this->db->setQuery($query)->loadObject();

        return $row ? $this->toArray($row) : null;
    }

    /**
     * Language constant when the pair cannot be stored, otherwise null.
     */
    public function reject(string $title, string $code, int $id): ?string
    {
        if (trim($title) === '') {
            return 'COM_APPLICENSES_ERR_APP_TITLE';
        }

        if (self::normalize($code) === '') {
            return 'COM_APPLICENSES_ERR_APP_CODE';
        }

        $existing = $this->findByCode($code);

        if ($existing !== null && (int) $existing['id'] !== $id) {
            return 'COM_APPLICENSES_ERR_APP_EXISTS';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function save(array $input, int $userId = 0): array
    {
        $this->loadLanguage();
        $id = (int) ($input['id'] ?? 0);
        $isNew = $id <= 0;
        $title = $this->clip($input['title'] ?? '', 255);
        $rawCode = (string) ($input['code'] ?? '');
        $code = self::normalize($rawCode);
        $note = $this->clip($input['note'] ?? '', 5000);
        $reason = $this->reject($title, $rawCode, $id);

        if ($reason !== null) {
            $codeName = $reason === 'COM_APPLICENSES_ERR_APP_EXISTS' ? 'app_exists' : 'bad_request';

            return $this->fail($codeName, 400, $reason);
        }

        if (!$isNew && $this->get($id) === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_APP');
        }

        $now = Factory::getDate()->toSql();

        if ($isNew) {
            $query = $this->db->getQuery(true)
                ->insert($this->db->quoteName('#__applicenses_apps'))
                ->columns(['title', 'code', 'note', 'created', 'created_by'])
                ->values(implode(', ', [
                    $this->db->quote($title),
                    $this->db->quote($code),
                    $this->db->quote($note),
                    $this->db->quote($now),
                    (int) $userId,
                ]));
            $this->db->setQuery($query)->execute();
            $id = (int) $this->db->insertid();
        } else {
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__applicenses_apps'))
                ->set($this->db->quoteName('title') . ' = ' . $this->db->quote($title))
                ->set($this->db->quoteName('code') . ' = ' . $this->db->quote($code))
                ->set($this->db->quoteName('note') . ' = ' . $this->db->quote($note))
                ->set($this->db->quoteName('modified') . ' = ' . $this->db->quote($now))
                ->set($this->db->quoteName('modified_by') . ' = ' . (int) $userId)
                ->where($this->db->quoteName('id') . ' = ' . $id);
            $this->db->setQuery($query)->execute();
        }

        return [
            'ok' => true,
            'code' => 'saved',
            'http' => $isNew ? 201 : 200,
            'message' => Text::_('COM_APPLICENSES_MSG_APP_SAVED'),
            'app' => $this->get($id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $id): array
    {
        $this->loadLanguage();

        if ($this->get($id) === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_APP');
        }

        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__applicenses_licenses'))
            ->where($this->db->quoteName('app_id') . ' = ' . (int) $id);
        $used = (int) $this->db->setQuery($query)->loadResult();

        if ($used > 0) {
            return $this->fail('app_in_use', 409, 'COM_APPLICENSES_ERR_APP_IN_USE');
        }

        $delete = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__applicenses_apps'))
            ->where($this->db->quoteName('id') . ' = ' . (int) $id);
        $this->db->setQuery($delete)->execute();

        return [
            'ok' => true,
            'code' => 'deleted',
            'http' => 200,
            'message' => Text::_('COM_APPLICENSES_MSG_APP_DELETED'),
            'app' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'title' => (string) ($row->title ?? ''),
            'code' => (string) ($row->code ?? ''),
            'note' => (string) ($row->note ?? ''),
            'key_count' => (int) ($row->key_count ?? 0),
            'created' => (string) ($row->created ?? ''),
            'modified' => isset($row->modified) && $row->modified ? (string) $row->modified : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fail(string $code, int $http, string $messageKey): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'http' => $http,
            'message' => Text::_($messageKey),
            'app' => null,
        ];
    }

    private function clip(mixed $value, int $max): string
    {
        $value = trim((string) $value);

        if (\strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, $max);
    }

    private function loadLanguage(): void
    {
        $lang = Factory::getApplication()->getLanguage();
        $lang->load('com_applicenses', JPATH_ADMINISTRATOR);
        $lang->load('com_applicenses', JPATH_SITE);
    }
}
