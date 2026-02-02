# Инструкция по локальному запуску TRANSFER CRM на AstraLinux 1.7

Эта инструкция поможет вам развернуть проект TRANSFER CRM локально с использованием Docker Compose.

## 1. Подготовка системы (AstraLinux 1.7)

Убедитесь, что ваша система обновлена и установлены необходимые компоненты.

### Установка Docker

```bash
sudo apt-get update
sudo apt-get install -y apt-transport-https ca-certificates curl gnupg2 software-properties-common

# Добавление ключа Docker (используем Debian-совместимый репозиторий)
curl -fsSL https://download.docker.com/linux/debian/gpg | sudo apt-key add -
sudo add-apt-repository "deb [arch=amd64] https://download.docker.com/linux/debian $(lsb_release -cs) stable"

sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io
```

### Установка Docker Compose

```bash
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose
```

### Настройка прав (необязательно, чтобы не использовать sudo)

```bash
sudo usermod -aG docker $USER
# Перезайдите в систему или выполните:
newgrp docker
```

## 2. Клонирование проекта

```bash
git clone <url_репозитория>
cd crm-proftransfer
```

## 3. Запуск окружения

В корне проекта выполните команду:

```bash
docker-compose up -d
```

Эта команда:
1. Соберет образ для PHP-приложения на основе `Dockerfile`.
2. Скачает образ MySQL 8.0.
3. Запустит оба контейнера в фоновом режиме.
4. Создаст базу данных и автоматически инициализирует таблицы (через `config.php`).

## 4. Проверка статуса

```bash
# Список запущенных контейнеров
docker-compose ps

# Просмотр логов
docker-compose logs -f
```

## 5. Доступ к приложению

После успешного запуска приложение будет доступно по адресу:
**http://localhost**

### Данные для входа (Admin):
*   **Логин:** `admin`
*   **Пароль:** `admin123`

## 6. Управление контейнерами

*   **Остановка:** `docker-compose stop`
*   **Запуск после остановки:** `docker-compose start`
*   **Полная остановка и удаление контейнеров:** `docker-compose down`
*   **Удаление контейнеров вместе с данными базы данных:** `docker-compose down -v`

## 7. Решение типичных проблем

### Порты уже заняты
Если порт 80 или 3306 занят другим приложением (например, локальным Apache или MySQL), измените сопоставление портов в `docker-compose.yml`:

```yaml
# Пример для порта 8080 вместо 80
ports:
  - "8080:80"
```

### Проблемы с правами в AstraLinux
Если вы столкнулись с ошибками записи в папки `logs`, `uploads` или `backups`, убедитесь, что они имеют правильные права (внутри контейнера они принадлежат `www-data`).

```bash
chmod -R 775 logs uploads backups
sudo chown -R $USER:docker logs uploads backups
```

### База данных не подключается
Убедитесь, что контейнер `crm-mysql` запущен и прошел проверку здоровья (healthy). Вы можете проверить логи БД:
```bash
docker-compose logs mysql
```

## 8. Проверка здоровья (Health Check)

Система автоматически проверяет состояние через эндпоинт:
**http://localhost/health.php**

Он возвращает JSON со статусом подключения к БД, доступным местом на диске и правами на запись в папки.
