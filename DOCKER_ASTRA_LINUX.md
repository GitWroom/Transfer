# Инструкция по запуску CRM TRANSFER в Astra Linux с Docker

## Требования

- Astra Linux 1.7 или выше
- Docker версии 20.10 или выше
- Docker Compose версии 1.29 или выше
- Минимум 2 ГБ свободной оперативной памяти
- Минимум 10 ГБ свободного дискового пространства

## Установка Docker на Astra Linux

Если Docker еще не установлен:

```bash
# Обновить список пакетов
sudo apt update

# Установить необходимые зависимости
sudo apt install -y apt-transport-https ca-certificates curl gnupg lsb-release

# Установить Docker
sudo apt install -y docker.io docker-compose

# Добавить текущего пользователя в группу docker
sudo usermod -aG docker $USER

# Перезайти в систему или выполнить
newgrp docker

# Проверить установку
docker --version
docker-compose --version
```

## Первоначальный запуск

1. **Клонировать репозиторий** (если еще не клонирован):
```bash
git clone https://github.com/wrooooom/TRANSFER.git
cd TRANSFER
```

2. **Создать файл конфигурации окружения**:
```bash
cp .env.local .env
```

3. **Отредактировать .env файл** (опционально):
```bash
nano .env
```

Основные параметры:
```
DB_HOST=db
DB_USER=crm_user
DB_PASSWORD=crm_password
DB_NAME=crm_proftransfer
APP_ENV=local
DEBUG=true
```

4. **Запустить Docker контейнеры**:
```bash
# Запуск в фоновом режиме
docker-compose up -d

# Или для просмотра логов в реальном времени
docker-compose up
```

5. **Дождаться запуска всех сервисов**:
```bash
# Проверить статус контейнеров
docker-compose ps

# Должны быть запущены:
# - crm-web (PHP + Apache)
# - crm-db (MySQL)
# - crm-phpmyadmin (phpMyAdmin)
```

6. **Инициализировать базу данных**:
```bash
# Войти в контейнер веб-приложения
docker-compose exec web bash

# Создать таблицы
php create_all_tables.php

# Запустить миграцию исправлений схемы
php migrations/fix_database_schema.php

# Выйти из контейнера
exit
```

7. **Создать администратора** (если еще не создан):
```bash
docker-compose exec web php create_admin_user.php
```

## Доступ к приложению

После успешного запуска:

- **Основное приложение**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081
- **Порт MySQL**: 3306 (для внешних подключений)

Учетные данные по умолчанию:
- Username: admin
- Password: admin123 (рекомендуется сменить после первого входа)

phpMyAdmin:
- Server: db
- Username: crm_user
- Password: crm_password

## Обновление и перезапуск контейнеров

### Обновить код из репозитория

```bash
# Остановить контейнеры
docker-compose down

# Получить последние изменения
git pull origin main

# Запустить контейнеры заново
docker-compose up -d

# Применить миграции базы данных
docker-compose exec web php migrations/fix_database_schema.php
```

### Перезапустить контейнеры без изменений

```bash
# Перезапустить все контейнеры
docker-compose restart

# Перезапустить конкретный контейнер
docker-compose restart web
docker-compose restart db
```

### Пересобрать образы после изменений Dockerfile

```bash
# Остановить и удалить контейнеры
docker-compose down

# Пересобрать образы
docker-compose build --no-cache

# Запустить контейнеры
docker-compose up -d
```

### Полная очистка и переустановка

```bash
# ВНИМАНИЕ: Это удалит ВСЕ данные из базы данных!

# Остановить и удалить контейнеры и тома
docker-compose down -v

# Удалить образы
docker-compose rm -f

# Пересобрать и запустить
docker-compose up -d --build

# Заново инициализировать БД
docker-compose exec web php create_all_tables.php
docker-compose exec web php migrations/fix_database_schema.php
docker-compose exec web php create_admin_user.php
```

## Просмотр логов

