<?php

/**
 * Example: another extension on the same Joomla calls com_applicenses in-process.
 * This file is not installed; copy the calls into your component, plugin or console command.
 */

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Helper\LicenseApi;

$app = LicenseApi::saveApp([
    'title' => 'Кафедра',
    'code' => 'kafedra',
    'note' => 'ТВ в соборе',
]);

$issued = LicenseApi::issue([
    'issued_to' => 'Приход Непорочного Зачатия',
    'app' => 'kafedra',
    'note' => 'Заказ 1042',
    'expires_at' => '2027-12-31 23:59:59', // UTC. null or omit = no expiry.
]);

if (empty($issued['ok'])) {
    throw new RuntimeException($issued['message'] ?? 'issue failed');
}

$id = (int) $issued['license']['id'];
$key = (string) $issued['license']['license_key'];

LicenseApi::setIssuedTo($id, 'Приход Непорочного Зачатия');
LicenseApi::setIssuedToByKey($key, 'Приход Непорочного Зачатия');
LicenseApi::assignApp($id, 'kafedra');
LicenseApi::assignAppByKey($key, 'kafedra');

LicenseApi::setExpiry($id, '2028-06-01 23:59:59');
LicenseApi::setExpiryByKey($key, null);

LicenseApi::revoke($id);
LicenseApi::restore($id);
LicenseApi::revokeByKey($key);

// Same check the public API and the offline page use.
// The application sends the key, the serial and its code name.
$check = LicenseApi::activate($key, 'SN-1001', null, 'Кафедра 1.4', 'kafedra');

// $check['ok']
// $check['issued_to'] — кому выдан ключ
// $check['expires_at'] — срок UTC или null, если ключ бессрочный
// $check['secret'] — код, зашифрованный из серийного номера и ключа; null, если активация не прошла
// $check['code'] = activated | valid | invalid_key | revoked | expired | app_required | app_mismatch | serial_mismatch | bad_request
