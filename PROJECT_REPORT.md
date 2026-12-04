# Brygo Barangay Portal — Project Report

**Team members:** Lanuel Arcay, Lizandro Mamusog, Jillo Rafael Alpasin, Odessa Dela Cruz, and Joshua Himaya.

## Introduction and objectives

Brygo is a PHP and MySQL portal for barangay residents and local officials. It aims to make document requests easier to submit and track, give residents clear document requirements and fee estimates, and keep questions and announcements in one place.

## System and users

Residents can register, request documents, check request status, send questions, and read announcements. Staff and admin users can review requests, reply to questions, update document guidance, and publish announcements. Public registration creates resident accounts only.

## Database design

### Tables and columns from `database/project.sql`

In the diagram, mark primary keys as **PK** and foreign keys as **FK**. `NULL` means the column is optional. `UNIQUE` means the database does not allow duplicate values.

| Table | Columns |
|---|---|
| `users` | `id INT UNSIGNED` **PK**; `full_name VARCHAR(150)`; `email VARCHAR(190)` **UNIQUE**; `password_hash VARCHAR(255)`; `role ENUM('resident','staff','admin')`; `is_active TINYINT(1)`; `created_at TIMESTAMP`; `updated_at TIMESTAMP` |
| `residents` | `id INT UNSIGNED` **PK**; `user_id INT UNSIGNED NULL` **FK, UNIQUE**; `first_name VARCHAR(80)`; `middle_name VARCHAR(80) NULL`; `last_name VARCHAR(80)`; `birth_date DATE NULL`; `contact_number VARCHAR(30) NULL`; `address VARCHAR(255)`; `created_by INT UNSIGNED NULL` **FK**; `created_at TIMESTAMP`; `updated_at TIMESTAMP` |
| `document_types` | `id INT UNSIGNED` **PK**; `name VARCHAR(120)` **UNIQUE**; `description TEXT NULL`; `requirements TEXT NULL`; `fee DECIMAL(10,2)`; `fee_label VARCHAR(120)`; `processing_days SMALLINT UNSIGNED`; `is_active TINYINT(1)`; `created_at TIMESTAMP` |
| `document_requests` | `id INT UNSIGNED` **PK**; `request_code VARCHAR(30)` **UNIQUE**; `resident_user_id INT UNSIGNED` **FK**; `document_type_id INT UNSIGNED` **FK**; `purpose VARCHAR(500)`; `status ENUM('submitted','under_review','approved','rejected','ready_for_release','released')`; `review_note TEXT NULL`; `reviewed_by INT UNSIGNED NULL` **FK**; `reviewed_at DATETIME NULL`; `created_at TIMESTAMP`; `updated_at TIMESTAMP` |
| `resident_questions` | `id INT UNSIGNED` **PK**; `resident_user_id INT UNSIGNED` **FK**; `subject VARCHAR(180)`; `message TEXT`; `priority ENUM('routine','semi_urgent','urgent')`; `status ENUM('open','answered','closed')`; `staff_reply TEXT NULL`; `replied_by INT UNSIGNED NULL` **FK**; `replied_at DATETIME NULL`; `created_at TIMESTAMP`; `updated_at TIMESTAMP` |
| `announcements` | `id INT UNSIGNED` **PK**; `title VARCHAR(200)`; `body TEXT`; `author_id INT UNSIGNED NULL` **FK**; `is_published TINYINT(1)`; `published_at DATETIME NULL`; `created_at TIMESTAMP`; `updated_at TIMESTAMP` |

### Relationship cardinalities

Use the numbers below at the connector ends. Cardinality is described from the parent table to the child table:

