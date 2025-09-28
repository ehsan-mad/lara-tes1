<div align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="320" alt="Laravel Logo">
</div>

# Task Module – Batch Task Creation API

This project demonstrates a **Task Module** where users can append multiple task entries via a single submission without reloading the page. The backend exposes a high-performance API endpoint that validates and persists a batch of tasks in MySQL while reporting execution time metrics.

> 📚 Looking for the OpenAPI reference? See [`docs/api/task-module.yaml`](docs/api/task-module.yaml).

## Prerequisites

- PHP 8.2+
- Composer 2.5+
- MySQL 8.x (or MariaDB 10.6+) with a database named `lara_task`
- Node.js 18+ (optional, only if you intend to build the front-end assets)

## Quick start

1. **Install dependencies**
	```powershell
	composer install
	npm install # optional
	```

2. **Environment**
	- Copy `.env.example` to `.env` if needed.
	- Update database credentials so Laravel can connect to your MySQL instance.

3. **Generate the app key (first run only)**
	```powershell
	php artisan key:generate
	```

4. **Run migrations**
	```powershell
	php artisan migrate
	```

5. **Serve the application**
	```powershell
	php artisan serve
	```

6. **Try the API**
	 Use the endpoints below (or import the [OpenAPI spec](docs/api/task-module.yaml)) to exercise the module.

## API quick reference

All routes are prefixed with `/api` and expect / return JSON.

| Purpose | Method & Path | Notes |
| --- | --- | --- |
| List tasks | `GET /api/tasks` | Supports query params `?status=pending&only_completed=false&per_page=15` |
| Create task | `POST /api/tasks` | Validates a single task payload |
| Show task | `GET /api/tasks/{id}` | Returns one task with assignee info |
| Update task | `PATCH /api/tasks/{id}` | Partial updates; auto-stamps `completed_at` when status becomes `completed` |
| Delete task | `DELETE /api/tasks/{id}` | Removes the record |
| Batch create | `POST /api/tasks/batch` | Inserts up to 50 tasks in one go and reports `duration_ms` |

### Sample payloads

**Create or update one task**

```json
{
	"title": "Draft product spec",
	"description": "Outline requirements for v2",
	"due_date": "2025-10-05",
	"priority": 1,
	"status": "pending",
	"user_id": 1
}
```

**Batch create multiple tasks**

```json
{
	"tasks": [
		{
			"title": "Write release notes",
			"description": "Summarize sprint highlights",
			"due_date": "2025-10-03",
			"status": "pending",
			"priority": 2,
			"user_id": 1
		},
		{
			"title": "QA regression",
			"status": "in_progress",
			"priority": 3,
			"user_id": 3
		}
	]
}
```

## Module architecture

- **Routing**: `bootstrap/app.php` registers the `routes/api.php` file, which exposes `/api/tasks/batch` under the `api` middleware group.
- **Validation**: `StoreTaskBatchRequest` centralises validation rules, guaranteeing that every task in the batch respects title, status, priority, and relational constraints.
- **Controller**: `TaskController@storeBatch` performs normalization, generates ULIDs, bulk inserts the payload inside a transaction, and reports execution time.
- **Persistence**: The `tasks` table (see migration `2025_09_27_151512_create_tasks_table.php`) stores task metadata, tracks assignees (`user_id`), and indexes commonly queried columns for fast lookups.
- **Serialization**: `TaskResource` keeps the API response deterministic and ready for future expansions (e.g., embedding additional relationships).

## Scalability considerations

- **Bulk insert**: Instead of looping through `save()`, payloads are mass inserted via a single SQL statement, drastically reducing query overhead.
- **ULID tracking**: Each task receives a ULID so the API can re-query the precise rows just persisted without relying on timestamps or fragile heuristics.
- **Prepared defaults**: Validation injects sensible defaults (`status`, `priority`) on the server so front-end repeaters remain lightweight.
- **Indexes**: Composite indexes on `status`, `due_date`, `priority`, and `user_id` accelerate backlog and reporting views.
- **Batch limits**: Validation caps payloads to 50 tasks per request to preserve response times and guard against unbounded writes. Adjust this as your infrastructure allows.

To scale further, consider queueing downstream processes (notifications, analytics) and enabling read replicas for reporting.

## Testing

Run the automated test suite (after configuring a testing database if needed):

```powershell
php artisan test
```

Add feature tests covering additional scenarios (duplicate prevention, permission checks) as the module evolves.

## API reference

The OpenAPI 3.1 specification is published at [`docs/api/task-module.yaml`](docs/api/task-module.yaml). Import it into Swagger UI, Stoplight, or Postman to explore and share the contract.

## License

This project follows the MIT license included with the Laravel framework.
