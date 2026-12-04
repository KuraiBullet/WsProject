
# Brygo Barangay Portal
**Team members:** Lanuel Arcay, Lizandro Mamusog, Jillo Rafael Alpasin, Odessa Dela Cruz, and Joshua Himaya.

Brygo is a PHP and MySQL portal where residents can request barangay documents and contact local officials.

## Run with XAMPP

1. Copy the project folder into `htdocs` as `Brygo`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. In phpMyAdmin, import `database/project.sql`. It creates the `brygo` database and its tables.
4. The database port defaults to `3307`. If your XAMPP MySQL uses another port (often `3306`), set `BRYGO_DB_PORT` or update the default in `config/database.php`.
5. Open `http://localhost/Brygo/` and create a resident account.

## Test official account

There is no shared admin password in the project. Register a test account, then promote it in phpMyAdmin's SQL tab:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your-test-email@example.com';
```

Log in with the email and password you registered. Log out and back in after changing the role.

## Main features

- Residents can submit document requests and track their status.
- Document guidance shows common uses, requirements, and estimated fees.
- Residents can send questions and mark their urgency.
- Officials can manage requests, answer questions, update document guidance, and post announcements.
- Light and dark themes are available.

## Project report

See [PROJECT_REPORT.md](PROJECT_REPORT.md) for the database diagram, syllabus mapping, screenshot checklist, and test log.





