# Task Management System

Laravel-based Task Management System with Inertia.js and Vue.js.

## Requirements

- PHP >= 8.2
- Composer
- Node.js & NPM (optional - only for Vue.js development)
- MySQL / PostgreSQL / SQLite

## Installation

1. Install dependencies:
```bash
composer install
```

2. Copy environment file:
```bash
cp .env.example .env
```

3. Generate application key:
```bash
php artisan key:generate
```

4. Configure database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task
DB_USERNAME=root
DB_PASSWORD=
```

5. Run migrations:
```bash
php artisan migrate
```

6. Seed database (optional):
```bash
php artisan db:seed
```

## Running the Application

**API Only:**
```bash
php artisan serve
```

**With Inertia.js (Vue.js):**
```bash
composer install
npm install
npm run dev
```

In another terminal:
```bash
php artisan serve
```

- Web Interface: http://localhost:8000/tasks
- API: http://localhost:8000/api

## API Endpoints

- `GET /api/users` - Get all users
- `POST /api/tasks` - Create a task
- `POST /api/tasks/{task}/assign` - Assign a task to a user

## Testing

```bash
php artisan test
```

## Postman Collection

Import `Task_Management_API.postman_collection.json` into Postman and update the `base_url` variable to `http://localhost:8000/api`.

## Notes

- No authentication middleware (as per requirements)
- `owner_id` must be sent in request body for assign endpoint
- Completed tasks cannot be reassigned
- Tasks cannot be assigned to the same user if already assigned
