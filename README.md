# Digi-Pet
school project

## MySQL setup

The sign-in and sign-up pages create the `users` table automatically. The
journal page creates the `journal_entries` table and links each entry to its
signed-in user. Existing session-based entries are preserved but remain
unassigned to an account. The configured MySQL account needs permission to
create and alter tables and to select, insert, and update rows.

Create the database if it does not exist:

```sql
CREATE DATABASE block CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Set the connection settings in the PHP server environment. For example, in
PowerShell before starting the local PHP server:

```powershell
$env:DIGIPET_DB_HOST = "127.0.0.1"
$env:DIGIPET_DB_USER = "your_mysql_username"
$env:DIGIPET_DB_PASSWORD = "your_mysql_password"
$env:DIGIPET_DB_NAME = "block"
php -S localhost:8000
```

Open `http://localhost:8000/sign_in.php` or `http://localhost:8000/signup.php`
to sign in or create an account. The journal at
`http://localhost:8000/journal.php` requires a signed-in account. Do not put
database credentials in the source code or commit them to the repository.
