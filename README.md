# QuizForge — Nepal Knowledge Hub
## PHP + MySQL Version

### Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.3+
- Web server (Apache / Nginx) with mod_rewrite

---

### Setup Instructions

#### 1. Database
```sql
-- Run the schema file in your MySQL client or phpMyAdmin:
mysql -u root -p < schema.sql
```

#### 2. Configure Database Connection
Edit `includes/db.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'quizforge');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

#### 3. Deploy Files
Copy the entire `quizforge/` folder to your web server's document root (e.g., `/var/www/html/quizforge/` or `htdocs/quizforge/`).

#### 4. Admin Credentials (default)
```
Email:    admin@nepal.com
Password: Admin@123
```
**Change the password immediately after first login** by creating a new admin and deleting the default one.

> **Note:** If the default admin password hash doesn't work, regenerate it:
> ```php
> echo password_hash('Admin@123', PASSWORD_BCRYPT, ['cost' => 12]);
> ```
> Then update the `INSERT` in `schema.sql` and re-run it.

---

### Project Structure
```
quizforge/
├── index.php              # Main SPA entry-point (HTML + JS)
├── schema.sql             # Database schema + seed data
├── includes/
│   └── db.php             # PDO connection + helpers
└── api/
    └── index.php          # REST API (all AJAX calls)
```

### Features
- **User auth** — register, login, session management (PHP sessions)
- **Admin auth** — separate login, admin-only panel
- **5 categories** — Nepal History, Geography, Culture, Politics, General Knowledge
- **3 difficulty levels** — Easy, Medium, Hard
- **Quiz engine** — 10 random questions, 30s timer, live scoring
- **Results saved** — to MySQL, best score tracked per user
- **Leaderboard** — ranked by best score
- **Admin panel** — manage questions, users, results, create/delete admins
- **Responsive** — mobile-friendly layout

### Security Notes
- Passwords hashed with bcrypt (cost 12)
- All DB queries use PDO prepared statements (SQL injection safe)
- Session-based auth with role checks on every API endpoint
- Admin endpoints require `role = 'admin'` server-side