| Parent and child | Child rows per parent | Parent rows per child | Reason in the SQL |
|---|---:|---:|---|
| `users` to linked `residents` profile (`residents.user_id`) | `0..1` | `0..1` | `user_id` is nullable and unique, so either side can exist without a linked profile. |
| `users` to resident records created (`residents.created_by`) | `0..*` | `0..1` | `created_by` is nullable and not unique. |
| `users` to `document_requests` (`resident_user_id`) | `0..*` | `1` | Request owner is required; one user may have no requests or many. |
| `document_types` to `document_requests` (`document_type_id`) | `0..*` | `1` | Each request must use one type; a type may not yet be used. |
| `users` to reviewed `document_requests` (`reviewed_by`) | `0..*` | `0..1` | A request can be unreviewed; the reviewer FK is nullable. |
| `users` to `resident_questions` (`resident_user_id`) | `0..*` | `1` | Each question must have one resident owner. |
| `users` to replied `resident_questions` (`replied_by`) | `0..*` | `0..1` | A question may have no reply or assigned replier yet. |
| `users` to `announcements` (`author_id`) | `0..*` | `0..1` | Announcement author is nullable. |

**Notation:** `1` means exactly one, `0..1` means optional and at most one, and `0..*` means none or many. Do not use `1..*` for the parent side: the SQL does not require every user or document type to already have a child row.

### Draw it in draw.io (diagrams.net)

