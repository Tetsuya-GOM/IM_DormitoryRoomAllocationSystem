# DormTrack — Dormitory Room Allocation System
### Final Project | PHP + MySQL + PDO

---

## 📁 Project Structure

```
dorm_system/
├── index.php            # Main UI (single-page application)
├── api.php              # Central AJAX API router (all CRUD endpoints)
├── database.sql         # Database schema + seed data
├── includes/
│   ├── db.php           # PDO Singleton connection class
│   └── helpers.php      # All CRUD functions (Dormitory, Room, Tenant, Allocation)
└── README.md
```

---

## ⚙️ Setup Instructions

### 1. Requirements
- PHP 8.1+ (uses named arguments, match expressions, union types)
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx with mod_rewrite (or PHP built-in server)

### 2. Import the Database
```bash
mysql -u root -p < database.sql
```
Or paste `database.sql` contents into phpMyAdmin.

### 3. Configure DB Credentials
Open `includes/db.php` and update:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password
```

### 4. Run the Project
**Option A — XAMPP/WAMP:**
Place the `dorm_system/` folder inside `htdocs/` then visit:
```
http://localhost/dorm_system/
```

**Option B — PHP built-in server:**
```bash
cd dorm_system
php -S localhost:8000
```
Then visit `http://localhost:8000`

---

## ✅ Rubric Coverage

| Criteria                  | Points | Implementation                                                                 |
|---------------------------|--------|--------------------------------------------------------------------------------|
| **SQL Injection Protection** | 10  | All queries use PDO prepared statements (`?` and `:named` params). Zero raw interpolation. `ATTR_EMULATE_PREPARES = false` forces real prepared statements. |
| **Database Design**       | 10     | 4 normalized tables (dormitories → rooms → allocations ← tenants). Foreign keys, UNIQUE constraints, indexes, ENUM types, CASCADE deletes. |
| **CRUD Operations**       | 35     | Full Create, Read, Update, Delete for all 4 entities: Dormitories, Rooms, Tenants, Allocations. Capacity validation on allocation. |
| **PDO Implementation**    | 15     | Singleton `Database` class, `PDO::ATTR_ERRMODE_EXCEPTION`, `FETCH_ASSOC`, named & positional params, `lastInsertId()`, `PDOException` handling. |
| **Syntax and Convention** | 10     | `declare(strict_types=1)`, type hints, `clean()` helper, `jsonResponse()` helper, PSR-style naming, comments throughout. |
| **UI Design**             | 20     | Dark theme SPA with sidebar nav, stat cards, searchable tables, modal forms, toast notifications, badges, responsive layout. |

---

## 🔐 SQL Injection Prevention — Key Points

```php
// ✅ SAFE — Prepared statement with bound parameter
$stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
$stmt->execute([$id]);

// ✅ SAFE — Named parameters
$stmt = $pdo->prepare('INSERT INTO tenants (first_name, email) VALUES (:fn, :email)');
$stmt->execute([':fn' => $first_name, ':email' => $email]);

// ✅ Config: real prepared statements (not emulated)
PDO::ATTR_EMULATE_PREPARES => false

// ❌ NEVER DONE — No raw interpolation anywhere in this project
$pdo->query("SELECT * FROM rooms WHERE id = $id"); // BAD
```

---

## 🗄️ Database ERD (Text)

```
dormitories (id, name, address, gender_type, description)
     │
     │ 1:N
     ▼
rooms (id, dormitory_id→, room_number, floor, capacity, room_type, monthly_rate, status)
     │
     │ 1:N
     ▼
allocations (id, tenant_id→, room_id→, check_in, check_out, status, notes)
     ▲
     │ 1:N
tenants (id, student_id, first_name, last_name, email, phone, gender, course, year_level, ...)
```

---

## 📋 API Endpoints

All requests go to `api.php?entity=X&action=Y`

| Entity       | Action  | Method | Description              |
|--------------|---------|--------|--------------------------|
| dormitory    | list    | GET    | Get all dormitories      |
| dormitory    | get     | GET    | Get single dormitory     |
| dormitory    | create  | POST   | Create dormitory         |
| dormitory    | update  | POST   | Update dormitory         |
| dormitory    | delete  | POST   | Delete dormitory         |
| room         | list    | GET    | Get all rooms            |
| room         | get     | GET    | Get single room          |
| room         | create  | POST   | Create room              |
| room         | update  | POST   | Update room              |
| room         | delete  | POST   | Delete room              |
| tenant       | list    | GET    | Get all tenants          |
| tenant       | get     | GET    | Get single tenant        |
| tenant       | create  | POST   | Create tenant            |
| tenant       | update  | POST   | Update tenant            |
| tenant       | delete  | POST   | Delete tenant            |
| allocation   | list    | GET    | Get all allocations      |
| allocation   | get     | GET    | Get single allocation    |
| allocation   | create  | POST   | Create allocation        |
| allocation   | update  | POST   | Update allocation        |
| allocation   | delete  | POST   | Delete allocation        |
| dashboard    | stats   | GET    | Get dashboard statistics |
