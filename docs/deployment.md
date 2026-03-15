# Інструкція з розгортання в production

Інструкція для release engineer / DevOps щодо розгортання проєкту у виробничому середовищі.

## 1. Вимоги до апаратного забезпечення

- **Архітектура:** x86_64 або ARM64 (наприклад, для Docker).
- **CPU:** мінімум 1 ядро; рекомендовано 2 для стабільності під навантаженням.
- **Пам'ять:** мінімум 512 MB, рекомендовано 1 GB та більше.
- **Диск:** мінімум 2 GB для ОС, PHP, веб-сервера, СУБД та файлів проєкту; додатково — під логи та резервні копії.

## 2. Необхідне програмне забезпечення

- ОС на базі Linux (Ubuntu 22.04 LTS, Debian 12 тощо) або інший хост для контейнерів.
- **PHP** 7.4+ з розширеннями: `mysqli`, `mbstring`, `json`, `xml`.
- **MySQL** 5.7+ або **MariaDB** 10.3+.
- **Веб-сервер:** Nginx або Apache з mod_php / PHP-FPM.
- Опційно: **Docker** та **Docker Compose** для розгортання контейнерами.

## 3. Налаштування мережі

- Відкритий порт для HTTP (80) та за потреби HTTPS (443).
- Якщо БД на окремому сервері — доступ з app-сервера до порту MySQL (3306) по внутрішній мережі; обмежити доступ зовнішнім доступом.

## 4. Конфігурація серверів

### Nginx (приклад)

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/mewLab;
    index index.php;
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    location ~ /\. { deny all; }
}
```

### Apache

DocumentRoot вказує на корінь проєкту; потрібен `AllowOverride` і обробка `.htaccess` (якщо використовується), модуль `php` увімкнений.

## 5. Налаштування СУБД

- Створити базу даних та користувача з правами на цю базу.
- Виконати `schema.sql` для створення таблиць.
- Вказати в конфігурації додатку (змінні середовища або `db.php`) хост, користувача, пароль та ім’я бази.

Приклад:

```bash
mysql -u root -p -e "CREATE DATABASE lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'lab'@'localhost' IDENTIFIED BY 'secure_password'; GRANT ALL ON lab.* TO 'lab'@'localhost'; FLUSH PRIVILEGES;"
mysql -u root -p lab < schema.sql
```

## 6. Розгортання коду

- Клонувати репозиторій у цільовий каталог (наприклад `/var/www/mewLab`) або розгорнути архів з релізу.
- Встановити права: веб-сервер повинен мати доступ на читання файлів; каталог `uploads/` — на запис для веб-користувача.
- Якщо використовується Composer: виконати `composer install --no-dev` у корені проєкту.
- Налаштувати змінні середовища або значення в `db.php` для підключення до production-БД.

Приклад (клонування):

```bash
sudo git clone https://github.com/ghihgbnffghqwert/mewLab.git /var/www/mewLab
cd /var/www/mewLab
sudo chown -R www-data:www-data /var/www/mewLab
sudo chmod -R u+r,g+r,o+r /var/www/mewLab
sudo chmod -R u+w,g+w /var/www/mewLab/uploads
```

## 7. Перевірка працездатності

- Відкрити в браузері URL сайту — має завантажитися головна сторінка.
- Перевірити відображення секцій (про компанію, послуги, новини).
- Відправити тестове повідомлення через контактну форму та перевірити появу запису в таблиці `contact_requests`.
- Переглянути логи веб-сервера та PHP на наявність помилок (наприклад, 500).

Якщо все вище виконується без помилок — розгортання вважається успішним.
