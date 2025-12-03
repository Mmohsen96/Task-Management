# Task Management — README

## What this repo contains
- API Endpoints
  - `POST  /api/generateToken` — login and generate API token
    
- Protected routes (require Sanctum token):
  - `GET /api/tasks` — list all tasks (authenticated)
  - `POST /api/tasks/create` — create a new task (Manager role only)
  - `GET /api/tasks/{task}/show` — get task details with assigned user, creator, and dependencies
  - `PUT  /api/tasks/{task}/update` — update a task (Manager role only)
  - `POST  /api/tasks/{task}/assign` — assign task to a user (Manager role only)
  - `PATCH  /api/tasks/{task}/updateStatus` — update task status (User role can update their tasks and manager role)
  - `POST  /api/tasks/{task}/addDependencies` — add dependencies to a task (Manager role only)

## User roles:
- Manager
    - Can create, update, assign tasks
    - Can add dependencies to tasks
    - Can update any task status
- User
    - Can view tasks assigned to them
    - Can update the status of their own tasks only

## How to run locally
Pre-reqs: PHP, Composer, MySQL, XAMPP (Windows) or standard LAMP/MAMP

1. Clone repo
2. php artisan migrate --seed
3. php artisan serve


## How to run Tests

- php artisan test


