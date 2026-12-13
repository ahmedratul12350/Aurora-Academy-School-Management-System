> **Parent/child release:** First follow [PARENT_CHILD_DATABASES.md](PARENT_CHILD_DATABASES.md) to initialize the parent registry and configure the new parent settings. School setup, imports and credentials below apply to the child databases. Saved registry rows supersede the former PHP school/domain map.

# Database and website/API mapping

## Provided website database tables

`database/website-schema.sql` contains the 21 school-level tables supplied in
`web_table_structute.docx`. Run the ordinary school upgrade through `setup.php`
or `php bin/install.php` for each registered school. The installer creates any
missing supplied tables and keeps existing definitions and data. Import school
records into the child database already associated with that school's hostname.
If the school already has these tables in another database on the same server,
register that database as the child and install the portal tables alongside them.

The app looks up active `school_info` records by `dbname`. Set
`SCHOOL_WEB_MASTER_DB` if the master table is outside the existing parent
database, and grant the parent registry account SELECT on it. The Word document's
master definition has a trailing comma and lacks a key for its auto-increment
column. Use the schema owner's actual database or SQL export to provide this
table. Hostname routing continues to use the portal's parent registry.

The public website reads published notices, news and events, banners, galleries,
staff and committee members, speeches, school pages and menus, footer content,
public alerts, and academic material from the supplied tables. Public academic
downloads include calendars, routines, syllabuses, homework, and public exam
results. Portal account records and individual results still use their existing
tables. Public file and image paths can be absolute HTTP(S) URLs or relative
paths. Set `SCHOOL_WEB_ASSET_BASE` to the public URL of the original media
directory when relative paths refer to media hosted elsewhere. The template
record provides a name as API metadata.

Footer submissions are saved in `_web_feedback_manager` through `POST feedback`.
Staff can read them under **Website feedback**. New feedback that requires Unicode
uses a reversible UTF-8 representation in the supplied Latin-1 columns. The
staff view decodes it and displays the original text. The contact page uses the
existing **Message inbox**. The language switch translates the public interface,
including the student and applicant pages. It displays database-authored content
in the language in which it was saved.

Each school has its own MySQL database and the same table structure. The default databases are `shahid_school` and `aurora_school`. The browser and Postman call `api/index.php`, which uses PDO to connect to the child database selected by the parent registry.

| Website action | REST endpoint | Main table(s) |
| --- | --- | --- |
| Load homepage | GET site | `_web_*` website content tables, settings, branding, slides, classes, leaders, notices, gallery |
| Log in | POST auth/login | users, students, api_tokens, login_attempts |
| Sign out | POST auth/logout | api_tokens |
| Create applicant account | POST auth/register | users |
| Submit admission | POST applications | programs, applications |
| Review admission | PATCH applications/ID | applications, audit_events |
| Create student account | POST students | students + users in one transaction |
| Show private dashboard | GET me/dashboard | authenticated user, linked student, own applications/attendance |
| Record attendance | POST/PATCH attendance | attendance |
| Publish result | POST results; PATCH exams/ID | results, exams |
| Read own results | GET me/results | results joined with published exams |
| Contact form | POST messages | messages |
| Footer feedback | POST feedback | _web_feedback_manager |
| Staff feedback inbox | GET feedback | _web_feedback_manager |
| Admin message inbox | GET/PATCH messages | messages |
| Upload academic document | POST files | uploads + file under protected storage |
| Publish syllabus | POST resources | resources, uploads |
| Class/exam schedule | GET routines | routines |
| Online class | GET lessons | lessons |
| Issue fee invoice | POST invoices | invoices |
| Record money received | POST payments | payments + invoice status, transactionally |
| Admin counts | GET dashboard | live COUNT queries |
| Audit history | GET audit | audit_events |

Other content tables are pages and teachers. Generic public writes are never permitted. An administrator must sign in and publish approved records.

## See changes in phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. Select the database for the hostname used in Postman.
3. Send a create/update request in Postman.
4. Browse the corresponding table to see that same saved row.
5. Refresh the website to see published changes.

Useful read-only queries:

```sql
USE shahid_school;
SELECT id, name, email, role, active FROM users;
SELECT id, title, kind, status, published_at FROM notices ORDER BY id DESC;
SELECT id, name, email, subject, status, created_at FROM messages ORDER BY id DESC;
SELECT id, reference, student_name, status FROM applications ORDER BY id DESC;
SELECT id, user_id, student_id, name, class_id FROM students;
SELECT id, user_id, expires_at, created_at FROM api_tokens;
```

The login response's raw access_token is the value Postman must send. The token_hash column is a one-way hash and will not match the raw token. Password hashes are also intentionally different from the entered password.

Foreign keys protect referenced data. For example, a class used by a student cannot be deleted, and an invoice with recorded receipts cannot be edited or deleted. A student's numeric row ID and their school-assigned student_id string are separate values; the Postman environment distinguishes them.

No operational test dataset is imported by setup. The integration test creates records only in its separately configured disposable database. Export the actual school database with phpMyAdmin when moving your installation, and copy protected uploaded files separately.
