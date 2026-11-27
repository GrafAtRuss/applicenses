# Applicenses 1.2.1

**Скачать установщик:** [pkg_applicenses-1.2.1.zip](https://github.com/GrafAtRuss/applicenses/releases/download/v1.2.1/pkg_applicenses-1.2.1.zip)

Устанавливайте этот zip через Система → Установка → Расширения, в том числе поверх 1.0–1.2.0. Пакет ставит `com_applicenses`, модуль сайта `mod_applicenses` и включает плагин «Веб-службы — Applicenses». Нужна Joomla 5.3 или 6. Языки: русский, белорусский, английский.

## 1.2.1

- Таблицы `#__applicenses_licenses`, `#__applicenses_apps` и `#__applicenses_log` создаются и при первой установке, и при обновлении. В 1.2.0 установщик Joomla пропускал SQL: он принимает только `charset="utf8"` и ищет файл в `administrator/components/com_applicenses/sql/`.
- Убран вызов `MVCComponent::setRouterFactory()`. Этого метода нет в Joomla 5 и 6. SEF регистрирует собственный класс компонента через `RouterServiceTrait`.

## Что умеет

- **Админка.** Компоненты → Лицензии приложений. У ключа задаётся, **кому он выдан**, и **одно приложение** из справочника. Отдельные поля «название» и «продукт» при выпуске не используются. Новый ключ генерируется при сохранении. Срок, кому выдан и приложение правятся одной кнопкой «Сохранить». Отзыв, возврат и сброс серийного номера — в панели списка.
- **Справочник приложений.** Пункт «Приложения»: наименование (его видят люди) и кодовое имя (его присылает программа).
- **Другие расширения этой же Joomla** вызывают `Ermakov\Component\Applicenses\Administrator\Helper\LicenseApi`.
- **Админский HTTP API** (токен пользователя, заголовок `X-Joomla-Token`).
- **Проверка приложением**, **страница офлайн-активации** и **модуль сайта** используют один и тот же код.

Первая активация **не привязывает** серийный номер, если нет связи ключа с приложением или статус не действующий (отозван, срок вышел). Повторная активация проходит только если совпали ключ, приложение, серийный номер и статус. Чужой номер — `serial_mismatch`. Чужое приложение — `app_mismatch`. Ключ без приложения — `app_required`.

## Страница и модуль

- Меню → пункт типа **Офлайн-активация**. При включённых SEF адрес берётся из псевдонима пункта меню. Без пункта меню: `/component/applicenses/activate`.
- Модули → **Активация лицензии** (`mod_applicenses`). Та же форма: список отображаемых имён, выбрать можно только одно, ключ и серийный номер.

## Проверка из приложения

```http
POST /index.php?option=com_applicenses&task=activate.check&format=json
Accept: application/json
Content-Type: application/json

{"key":"APPL-....","serial":"SN-1001","app":"kafedra"}
```

`app` — кодовое имя из справочника. То же принимают `app_code` и `code`.

То же самое: `POST /api/index.php/v1/applicenses/activate`. Токен не нужен.

Коды: `activated`, `valid`, `invalid_key`, `revoked`, `expired`, `app_required`, `app_mismatch`, `serial_mismatch`, `bad_request`.

Успешный ответ содержит разрешение, кому выдан ключ и срок (`expires_at` в UTC или `null`, если бессрочно):

```json
{
  "ok": true,
  "code": "activated",
  "issued_to": "Приход Непорочного Зачатия",
  "expires_at": "2027-12-31 23:59:59",
  "expired": false,
  "license": {
    "issued_to": "Приход Непорочного Зачатия",
    "app": "kafedra",
    "app_title": "Кафедра",
    "expires_at": "2027-12-31 23:59:59",
    "expired": false
  }
}
```

Ответ не содержит чужой серийный номер. При `app_mismatch` и `app_required` имя владельца не раскрывается.


## Админский HTTP API

Токен: профиль пользователя → вкладка Joomla API Token. Пользователь должен иметь права компонента (суперпользователь подходит).

| Метод | Путь | Действие |
| --- | --- | --- |
| POST | `/api/index.php/v1/applicenses/keys` | Выпустить. Тело: `issued_to`, `app` (кодовое имя) или `app_id`, `note`, `expires_at`. Приложение обязательно. |
| GET | `/api/index.php/v1/applicenses/keys` | Список. `search`, `status`, `product`, `app`, `page`, `limit` |
| GET | `/api/index.php/v1/applicenses/keys/{id}` | Карточка и журнал |
| GET | `/api/index.php/v1/applicenses/lookup?key=` | Найти по ключу |
| PATCH | `/api/index.php/v1/applicenses/keys/{id}` | Срок, `issued_to`, `app`, статус `active`/`revoked`, поля, `clear_serial: true` |
| DELETE | `/api/index.php/v1/applicenses/keys/{id}` | Отозвать, не удалять |
| GET | `/api/index.php/v1/applicenses/apps` | Справочник |
| POST | `/api/index.php/v1/applicenses/apps` | Добавить. Тело: `title`, `code`, `note` |
| PATCH | `/api/index.php/v1/applicenses/apps/{id}` | Изменить наименование или кодовое имя |
| DELETE | `/api/index.php/v1/applicenses/apps/{id}` | Удалить, если нет ключей |

`DELETE` ключа не стирает строку. Удаление ключа — только в админке.

## Другой компонент

```php
use Ermakov\Component\Applicenses\Administrator\Helper\LicenseApi;

LicenseApi::saveApp(['title' => 'Кафедра', 'code' => 'kafedra']);

$issued = LicenseApi::issue([
    'issued_to' => 'Приход Непорочного Зачатия',
    'app' => 'kafedra',
    'expires_at' => '2027-12-31 23:59:59',
]);

LicenseApi::setIssuedToByKey($issued['license']['license_key'], 'Новое имя');
$check = LicenseApi::activate($issued['license']['license_key'], 'SN-1001', null, '', 'kafedra');
// $check['issued_to'], $check['expires_at']
```

## Права

`core.create` выпускает ключи и приложения, `core.manage` читает, `core.edit` / `core.edit.state` меняют и отзывают, `core.delete` удаляет в админке.

Префикс ключа и CORS для браузерных приложений: настройки компонента. По умолчанию префикс `APPL`, CORS включён только на публичной проверке.
