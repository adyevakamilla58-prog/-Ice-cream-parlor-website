# Sweet Bear - сервис заказа десертов

Приложение для онлайн-заказа десертов в точку кафе (самовывоз/на месте).

## Основные возможности
- Авторизация через email + Google и OAuth
- Корзина, которая работает как для гостей (через сессию), так и для авторизованных пользователей (БД)
- Оформление заказа с выбором кафе, контактными данными и временем
- Личный кабинет и история заказов
- Панель для сотрудников (кондитеры/кассиры) — просмотр и изменение статуса заказов
- Полноценное REST API для фронтенда (React)

## Технологический стек
- PHP 8.3 + Laravel 13
- MySQL 8.4
- Laravel Sanctum (API auth)
- Socialite (OAuth)
- Scribe (автогенерация API документации)


### Первый запуск 
cp .env.example .env          # если .env ещё не создан
composer install
npm install && npm run build  

php artisan key:generate
php artisan migrate --seed

### Повторный запуск 

# Backend
php artisan serve
# API будет доступно: http://localhost:8000

# Frontend
cd frontend  
npm run dev
# Фронтенд: http://localhost:5173`

# Для входа в панель повара введите: 
Email: chef@sweetbear.ru
Пароль: chef123


## Дополнительные команды
php artisan migrate:fresh --seed     # сбросить БД и заполнить заново
php artisan scribe:generate          # обновить документацию API (через scribe)
php artisan test                     # запустить тесты
php artisan route:list --path=api    # посмотреть API роуты
