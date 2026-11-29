<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * Single place that issues, revokes and checks licenses.
 * Admin UI, the in-process helper, the admin API and the public activation API all call this.
 */
final class LicenseManager
{
    private DatabaseInterface $db;

    public function __construct(?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function issue(array $input, int $userId = 0): array
    {
        $expires = null;

        if (\array_key_exists('expires_at', $input)) {
            $expires = Expiry::parse($input['expires_at']);

            if ($expires === false) {
                return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_EXPIRY');
            }
        }

        $now = $this->now();
        $key = '';

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $candidate = LicenseKeys::mint();

            if ($this->findRowByKey($candidate) === null) {
                $key = $candidate;
                break;
            }
        }

        if ($key === '') {
            return $this->fail('error', 500, 'COM_APPLICENSES_ERR_MINT');
        }

        $title = $this->clip($input['title'] ?? '', 255);
        $product = $this->clip($input['product'] ?? '', 190);
        $note = $this->clip($input['note'] ?? '', 5000);
        $issuedTo = $this->clip($input['issued_to'] ?? '', 255);
        $appId = $this->resolveApp($input);

        if ($appId === false) {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_APP');
        }

        if ($appId === null || $appId === 0) {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_APP_REQUIRED');
        }

        $query = $this->db->getQuery(true)
            ->insert($this->db->quoteName('#__applicenses_licenses'))
            ->columns([
                'license_key', 'title', 'product', 'note', 'issued_to', 'app_id', 'status', 'expires_at',
                'created', 'created_by',
            ])
            ->values(implode(', ', [
                $this->db->quote($key),
                $this->db->quote($title),
                $this->db->quote($product),
                $this->db->quote($note),
                $this->db->quote($issuedTo),
                (int) $appId,
                $this->db->quote('active'),
                $expires === null ? 'NULL' : $this->db->quote($expires),
                $this->db->quote($now),
                (int) $userId,
            ]));

        $this->db->setQuery($query)->execute();
        $id = (int) $this->db->insertid();
        $row = $this->findRow($id);

        $this->log($id, 'issued', 'issued', '', Text::_('COM_APPLICENSES_LOG_ISSUED'), '');

        return $this->ok('issued', 201, 'COM_APPLICENSES_MSG_ISSUED', $row, true);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function update(int $id, array $input, int $userId = 0): array
    {
        $row = $this->findRow($id);

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        $appId = $this->resolveApp($input);

        if ($appId === false) {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_APP');
        }

        if ($appId === 0) {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_APP_REQUIRED');
        }

        $sets = [];

        if (\array_key_exists('title', $input)) {
            $sets[] = $this->db->quoteName('title') . ' = ' . $this->db->quote($this->clip($input['title'], 255));
        }

        if (\array_key_exists('product', $input)) {
            $sets[] = $this->db->quoteName('product') . ' = ' . $this->db->quote($this->clip($input['product'], 190));
        }

        if (\array_key_exists('note', $input)) {
            $sets[] = $this->db->quoteName('note') . ' = ' . $this->db->quote($this->clip($input['note'], 5000));
        }

        if (\array_key_exists('issued_to', $input)) {
            $sets[] = $this->db->quoteName('issued_to') . ' = ' . $this->db->quote($this->clip($input['issued_to'], 255));
        }

        if ($appId !== null) {
            $sets[] = $this->db->quoteName('app_id') . ' = ' . (int) $appId;
        }

        if (\array_key_exists('expires_at', $input)) {
            $expires = Expiry::parse($input['expires_at']);

            if ($expires === false) {
                return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_EXPIRY');
            }

            $sets[] = $this->db->quoteName('expires_at') . ' = ' . ($expires === null ? 'NULL' : $this->db->quote($expires));
        }

        if (\array_key_exists('status', $input)) {
            $status = (string) $input['status'] === 'revoked' ? 'revoked' : 'active';
            $sets[] = $this->db->quoteName('status') . ' = ' . $this->db->quote($status);
        }

        $clear = !empty($input['clear_serial']);

        if ($clear) {
            $sets[] = $this->db->quoteName('serial') . ' = NULL';
            $sets[] = $this->db->quoteName('activated_at') . ' = NULL';
        }

        if ($sets === []) {
            return $this->ok('updated', 200, 'COM_APPLICENSES_MSG_UPDATED', $row, true);
        }

        $sets[] = $this->db->quoteName('modified') . ' = ' . $this->db->quote($this->now());
        $sets[] = $this->db->quoteName('modified_by') . ' = ' . (int) $userId;

        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__applicenses_licenses'))
            ->set($sets)
            ->where($this->db->quoteName('id') . ' = ' . (int) $id);

        $this->db->setQuery($query)->execute();
        $fresh = $this->findRow($id);

        $code = 'updated';
        $messageKey = 'COM_APPLICENSES_MSG_UPDATED';
        $logKey = 'COM_APPLICENSES_LOG_UPDATED';

        if ($clear) {
            $code = 'unbound';
            $messageKey = 'COM_APPLICENSES_MSG_UNBOUND';
            $logKey = 'COM_APPLICENSES_LOG_UNBOUND';
        } elseif (\array_key_exists('status', $input) && (string) $input['status'] === 'revoked') {
            $code = 'revoked';
            $messageKey = 'COM_APPLICENSES_MSG_REVOKED';
            $logKey = 'COM_APPLICENSES_LOG_REVOKED';
        } elseif (\array_key_exists('status', $input) && (string) $row->status === 'revoked') {
            $code = 'restored';
            $messageKey = 'COM_APPLICENSES_MSG_RESTORED';
            $logKey = 'COM_APPLICENSES_LOG_RESTORED';
        }

        $this->log($id, $code, $code, '', Text::_($logKey), '');

        return $this->ok($code, 200, $messageKey, $fresh, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function revoke(int $id, int $userId = 0): array
    {
        return $this->finishState($id, 'revoked', 'COM_APPLICENSES_MSG_REVOKED', 'COM_APPLICENSES_LOG_REVOKED', $userId, 'revoked');
    }

    /**
     * @return array<string, mixed>
     */
    public function restore(int $id, int $userId = 0): array
    {
        return $this->finishState($id, 'active', 'COM_APPLICENSES_MSG_RESTORED', 'COM_APPLICENSES_LOG_RESTORED', $userId, 'restored');
    }

    /**
     * @return array<string, mixed>
     */
    public function unbind(int $id, int $userId = 0): array
    {
        return $this->update($id, ['clear_serial' => true], $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function setExpiry(int $id, mixed $expiresAt, int $userId = 0): array
    {
        return $this->update($id, ['expires_at' => $expiresAt], $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function revokeByKey(string $licenseKey, int $userId = 0): array
    {
        $row = $this->findRowByKey(LicenseKeys::normalize($licenseKey));

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        return $this->revoke((int) $row->id, $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function setExpiryByKey(string $licenseKey, mixed $expiresAt, int $userId = 0): array
    {
        $row = $this->findRowByKey(LicenseKeys::normalize($licenseKey));

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        return $this->setExpiry((int) $row->id, $expiresAt, $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function setIssuedTo(int $id, string $issuedTo, int $userId = 0): array
    {
        return $this->update($id, ['issued_to' => $issuedTo], $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function setIssuedToByKey(string $licenseKey, string $issuedTo, int $userId = 0): array
    {
        $row = $this->findRowByKey(LicenseKeys::normalize($licenseKey));

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        return $this->setIssuedTo((int) $row->id, $issuedTo, $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function assignApp(int $id, mixed $app, int $userId = 0): array
    {
        if ($app === null || $app === '' || $app === 0 || $app === '0') {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ERR_APP_REQUIRED');
        }

        if (\is_int($app)) {
            return $this->update($id, ['app_id' => $app], $userId);
        }

        $code = AppCatalog::normalize((string) $app);

        if ($code !== '' && (new AppCatalog($this->db))->findByCode($code) !== null) {
            return $this->update($id, ['app' => $code], $userId);
        }

        if (preg_match('/^\d+$/', (string) $app)) {
            return $this->update($id, ['app_id' => (int) $app], $userId);
        }

        return $this->update($id, ['app' => (string) $app], $userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function assignAppByKey(string $licenseKey, mixed $app, int $userId = 0): array
    {
        $row = $this->findRowByKey(LicenseKeys::normalize($licenseKey));

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        return $this->assignApp((int) $row->id, $app, $userId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(int $id, bool $admin = true): ?array
    {
        $row = $this->findRow($id);

        if ($row === null) {
            return null;
        }

        return $admin ? $this->toAdmin($row) : $this->toPublic($row, false);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByKey(string $licenseKey, bool $admin = true): ?array
    {
        $row = $this->findRowByKey(LicenseKeys::normalize($licenseKey));

        if ($row === null) {
            return null;
        }

        return $admin ? $this->toAdmin($row) : $this->toPublic($row, false);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, limit: int}
     */
    public function browse(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = (int) ($filters['limit'] ?? 20);
        $limit = min(100, max(1, $limit));
        $offset = ($page - 1) * $limit;

        $where = $this->filters($filters);

        $count = $this->licenseQuery()->clear('select')->select('COUNT(*)');

        foreach ($where as $clause) {
            $count->where($clause);
        }

        $total = (int) $this->db->setQuery($count)->loadResult();

        $query = $this->licenseQuery()->order($this->db->quoteName('a.id') . ' DESC');

        foreach ($where as $clause) {
            $query->where($clause);
        }

        $rows = $this->db->setQuery($query, $offset, $limit)->loadObjectList() ?: [];
        $items = [];

        foreach ($rows as $row) {
            $items[] = $this->toAdmin($row);
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function logFor(int $licenseId, int $limit = 20): array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__applicenses_log'))
            ->where($this->db->quoteName('license_id') . ' = ' . (int) $licenseId)
            ->order($this->db->quoteName('id') . ' DESC');

        $rows = $this->db->setQuery($query, 0, max(1, min(100, $limit)))->loadObjectList() ?: [];
        $items = [];

        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row->id,
                'action' => (string) $row->action,
                'code' => (string) $row->code,
                'serial' => (string) $row->serial,
                'message' => (string) $row->message,
                'ip' => (string) $row->ip,
                'created' => (string) $row->created,
            ];
        }

        return $items;
    }

    public function delete(int $id): bool
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__applicenses_licenses'))
            ->where($this->db->quoteName('id') . ' = ' . (int) $id);
        $this->db->setQuery($query)->execute();

        $log = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__applicenses_log'))
            ->where($this->db->quoteName('license_id') . ' = ' . (int) $id);
        $this->db->setQuery($log)->execute();

        return true;
    }

    public function note(int $licenseId, string $action, string $messageKey): void
    {
        if ($licenseId <= 0) {
            return;
        }

        $this->loadLanguage();
        $this->log($licenseId, $action, $action, '', Text::_($messageKey), '');
    }

    /**
     * A first activation binds the serial only when the key is already linked to an
     * application and its status is active (not revoked, not expired).
     * A later activation checks the key, that same application, the serial and the status.
     *
     * @return array<string, mixed>
     */
    public function activate(string $licenseKey, string $serial, string $ip = '', string $client = '', string $appCode = ''): array
    {
        $this->loadLanguage();

        $key = LicenseKeys::normalize($licenseKey);
        $serial = LicenseKeys::normalizeSerial($serial);
        $ip = substr(preg_replace('/[^0-9a-fA-F:.]+/', '', $ip) ?? '', 0, 45);
        $client = $this->clip($client, 80);
        $givenApp = AppCatalog::normalize($appCode);

        if ($key === '' || $serial === '') {
            return $this->fail('bad_request', 400, 'COM_APPLICENSES_ACTIVATE_ERR_REQUEST', false);
        }

        $row = $this->findRowByKey($key);

        if ($row === null) {
            return $this->fail('invalid_key', 404, 'COM_APPLICENSES_ACTIVATE_ERR_INVALID', false);
        }

        $id = (int) $row->id;

        if ((string) $row->status === 'revoked') {
            $this->log($id, 'rejected', 'revoked', $serial, Text::_('COM_APPLICENSES_ACTIVATE_ERR_REVOKED'), $ip);

            return $this->fail('revoked', 403, 'COM_APPLICENSES_ACTIVATE_ERR_REVOKED', false, $row);
        }

        if (Expiry::isPast($this->nullable($row->expires_at ?? null))) {
            $this->log($id, 'rejected', 'expired', $serial, Text::_('COM_APPLICENSES_ACTIVATE_ERR_EXPIRED'), $ip);

            return $this->fail('expired', 403, 'COM_APPLICENSES_ACTIVATE_ERR_EXPIRED', false, $row);
        }

        $assignedApp = AppCatalog::normalize((string) ($row->app_code ?? ''));

        if ($assignedApp === '') {
            $this->log($id, 'rejected', 'app_required', $serial, Text::_('COM_APPLICENSES_ACTIVATE_ERR_APP_REQUIRED'), $ip);
            $hidden = clone $row;
            $hidden->issued_to = '';

            return $this->fail('app_required', 403, 'COM_APPLICENSES_ACTIVATE_ERR_APP_REQUIRED', false, $hidden);
        }

        if ($givenApp === '' || $givenApp !== $assignedApp) {
            $this->log($id, 'rejected', 'app_mismatch', $serial, Text::_('COM_APPLICENSES_ACTIVATE_ERR_APP'), $ip);
            $hidden = clone $row;
            $hidden->issued_to = '';
            $hidden->app_code = '';
            $hidden->app_title = '';

            return $this->fail('app_mismatch', 403, 'COM_APPLICENSES_ACTIVATE_ERR_APP', false, $hidden);
        }

        $bound = $this->nullable($row->serial ?? null);
        $note = $this->clientNote($client, $givenApp !== '' ? $givenApp : $assignedApp);

        if ($bound === null) {
            $this->db->transactionStart();

            try {
                $query = $this->db->getQuery(true)
                    ->update($this->db->quoteName('#__applicenses_licenses'))
                    ->set($this->db->quoteName('serial') . ' = ' . $this->db->quote($serial))
                    ->set($this->db->quoteName('activated_at') . ' = ' . $this->db->quote($this->now()))
                    ->set($this->db->quoteName('activation_count') . ' = ' . $this->db->quoteName('activation_count') . ' + 1')
                    ->set($this->db->quoteName('last_seen_at') . ' = ' . $this->db->quote($this->now()))
                    ->set($this->db->quoteName('last_ip') . ' = ' . $this->db->quote($ip))
                    ->where($this->db->quoteName('id') . ' = ' . $id)
                    ->where('(' . $this->db->quoteName('serial') . ' IS NULL OR ' . $this->db->quoteName('serial') . " = '')");

                $this->db->setQuery($query)->execute();
                $affected = (int) $this->db->getAffectedRows();
                $this->db->transactionCommit();
            } catch (\Throwable $exception) {
                $this->db->transactionRollback();

                throw $exception;
            }

            $row = $this->findRow($id);

            if ($affected > 0) {
                $this->log($id, 'activated', 'activated', $serial, $note, $ip);

                return $this->ok('activated', 200, 'COM_APPLICENSES_ACTIVATE_OK_BOUND', $row, false, true);
            }

            $bound = $row ? $this->nullable($row->serial ?? null) : null;
        }

        if ($row === null) {
            return $this->fail('invalid_key', 404, 'COM_APPLICENSES_ACTIVATE_ERR_INVALID', false);
        }

        if ($bound === null || !hash_equals($bound, $serial)) {
            $this->log($id, 'rejected', 'serial_mismatch', $serial, Text::_('COM_APPLICENSES_ACTIVATE_ERR_MISMATCH'), $ip);

            return $this->fail('serial_mismatch', 409, 'COM_APPLICENSES_ACTIVATE_ERR_MISMATCH', false, $row);
        }

        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__applicenses_licenses'))
            ->set($this->db->quoteName('activation_count') . ' = ' . $this->db->quoteName('activation_count') . ' + 1')
            ->set($this->db->quoteName('last_seen_at') . ' = ' . $this->db->quote($this->now()))
            ->set($this->db->quoteName('last_ip') . ' = ' . $this->db->quote($ip))
            ->where($this->db->quoteName('id') . ' = ' . $id);

        $this->db->setQuery($query)->execute();
        $row = $this->findRow($id);
        $this->log($id, 'checked', 'valid', $serial, $note, $ip);

        return $this->ok('valid', 200, 'COM_APPLICENSES_ACTIVATE_OK_VALID', $row, false, false);
    }

    /**
     * @return array<string, mixed>
     */
    private function finishState(int $id, string $status, string $messageKey, string $logKey, int $userId, string $code = ''): array
    {
        $row = $this->findRow($id);

        if ($row === null) {
            return $this->fail('not_found', 404, 'COM_APPLICENSES_ERR_NOT_FOUND');
        }

        $code = $code !== '' ? $code : $status;
        $now = $this->now();

        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__applicenses_licenses'))
            ->set($this->db->quoteName('status') . ' = ' . $this->db->quote($status))
            ->set($this->db->quoteName('modified') . ' = ' . $this->db->quote($now))
            ->set($this->db->quoteName('modified_by') . ' = ' . (int) $userId)
            ->where($this->db->quoteName('id') . ' = ' . (int) $id);

        $this->db->setQuery($query)->execute();
        $row = $this->findRow($id);
        $this->log($id, $code, $code, '', Text::_($logKey), '');

        return $this->ok($code, 200, $messageKey, $row, true);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, string>
     */
    private function filters(array $filters): array
    {
        $where = [];
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $like = '%' . $this->db->escape($search, true) . '%';
            $quoted = $this->db->quote($like, false);
            $where[] = '('
                . $this->db->quoteName('a.license_key') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('a.title') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('a.product') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('a.serial') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('a.issued_to') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('p.title') . ' LIKE ' . $quoted
                . ' OR ' . $this->db->quoteName('p.code') . ' LIKE ' . $quoted
                . ')';
        }

        $status = (string) ($filters['status'] ?? '');
        $now = $this->db->quote($this->now());

        if ($status === 'revoked') {
            $where[] = $this->db->quoteName('a.status') . ' = ' . $this->db->quote('revoked');
        } elseif ($status === 'expired') {
            $where[] = $this->db->quoteName('a.status') . ' = ' . $this->db->quote('active');
            $where[] = $this->db->quoteName('a.expires_at') . ' IS NOT NULL';
            $where[] = $this->db->quoteName('a.expires_at') . ' < ' . $now;
        } elseif ($status === 'active') {
            $where[] = $this->db->quoteName('a.status') . ' = ' . $this->db->quote('active');
            $where[] = '(' . $this->db->quoteName('a.expires_at') . ' IS NULL OR ' . $this->db->quoteName('a.expires_at') . ' >= ' . $now . ')';
        } elseif ($status === 'bound') {
            $where[] = $this->db->quoteName('a.serial') . ' IS NOT NULL';
            $where[] = $this->db->quoteName('a.serial') . " <> ''";
        } elseif ($status === 'unbound') {
            $where[] = '(' . $this->db->quoteName('a.serial') . ' IS NULL OR ' . $this->db->quoteName('a.serial') . " = '')";
        }

        $product = trim((string) ($filters['product'] ?? ''));

        if ($product !== '') {
            $where[] = $this->db->quoteName('a.product') . ' = ' . $this->db->quote($this->clip($product, 190));
        }

        $app = trim((string) ($filters['app'] ?? ''));

        if ($app !== '') {
            $code = AppCatalog::normalize($app);
            $where[] = $code === ''
                ? '0 = 1'
                : $this->db->quoteName('p.code') . ' = ' . $this->db->quote($code);
        }

        return $where;
    }

    private function findRow(int $id): ?object
    {
        $query = $this->licenseQuery()
            ->where($this->db->quoteName('a.id') . ' = ' . (int) $id);

        $row = $this->db->setQuery($query)->loadObject();

        return $row ?: null;
    }

    private function findRowByKey(string $key): ?object
    {
        if ($key === '') {
            return null;
        }

        $query = $this->licenseQuery()
            ->where($this->db->quoteName('a.license_key') . ' = ' . $this->db->quote($key));

        $row = $this->db->setQuery($query)->loadObject();

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    private function toAdmin(object $row): array
    {
        $expires = $this->nullable($row->expires_at ?? null);
        $serial = $this->nullable($row->serial ?? null);

        return [
            'id' => (int) $row->id,
            'license_key' => (string) $row->license_key,
            'title' => (string) ($row->title ?? ''),
            'product' => (string) ($row->product ?? ''),
            'note' => (string) ($row->note ?? ''),
            'issued_to' => (string) ($row->issued_to ?? ''),
            'app_id' => (int) ($row->app_id ?? 0),
            'app' => (string) ($row->app_code ?? ''),
            'app_title' => (string) ($row->app_title ?? ''),
            'status' => (string) $row->status === 'revoked' ? 'revoked' : 'active',
            'expires_at' => $expires,
            'expired' => Expiry::isPast($expires),
            'serial' => $serial,
            'serial_bound' => $serial !== null,
            'activated_at' => $this->nullable($row->activated_at ?? null),
            'activation_count' => (int) ($row->activation_count ?? 0),
            'last_seen_at' => $this->nullable($row->last_seen_at ?? null),
            'last_ip' => (string) ($row->last_ip ?? ''),
            'created' => (string) ($row->created ?? ''),
            'modified' => $this->nullable($row->modified ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toPublic(object $row, bool $first): array
    {
        $expires = $this->nullable($row->expires_at ?? null);
        $serial = $this->nullable($row->serial ?? null);

        return [
            'product' => (string) ($row->product ?? ''),
            'title' => (string) ($row->title ?? ''),
            'issued_to' => (string) ($row->issued_to ?? ''),
            'app' => (string) ($row->app_code ?? ''),
            'app_title' => (string) ($row->app_title ?? ''),
            'status' => (string) $row->status === 'revoked' ? 'revoked' : 'active',
            'expires_at' => $expires,
            'expired' => Expiry::isPast($expires),
            'serial_bound' => $serial !== null,
            'activated_at' => $this->nullable($row->activated_at ?? null),
            'first_activation' => $first,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ok(string $code, int $http, string $messageKey, ?object $row, bool $admin, bool $first = false): array
    {
        $this->loadLanguage();

        $payload = [
            'ok' => true,
            'code' => $code,
            'http' => $http,
            'message' => Text::_($messageKey),
            'license' => $row ? ($admin ? $this->toAdmin($row) : $this->toPublic($row, $first)) : null,
        ];

        if (!$admin) {
            $payload = $this->withClientExpiry($payload);
            $serial = $row ? ($this->nullable($row->serial ?? null) ?? '') : '';
            $app = $row ? (string) ($row->app_code ?? '') : '';
            $expires = $row ? $this->nullable($row->expires_at ?? null) : null;
            $payload['secret'] = $row && $serial !== ''
                ? ActivationSeal::seal((string) $row->license_key, $serial, $app, $expires)
                : null;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function fail(string $code, int $http, string $messageKey, bool $admin = true, ?object $row = null): array
    {
        $this->loadLanguage();
        $payload = [
            'ok' => false,
            'code' => $code,
            'http' => $http,
            'message' => Text::_($messageKey),
            'license' => null,
        ];

        if ($row !== null && !$admin) {
            $payload['license'] = $this->toPublic($row, false);
        }

        if (!$admin) {
            $payload = $this->withClientExpiry($payload);
            $payload['secret'] = null;
        }

        return $payload;
    }

    /**
     * Application-facing fields: who the key was issued to, and when it expires.
     * `expires_at` is UTC `Y-m-d H:i:s`, or null when the key does not expire.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function withClientExpiry(array $payload): array
    {
        $license = \is_array($payload['license'] ?? null) ? $payload['license'] : null;
        $payload['issued_to'] = (string) ($license['issued_to'] ?? '');
        $payload['expires_at'] = $license['expires_at'] ?? null;
        $payload['expired'] = (bool) ($license['expired'] ?? false);

        return $payload;
    }

    private function log(int $licenseId, string $action, string $code, string $serial, string $message, string $ip): void
    {
        $query = $this->db->getQuery(true)
            ->insert($this->db->quoteName('#__applicenses_log'))
            ->columns(['license_id', 'action', 'code', 'serial', 'message', 'ip', 'created'])
            ->values(implode(', ', [
                (int) $licenseId,
                $this->db->quote($this->clip($action, 32)),
                $this->db->quote($this->clip($code, 32)),
                $this->db->quote($this->clip($serial, 190)),
                $this->db->quote($this->clip($message, 500)),
                $this->db->quote($this->clip($ip, 45)),
                $this->db->quote($this->now()),
            ]));

        $this->db->setQuery($query)->execute();
    }

    private function now(): string
    {
        return Factory::getDate()->toSql();
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return $value;
    }

    private function clip(mixed $value, int $max): string
    {
        $value = trim((string) $value);

        if (\strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, $max);
    }

    private function clientNote(string $client, string $appCode = ''): string
    {
        $parts = [];

        if ($appCode !== '') {
            $parts[] = $appCode;
        }

        if ($client !== '') {
            $parts[] = $client;
        }

        return $this->clip(implode(' · ', $parts), 500);
    }

    /**
     * null when the caller did not mention an application, false when the reference is unknown.
     */
    private function resolveApp(array $input): int|false|null
    {
        $codeKey = null;

        foreach (['app', 'app_code'] as $key) {
            if (\array_key_exists($key, $input)) {
                $codeKey = $key;
                break;
            }
        }

        $hasId = \array_key_exists('app_id', $input);

        if ($codeKey === null && !$hasId) {
            return null;
        }

        $catalog = new AppCatalog($this->db);

        if ($codeKey !== null) {
            $raw = $input[$codeKey];

            if ($raw === null || trim((string) $raw) === '' || $raw === 0 || $raw === '0') {
                return 0;
            }

            $code = AppCatalog::normalize((string) $raw);

            if ($code === '') {
                return false;
            }

            $app = $catalog->findByCode($code);

            return $app ? (int) $app['id'] : false;
        }

        $id = (int) $input['app_id'];

        if ($id <= 0) {
            return 0;
        }

        return $catalog->get($id) ? $id : false;
    }

    private function licenseQuery(): \Joomla\Database\QueryInterface
    {
        return $this->db->getQuery(true)
            ->select('a.*')
            ->select($this->db->quoteName('p.title', 'app_title'))
            ->select($this->db->quoteName('p.code', 'app_code'))
            ->from($this->db->quoteName('#__applicenses_licenses', 'a'))
            ->join(
                'LEFT',
                $this->db->quoteName('#__applicenses_apps', 'p')
                . ' ON ' . $this->db->quoteName('p.id') . ' = ' . $this->db->quoteName('a.app_id')
            );
    }

    private function loadLanguage(): void
    {
        $lang = Factory::getApplication()->getLanguage();
        $lang->load('com_applicenses', JPATH_SITE);
        $lang->load('com_applicenses', JPATH_ADMINISTRATOR);
    }
}
