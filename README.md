# AI Support Chatbot

A portfolio-ready customer support chatbot for XAMPP. Customers chat in the browser, the server searches a Supabase PostgreSQL knowledge base, and a PHP service calls the OpenAI Responses API. Administrators manage articles, read conversations, and update support enquiries. The OpenAI key and the database password never reach the browser.

The demo business is fictional: **Lumen & Co.**, a home styling studio. Sample people, prices, and contact details are invented for the demo.

The original MariaDB files are still in `database/schema.sql` and `database/seed.sql`. The running application does not use them.

## 1. Requirements

- XAMPP with Apache and PHP 8.1 or newer
- PHP extensions: `pdo_pgsql`, `pgsql`, `curl`, `openssl`, `mbstring`, `json`
- A Supabase project
- Composer, if you want the generated `vendor/autoload.php`
- A modern browser
- An OpenAI API key only if you want live model replies

The app also runs with the built-in autoloader when `vendor/autoload.php` is missing.

## 2. Create a Supabase project

1. Sign in at [supabase.com](https://supabase.com) and create a project.
2. Wait until the database status is healthy.
3. Leave the default database name as `postgres`.
4. Choose a database password and store it somewhere safe. Supabase shows this password once.

This application connects with PDO. It does not use the Supabase anon key or the JavaScript client.

## 3. Copy the session pooler credentials

1. In the Supabase dashboard, open **Connect**.
2. Choose **Session pooler**, not the transaction pooler.
3. Copy the host, port, database, user, and password.

Use these values:

| Setting | Typical value |
| --- | --- |
| Host | `aws-0-<region>.pooler.supabase.com` |
| Port | `5432` |
| Database | `postgres` |
| User | `postgres.<project-ref>` |
| Password | the database password you chose |

Port `6543` is the transaction pooler. This app uses prepared statements, so it rejects port `6543` and expects the session pooler.

## 4. Enable PostgreSQL in XAMPP

XAMPP's PHP build does not enable `pdo_pgsql` by default.

1. Open `C:\xampp\php\php.ini`.
2. Enable both lines, with `pgsql` first:

```ini
extension=pgsql
extension=pdo_pgsql
```

3. Confirm these files exist:

- `C:\xampp\php\ext\php_pgsql.dll`
- `C:\xampp\php\ext\php_pdo_pgsql.dll`
- `C:\xampp\php\libpq.dll`

4. Restart Apache from the XAMPP Control Panel.

Check the driver from the project folder:

```bat
C:\xampp\php\php.exe -m
```

The list should include `pdo_pgsql` and `pgsql`. If PHP says the module could not be found, the DLL is missing or it does not match this PHP build (PHP 8.2, Visual C++ 2019, x64, thread-safe).

## 5. Configure .env

Copy the example file and edit the values:

```bat
copy .env.example .env
```

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | `local` shows the demo sign-in hint and development test mode. Use `production` for a public demo. |
| `APP_URL` | The address you open in the browser. |
| `DB_CONNECTION` | Must be `pgsql`. |
| `DB_HOST` | Session pooler host. |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | Session pooler user, including the project reference. |
| `DB_PASSWORD` | Database password. Quote it if it contains spaces or `#`. |
| `DB_SSLMODE` | `require` |
| `OPENAI_API_KEY` | Leave empty until you have a key. |
| `OPENAI_MODEL` | Model name sent to OpenAI. Default: `gpt-4o-mini` |

Do not commit `.env`. It is listed in `.gitignore`.

## 6. Import the PostgreSQL schema

From the project folder, review the connection without changing the database:

```bat
C:\xampp\php\php.exe database\postgresql\install.php
```

When it reports that none of the application tables exist, create them:

```bat
C:\xampp\php\php.exe database\postgresql\install.php --apply
```

`database/postgresql/schema.sql` creates the tables, keys, indexes, full-text search column, and `updated_at` triggers. It does not drop existing tables. If any application table is already present, the installer stops and changes nothing.

## 7. Seed the fictional demo data

`--apply` also runs `database/postgresql/seed.sql` after the schema. The seed inserts the demo administrator, categories, articles, sample customers, conversations, and enquiries. It stops before writing if `admins` already has rows.

The people and contact details are invented. The local demo password is `DemoAdmin!2026`.

## 8. Test the database connection

```bat
C:\xampp\php\php.exe tests\db-connection.php
```

A successful run prints the database name, the PostgreSQL version, and whether SSL is on. It does not print the host, user, or password.

Then run the application checks:

```bat
C:\xampp\php\php.exe tests\smoke.php
```

## 9. Configure the OpenAI API key

1. Create a key in the OpenAI platform.
2. Put it only in `.env`:

```env
OPENAI_API_KEY=your_key_here
OPENAI_MODEL=gpt-4o-mini
```

3. The next chat request reads the file. Apache does not need a restart.

The PHP service calls `POST https://api.openai.com/v1/responses` with structured JSON output and `store` set to false. The key is read on the server and is not written into JavaScript, HTML, or the admin screen.

If `OPENAI_API_KEY` is empty and `APP_ENV=local`, the chat uses **development test mode**. The banner says so, each generated reply is badged, and no OpenAI request is made. Answers are quoted from matching knowledge articles. If nothing matches, the assistant says it does not know.

If the key is empty and `APP_ENV=production`, the chat tells the customer the assistant is not configured. It does not invent a live AI reply.

## 10. Install Composer dependencies

Composer is used for the PSR-4 autoloader. There are no third-party packages. OpenAI is called with cURL.

```bat
C:\xampp\php\php.exe -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
C:\xampp\php\php.exe composer-setup.php
C:\xampp\php\php.exe composer.phar install
```

If Composer is already on your PATH, run `composer install` in the project folder.

## 11. Open the application

Start Apache from the XAMPP Control Panel. MySQL is not required for this application.

Customer chat:

[http://localhost/ai-support-chatbot/public/](http://localhost/ai-support-chatbot/public/)

The project root redirects to `public/`. Apache must have `mod_rewrite` enabled, which XAMPP does by default.

## 12. Open the admin desk

[http://localhost/ai-support-chatbot/public/admin](http://localhost/ai-support-chatbot/public/admin)

Local demo account, shown on the sign-in page only when `APP_ENV=local`:

- Email: `admin@example.com`
- Password: `DemoAdmin!2026`

Change that password in **Settings** before anyone else can reach the site. Set `APP_ENV=production` when you hide the demo hint. Customers cannot open `/admin` without a valid admin session.

## 13. Test the chatbot

1. Open the customer chat. You should see the welcome message.
2. Click **What are your prices?** With no API key, the reply is labelled development test mode and includes the published prices: free discovery call, £120 consultation, packages from £480.
3. Ask something the knowledge base does not cover, such as a named stylist. The reply should refuse to guess and offer **Contact support**.
4. Submit the support form. The confirmation says the enquiry was saved. Email and WhatsApp are delivered only after the SMTP and WhatsApp credentials in `.env` are set.
5. Sign in to the admin desk. The new enquiry is listed. Change its status. The dashboard counts come from the database.
6. Add, edit, deactivate, or delete a knowledge article, then ask the chat again.
7. Use the theme button for light and dark mode, and narrow the browser to check the phone layout.

## 14. Troubleshooting

**pdo_pgsql is not enabled.**  
Enable `extension=pgsql` and `extension=pdo_pgsql` in `C:\xampp\php\php.ini`, then restart Apache. The matching DLLs must be in `C:\xampp\php\ext`.

**The database connection failed.**  
Check the session pooler host, the user in the form `postgres.<project-ref>`, the database password, port `5432`, and `DB_SSLMODE=require`. A transaction-pooler host on port `6543` will be rejected. If Supabase says the tenant or password was rejected, reset the database password in **Project Settings → Database** and update `.env`.

**SSL or certificate errors.**  
Keep `DB_SSLMODE=require`. On Windows, a missing `libpq.dll` next to `php.exe` causes the PostgreSQL extension to fail before it can negotiate SSL.

**The database tables are missing.**  
Run `database\postgresql\install.php` and then, only if it reports no application tables, run it again with `--apply`.

**The installer refuses to continue.**  
One or more application tables already exist. The installer does not drop or overwrite them. Review the Supabase table list before doing anything else.

**Pages return 404 except the home page.**  
`mod_rewrite` or `AllowOverride` is off. In `httpd.conf`, the `htdocs` directory needs `AllowOverride All`, and `LoadModule rewrite_module` must be enabled. Restart Apache.

**Sign-in says the details were not recognised.**  
Import the seed. The local account is `admin@example.com` / `DemoAdmin!2026`. Five failed attempts from the same address pause sign-in for 15 minutes.

**The chat says the API key was rejected.**  
The key in `.env` is missing, expired, or does not have access to `OPENAI_MODEL`.

**The chat says it could not open a secure connection.**  
PHP's cURL CA bundle is missing. Point `curl.cainfo` in `C:\xampp\php\php.ini` at a current `cacert.pem`, then restart Apache.

**Charts are empty.**  
They show real rows. Import the seed or use the chat and the enquiry form so the tables contain data.

**I changed the public phone in Settings and the assistant still says the old one.**  
Update the contact knowledge article as well. The assistant is only allowed to use the approved profile and retrieved articles.

## What the desk can do

- Sign in and out, with hashed passwords, CSRF checks, and login rate limiting
- Read conversation transcripts and customer messages
- Add, edit, delete, search, and activate knowledge articles and FAQ categories
- Review support enquiries and set them to New, In Progress, Resolved, or Closed
- See conversation, question, unanswered, and enquiry charts from SQL
- Change the public business profile and the admin password

## Project layout

```text
app/Controllers    Page and form actions
app/Models         Database access with prepared statements
app/Services       OpenAI, retrieval, chat, auth, analytics
app/Middleware     Admin sign-in checks
app/Helpers        Escaping, URLs, CSRF, flashes
app/Views          Customer chat, support form, admin screens
config             App, database, and OpenAI settings
database           Original MariaDB files, plus postgresql/ for Supabase
public             Front controller, CSS, and JavaScript
routes/web.php     Route map
storage/logs       Error log
storage/cache      Reserved for cache files
```

## Security notes

Passwords use `password_hash()` and `password_verify()`. Queries use PDO prepared statements. Output is escaped. Admin and customer sessions are HTTP-only cookies. A customer token can only load that customer's conversations. Prompts are built on the server. Chat is limited to 20 messages in 10 minutes per customer. Technical errors are written to `storage/logs/app.log` with API keys, the database password, the SMTP password, and the WhatsApp token redacted.

## Limitations

- Enquiry email uses SMTP settings in `.env` (`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `NOTIFY_EMAIL`). WhatsApp uses the Cloud API (`WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_BUSINESS_ACCOUNT_ID`, `WHATSAPP_ADMIN_NUMBER`, and an approved `WHATSAPP_TEMPLATE_NAME` with five body variables: name, email, phone, message, submitted time). Until those values are set, the enquiry is saved and the admin desk shows the channel as not configured. No SMS provider is included. A retry never sends a channel that already succeeded.
- Development test mode quotes matching articles. It does not call a language model.
- Live replies still depend on a valid OpenAI key, model access, and outbound HTTPS.
- Knowledge search uses PostgreSQL full-text search, then ranks those active articles in PHP. Only the top excerpts are sent to OpenAI. Inactive articles are excluded.
- An answer that introduces a price, email, or phone number missing from the approved text is replaced with an "I do not know" reply.
- The original MariaDB database is left in place and is no longer used by this application.