```bash
# Логи всех контейнеров
docker-compose logs

# Логи конкретного контейнера
docker-compose logs web
docker-compose logs db

# Следить за логами в реальном времени
docker-compose logs -f

# Последние 100 строк логов
docker-compose logs --tail=100
```

## Резервное копирование

### Создать резервную копию базы данных

```bash
# Создать дамп базы данных
docker-compose exec db mysqldump -u crm_user -pcrm_password crm_proftransfer > backup_$(date +%Y%m%d_%H%M%S).sql

# Или через контейнер с автоматическим сохранением
docker-compose exec db mysqldump -u crm_user -pcrm_password crm_proftransfer | gzip > backup_$(date +%Y%m%d_%H%M%S).sql.gz
```

### Восстановить из резервной копии

```bash
# Восстановить из SQL файла
docker-compose exec -T db mysql -u crm_user -pcrm_password crm_proftransfer < backup_20240101_120000.sql

# Восстановить из gzip архива
gunzip < backup_20240101_120000.sql.gz | docker-compose exec -T db mysql -u crm_user -pcrm_password crm_proftransfer
```

## Диагностика проблем

### Проверка статуса контейнеров

```bash
# Список запущенных контейнеров
docker-compose ps

# Детальная информация о контейнере
docker inspect crm-web
```

### Проверка подключения к базе данных

```bash
# Войти в контейнер с БД
docker-compose exec db mysql -u crm_user -pcrm_password crm_proftransfer

# Выполнить тестовый запрос
mysql> SHOW TABLES;
mysql> SELECT COUNT(*) FROM users;
mysql> EXIT;
```

### Проверка PHP конфигурации

```bash
# Войти в веб-контейнер
docker-compose exec web bash

# Проверить версию PHP
php -v

# Проверить установленные расширения
php -m

# Проверить конфигурацию
php -i | grep -i mysql
```

### Проблемы с правами доступа

```bash
# Исправить права на файлы
docker-compose exec web chown -R www-data:www-data /var/www/html

# Исправить права на директории логов и загрузок
docker-compose exec web chmod -R 755 /var/www/html/logs
docker-compose exec web chmod -R 755 /var/www/html/uploads
```

## Остановка приложения

```bash
# Остановить контейнеры (данные сохраняются)
docker-compose stop

# Остановить и удалить контейнеры (данные в volumes сохраняются)
docker-compose down

# Остановить и удалить контейнеры и volumes (УДАЛЯЕТ ВСЕ ДАННЫЕ!)
docker-compose down -v
```

## Дополнительные команды

### Выполнить команду в контейнере

```bash
# Выполнить PHP скрипт
docker-compose exec web php /var/www/html/some_script.php

# Выполнить команду в bash
docker-compose exec web bash -c "ls -la /var/www/html"
```

### Копировать файлы

```bash
# Скопировать файл в контейнер
docker cp local_file.php crm-web:/var/www/html/

# Скопировать файл из контейнера
docker cp crm-web:/var/www/html/config.php ./local_config.php
```

### Мониторинг ресурсов

```bash
# Показать использование ресурсов
docker stats

# Показать использование дискового пространства
docker system df
```

## Безопасность

После установки в продакшн среде:

1. Измените пароли в `.env` файле
2. Отключите DEBUG режим: `DEBUG=false`
3. Измените `APP_ENV=production`
4. Настройте firewall для ограничения доступа к портам
5. Используйте SSL/TLS сертификаты для HTTPS
6. Регулярно обновляйте систему и Docker образы
7. Настройте автоматическое резервное копирование

## Поддержка

При возникновении проблем:

1. Проверьте логи: `docker-compose logs`
2. Проверьте статус контейнеров: `docker-compose ps`
3. Убедитесь, что все порты свободны: `netstat -tulpn | grep -E '8080|3306|8081'`
4. Проверьте наличие свободного дискового пространства: `df -h`
5. Проверьте версии Docker: `docker --version && docker-compose --version`

Для получения дополнительной помощи обратитесь к документации в репозитории или создайте issue на GitHub.