1. Open diagrams.net and create a blank diagram. Name it **Brygo ERD**.
2. In the left panel, choose **More Shapes** and enable **Entity Relation** (or **Entity Relation / Crow's Foot**, depending on the version). Apply the shape selection.
3. Add six entity/table shapes. Name them exactly: `users`, `residents`, `document_types`, `document_requests`, `resident_questions`, and `announcements`.
4. Put the column lists from the table above inside the matching entity. Add `(PK)` or `(FK)` after the indicated columns; keep `NULL` and `UNIQUE` labels because they affect the relationships. You can shorten SQL types to `INT`, `VARCHAR(n)`, `TEXT`, `DATE`, `DATETIME`, `TIMESTAMP`, `DECIMAL(10,2)`, `ENUM`, and `TINYINT(1)` if space is tight.
5. Arrange `users` near the center. Put `residents` and `document_types` to its left, and `document_requests`, `resident_questions`, and `announcements` to its right. This leaves room for the connectors.
6. Connect the entities using the relationship rows above. At the parent table's end, use the **Parent rows per child** value; at the child table's end, use the **Child rows per parent** value. Choose a crow's-foot connector for `0..*`, a single line for `1`, and a small circle plus single line for `0..1`. For example, connect `users` to `document_requests` with `1` beside `users` and a circle plus crow's foot (`0..*`) beside `document_requests`. If the connector tool lets you set cardinality labels instead of markers, label each end accordingly.
7. Draw separate `users`–`residents` connectors for `user_id` and `created_by`, and separate `users`–`document_requests` connectors for `resident_user_id` and `reviewed_by`. Also draw separate `users`–`resident_questions` connectors for `resident_user_id` and `replied_by`. Label each connector with its FK column so the links are not mistaken for duplicates.
8. Add a small title such as **Brygo Barangay Portal Database ERD**. Check that every FK has a connector, and every connector corresponds to an FK in `project.sql`.
9. Save the editable diagram as `.drawio`, then export a PNG or PDF for the report. Keep a copy of the editable file in case you need to revise the diagram.

### Mermaid preview

```mermaid
erDiagram
    USERS o|--o| RESIDENTS : "user_id profile"
    USERS ||--o{ RESIDENTS : "creates profile"
    USERS ||--o{ DOCUMENT_REQUESTS : "submits"
    DOCUMENT_TYPES ||--o{ DOCUMENT_REQUESTS : "classifies"
    USERS o|--o{ DOCUMENT_REQUESTS : "reviews"
    USERS ||--o{ RESIDENT_QUESTIONS : "asks"
    USERS o|--o{ RESIDENT_QUESTIONS : "replies"
    USERS o|--o{ ANNOUNCEMENTS : "authors"
```

## Syllabus requirements in the code

| Requirement | Where it is implemented |
|---|---|
| Database connection and prepared statements | PDO configuration and native prepared statements in [config/database.php](config/database.php); parameterized queries are used across page handlers. |
| Registration and authentication | [pages/register.php](pages/register.php) hashes passwords and assigns the resident role. [pages/login.php](pages/login.php) verifies credentials and starts the authenticated session. |
| Input validation | Server-side checks for required fields, email format, lengths, selected document types, priorities, and status values in the relevant `pages/` handlers. |
| Error handling | Database exceptions are logged by `log_exception()` in [includes/functions.php](includes/functions.php); pages show a friendly message. |
| Access control | `require_login()` and `require_role()` in [includes/auth.php](includes/auth.php) protect private and official pages. |
| Request workflow and CRUD | Residents create and view requests; officials update request status; residents can cancel requests that are still submitted. See [pages/requests/](pages/requests). |
| Search and pagination | Request inbox filters and pages results in [pages/requests/index.php](pages/requests/index.php); inboxes show 50 records per page. |
| CSRF protection and output escaping | `csrf_token()`, `verify_csrf_token()`, and `e()` are in [includes/functions.php](includes/functions.php) and are used by forms and rendered output. |

## Main-page screenshots

Add screenshots captured from the running app before submitting. Use test accounts and hide personal details, email addresses, and request references.

- Login or registration page
- Resident dashboard
- Document request form with a document selected
- Resident request list
- Official request inbox and question inbox
- Official document management or announcement form

## Test cases and results

The dark-mode check and PHP syntax check have been verified. Other cases are marked pending rather than reported as passing; run them on the local XAMPP database and record the actual result before presentation.

| Test case | Input/action | Expected result | Actual result | Pass/Fail |
|---|---|---|---|---|
| Register account | New name, email, and matching valid password | Resident account is created | Not run | Pending |
| Duplicate registration | Register the same email twice | Duplicate email is rejected | Not run | Pending |
| Missing registration field | Leave name blank | Validation message; no account created | Not run | Pending |
| Invalid email | Enter malformed email | Validation message; no account created | Not run | Pending |
| Weak or mismatched password | Use a short password or mismatched confirmation | Validation message; no account created | Not run | Pending |
| Valid login | Correct registered email and password | Dashboard opens | Not run | Pending |
| Wrong password | Valid email, incorrect password | Error shown; access denied | Not run | Pending |
| SQL injection login | Enter `' OR '1'='1` as login input | Login is rejected; no database error shown | Not run | Pending |
| Submit a request | Select a document and enter a purpose | Request appears in the resident's list | Not run | Pending |
| Empty request purpose | Leave purpose blank | Validation message; request is not saved | Not run | Pending |
| Resident request privacy | Log in as a resident with another resident's request present | Resident sees only their own requests | Not run | Pending |
| Official-page access | Open an official inbox URL as a resident | Access is denied or redirected | Not run | Pending |
| Urgent question | Submit a question marked urgent | Question is saved with urgent priority | Not run | Pending |
| Update request status | Change a request as an official | Resident sees the updated status | Not run | Pending |
| Publish announcement | Post an announcement as an official | Announcement appears on the dashboard | Not run | Pending |
| Invalid CSRF token | Submit a form without a valid token | Submission is rejected | Not run | Pending |
| Search and pagination | Search/filter a queue with more than 50 records | Matching results and page navigation are shown | Not run | Pending |
| Dark theme preference | Switch to dark mode and reload | Dark theme remains selected | Dark theme applied and persisted after reload | Pass |
| PHP syntax check | Run `php -l` on all PHP files | No syntax errors | No syntax errors in 24 PHP files | Pass |

## Challenges and lessons learned

- Existing databases needed schema updates that could be rerun without deleting resident data.
- Residents and officials need different permissions, so access checks belong on the server—not only in the navigation.
- Long request queues need search, filters, and pagination to stay manageable.
- Document fees and requirements can change; the portal presents them as estimates and lets officials update the guidance.
