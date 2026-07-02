# Short Links

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-ff2d20?style=flat-square&logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-v3-f59e0b?style=flat-square)
![Tests](https://img.shields.io/badge/tests-53%20passing-16a34a?style=flat-square)
![Coverage](https://img.shields.io/badge/coverage-92.8%25-16a34a?style=flat-square)

URL shortener на Laravel 12: личный кабинет на Filament, API на Sanctum, короткие ссылки с защитой от гонок при генерации кода и асинхронная запись статистики переходов через очередь.

[Возможности](#возможности) • [Интерфейс](#интерфейс) • [Быстрый старт](#быстрый-старт) • [Проверка вручную](#проверка-вручную) • [Архитектура](#архитектура) • [API](#api) • [Качество](#качество)

## Возможности

- Регистрация, вход и выход через Laravel Breeze.
- Личный кабинет пользователя в Filament v3.
- Создание коротких ссылок с кодом формата `[A-Za-z0-9]{7}`.
- Глобальная уникальность кода на уровне БД и retry при unique-conflict.
- Запрет циклических ссылок на текущий домен приложения.
- Публичный редирект `/{code}` без учета soft-deleted ссылок.
- Асинхронная запись кликов в queue `clicks`.
- Статистика переходов: IP, User-Agent, Referer, дата клика.
- Policy-based доступ: пользователь видит и удаляет только свои ссылки.
- API Resources для стабильного JSON-контракта.

> [!NOTE]
> Статистика кликов пишется только через queue job. Для проверки переходов нужно запустить worker.

## Интерфейс

Dashboard показывает форму создания, ссылки текущего пользователя, полный короткий URL, количество переходов и основные действия.

![Dashboard со списком коротких ссылок](docs/images/filament-short-links.png)

Filament-инфопанель показывает агрегированную статистику по ссылкам текущего пользователя.

![Filament-инфопанель со статистикой](docs/images/filament-dashboard-stats.png)

В Filament доступна детальная статистика переходов по выбранной ссылке.

![Filament-статистика переходов короткой ссылки](docs/images/filament-short-link-details.png)

## Стек

- PHP 8.2+
- Laravel 12
- MySQL 8+
- Laravel Breeze Blade/session auth
- Laravel Sanctum
- Laravel Queue database driver
- Filament v3
- PHPUnit
- Vite

## Быстрый старт

### 1. Установить зависимости

```bash
composer install
npm install
```

### 2. Создать `.env`

Linux/macOS:

```bash
cp .env.example .env
```

PowerShell:

```powershell
Copy-Item .env.example .env
```

Затем сгенерируйте ключ приложения:

```bash
php artisan key:generate
```

### 3. Настроить базу данных

Создайте основную и тестовую базы:

```sql
CREATE DATABASE short_links CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE short_links_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Проверьте значения в `.env`:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=short_links
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
SESSION_DRIVER=database
CACHE_STORE=database
```

### 4. Запустить миграции

```bash
php artisan migrate
```

### 5. Собрать фронтенд и запустить приложение

```bash
npm run build
php artisan serve
```

В отдельном терминале запустите worker:

```bash
php artisan queue:work --queue=clicks,default
```

> [!TIP]
> `storage:link` не требуется: проект не использует публичные загрузки файлов.

## Проверка вручную

1. Откройте `http://127.0.0.1:8000/register` и зарегистрируйте пользователя.
2. Перейдите в `http://127.0.0.1:8000/admin`.
3. Создайте короткую ссылку в разделе `Короткие ссылки`.
4. Откройте созданный `short_url` в новой вкладке.
5. Убедитесь, что произошел редирект на исходный URL.
6. Вернитесь в Filament и проверьте счетчик переходов и таблицу кликов.

Основные web-маршруты:

```text
GET    /register
GET    /login
GET    /dashboard
GET    /admin
GET    /{code}
```

## Архитектура

Проект разделен на HTTP, application, domain и infrastructure слои без бизнес-логики в контроллерах.

```text
app/
  Actions/ShortLinks/              Use cases
  Contracts/                       Интерфейсы генератора и статистики
  DTO/                             Readonly DTO для входных данных сценариев
  Http/Controllers/                Тонкий HTTP слой
  Http/Requests/                   Валидация входных данных
  Http/Resources/                  JSON API contract
  Jobs/StoreShortLinkClickJob.php  Асинхронная запись кликов
  Models/                          ShortLink и ShortLinkClick
  Policies/ShortLinkPolicy.php     Единая точка правил доступа
  Repositories/Statistics/         Persistence статистики
  Rules/ShortLinks/                Общая URL-валидация для API и Filament
  Services/ShortLinks/             Генерация короткого кода
  Filament/                        Личный кабинет
```

Ключевые решения:

- `CreateShortLinkAction` создает ссылку только через relation пользователя и не принимает `user_id` извне.
- `RandomShortCodeGenerator` использует криптографически безопасный `random_int`.
- Unique index по `short_links.code` является финальной защитой от гонок.
- `StoreShortLinkClickJob` принимает только скалярные данные, обрезает User-Agent/Referer до лимитов колонок, пишет в отдельную очередь `clicks`, использует retry backoff и логирует финальную ошибку.
- `ShortLinkPolicy` ограничивает просмотр и удаление ссылок владельцем.
- `ValidOriginalUrl` переиспользуется в FormRequest и Filament form, поэтому web/API/admin имеют одинаковые правила URL.

## API

API защищен middleware `auth:sanctum`.

```text
GET    /api/short-links
POST   /api/short-links
GET    /api/short-links/{short_link}
GET    /api/short-links/{short_link}/clicks
DELETE /api/short-links/{short_link}
```

Создание короткой ссылки:

```http
POST /api/short-links
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

```json
{
  "original_url": "https://laravel.com/docs"
}
```

Успешный ответ:

```json
{
  "data": {
    "id": 1,
    "original_url": "https://laravel.com/docs",
    "code": "AbC123x",
    "short_url": "http://127.0.0.1:8000/AbC123x",
    "clicks_count": 0,
    "created_at": "2026-07-01T10:00:00.000000Z"
  }
}
```

## Очередь

Редирект dispatch-ит `StoreShortLinkClickJob` в очередь `clicks`. Job делает до 3 попыток с backoff `10, 30, 60` секунд и логирует ошибку после исчерпания retry.

```bash
php artisan queue:work --queue=clicks,default --tries=3
```

Для production вместо database queue можно использовать Redis, не меняя application layer.

## Качество

Команды проверки:

```bash
vendor/bin/pint --test
composer audit
npm run build
php artisan test
php artisan test --coverage
```

Текущее состояние:

```text
Tests:    53 passed, 142 assertions
Coverage: 92.8%
Pint:     passed
Audit:    no security vulnerability advisories found
Build:    passed
```

Тестовая БД берется из `phpunit.xml`: `short_links_testing`.

> [!IMPORTANT]
> Не запускайте несколько `php artisan test` параллельно против одной MySQL testing-базы: `RefreshDatabase` выполняет `migrate:fresh`, и параллельные процессы могут конфликтовать при drop/create таблиц.
