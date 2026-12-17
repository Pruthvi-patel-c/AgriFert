<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| AgriFert configuration
|--------------------------------------------------------------------------
| Edit the database values below to match your MySQL / MariaDB server.
| You can also set them as environment variables (DB_HOST, DB_NAME, ...).
*/

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'agrifert');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

define('APP_NAME', 'AgriFert');
define('APP_URL', rtrim(getenv('APP_URL') ?: '', '/'));

/* Prices are whole rupees. */
define('SHIPPING_FLAT', 59);
define('FREE_SHIPPING_AT', 999);

define('SESSION_NAME', 'agrifert_session');

/* Set to false once the shop is live on HTTPS. */
define('COOKIE_SECURE', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

/*
|--------------------------------------------------------------------------
| AI services (Agrifert 2.0)
|--------------------------------------------------------------------------
| PHP never talks to an LLM or a model directly — it calls the local Python
| FastAPI service in `python-ai/`. Override any of these with environment
| variables. Keep AI_SERVICE_TOKEN identical to python-ai/.env.
*/
define('AI_SERVICE_URL', rtrim(getenv('AI_SERVICE_URL') ?: 'http://127.0.0.1:8000', '/'));
define('AI_SERVICE_TOKEN', getenv('AI_SERVICE_TOKEN') ?: 'change-me-agrifert-ai-token');
define('AI_SERVICE_TIMEOUT', (int) (getenv('AI_SERVICE_TIMEOUT') ?: 15));

/* Rate limits per signed-in user or guest session. */
define('AI_RATE_CHAT_MAX', 20);      /* messages per 5 minutes  */
define('AI_RATE_CHAT_WINDOW', 300);


/* How many past messages are sent to the model for context. */
define('AI_CONTEXT_MESSAGES', 10);

/* Emails that may open /admin/. Comma-separated. */
define('ADMIN_EMAILS', getenv('ADMIN_EMAILS') ?: 'admin@agrifert.example');
