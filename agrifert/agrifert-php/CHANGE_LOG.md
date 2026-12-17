# Agrifert Change Log

All notable changes to this project are documented here.

## Soil test inputs, more fertilizers and printable bill

- `data/catalog.php` gains 11 products: zinc sulphate, ferrous sulphate,
  copper sulphate, manganese sulphate, borax, sulphur 90% WDG, agricultural
  lime, gypsum, ammonium sulphate, potassium sulphate (SOP) and humic acid.
  Run `setup.php?force=1` (or add the items in admin) to load them into the DB.
- `advisor.php` now has a soil-test section based on the soil health card:
  pH, organic carbon, available N, P and K, sulphur, zinc, iron, copper,
  manganese and boron. EC is left out. Values are optional and stay in the URL.
- `advisor_soil_test()` and `advisor_test_params()` in `includes/functions.php`
  classify each value as low, medium, high (or sufficient for micronutrients)
  using the card limits. The plan page shows a report table with a short action.
- `advisor_plan()` takes an optional `$testValues` array. A low value adds the
  matching product (lime for low pH, gypsum for high pH, ammonium sulphate for
  low N on high-pH soil) and explains why. Duplicate products are skipped.
- New `bill.php` prints a bill for any order: shop details, bill number,
  customer address, item table with rate and amount, subtotal, delivery,
  total, payment and status. It has a Print button and auto-prints with
  `?print=1`. `order-success.php` and `account.php` link to it.
- New English, Hindi and Kannada text for the test section, reasons and bill.

## Soil advisor: season and months-completed inputs

- `advisor.php` now asks for four things: soil, crop, season (Kharif / Rabi /
  Summer) and the months completed since sowing (0 = just sown). The plan is
  built for that stage, and the page shows the stage name and what to do in it.
- `data/advisor.php` gains `seasons`, `stages`, `crop_cycle` and `season_step`.
  Every crop has a month-by-month list of stages (basal, vegetative, flowering,
  fruiting, maturity), each with its own products and reasons.
- `advisor_plan()` takes two new optional arguments, `$seasonKey` and `$months`.
  Old calls with two arguments still work and fall back to the crop's own season
  and month 0.
- One extra "season step" product is added for the weather (trichoderma in
  kharif, mop in rabi, vermicompost in summer). It is skipped once the crop is
  in the maturity stage.
- New reason keys: `adv_reason_nitrogen`, `adv_reason_finish`,
  `adv_reason_season`. Fixed the doubled word in `adv_reason_organic` and
  `adv_reason_micro` ("Red soil soil").
- New labels in English, Hindi and Kannada; "Add all four to cart" is now
  "Add all to cart" because the number of items changes by stage.

## [2.0.0] - 2024-01-15

### Added
- AI Farming Assistant chatbot feature
- Plant Disease Scanner with image upload
- Python FastAPI backend service for AI features
- Real-time disease detection using image analysis
- Multi-language support (English, Hindi, Kannada)
- Session-based chat history
- Product recommendations in chat responses
- Admin feedback system for AI responses
- Rate limiting for AI features
- Image upload validation and storage

### Fixed
- PHP parse errors in ai-chat.php and ai-scan.php endpoints
- Syntax errors in assistant.php JavaScript
- Improved error handling for AI service calls
- Better session management for anonymous users

### Security
- CSRF protection on all AI endpoints
- Token-based authentication for AI service
- Input sanitization and validation
- Secure file upload handling
- No exposed API keys in frontend

### Database
- Added ai_chat_history table
- Added plant_disease_reports table
- Added ai_feedback table
- Added role column to users table

### Configuration
- AI service URL configuration
- AI service token authentication
- Rate limiting configuration
- Upload limits configuration
- Admin email configuration

### Dependencies
- PHP 8.3+ with extensions: pdo, mysqlnd, pdo_mysql, mbstring, json
  (curl is optional — the AI client falls back to PHP's HTTP stream wrapper)
- Python 3.12+ with FastAPI, Uvicorn, Pillow, NumPy
- MariaDB/MySQL database
- Node.js (optional, for frontend tooling)

### Deployment
- Added setup.php for database initialization
- Added ai_features.sql for database schema
- Added .env example for Python service
- Added requirements.txt for Python dependencies
- Added run.py for Python service management


## Admin catalogue with photos

- New `admin.php` — list, search, add, edit and delete products, with a photo
  upload for each item. Admins only (role column or `ADMIN_EMAILS`).
- New `includes/admin-catalog.php` — validation, upload, save/delete and
  dashboard statistics helpers.
- New `sql/admin_catalog.sql` — additive only: `products.image_path`,
  `products.updated_by`, `products.updated_at`. Run by `setup.php`.
- `product_art()` now renders an uploaded photo when one exists, falling back
  to the SVG artwork otherwise, so cards, product pages and the admin list all
  show the real picture.
- `includes/header.php` — "Admin" link for administrators (desktop + mobile).
- `uploads/products/` created with a restrictive `.htaccess`.
- New `admin_*` and `nav_admin` keys in `lang/en.php`, `lang/hi.php`,
  `lang/kn.php`.

## Removed the plant disease scanner, assistant is now key-free

- Deleted `scanner.php`, `api/ai-scan.php`, `uploads/plant_scans/`,
  `python-ai/app/disease_detection.py` and `disease_knowledge.py`.
- `/v1/detect` removed from the FastAPI service; `/v1/chat` and `/health` stay.
- `plant_disease_reports` removed from `sql/ai_features.sql`. The table is left
  untouched in an existing database (nothing is dropped automatically).
- Chat scanner helpers removed from `includes/ai-client.php`, `config/config.php`
  and the `scanner_*` language keys removed from all three languages.
- Assistant works with **no third-party API key**: `AI_PROVIDER=local` answers
  from `python-ai/app/knowledge.py`; an LLM is still optional.
- `requirements.txt` is now just `fastapi` + `uvicorn[standard]` (no Pillow or
  NumPy needed).

## Admin sign-in, order monitor, icon picker

- New `admin-login.php`: dedicated staff sign-in with role check, its own
  five-attempt lockout, a clear refusal for customer accounts, and a whitelist
  for the post-login destination (no open redirects).
- New `admin-orders.php` + `includes/admin-orders.php`: order list with stats,
  status filter and search; single-order view with items (photo or icon),
  delivery address, totals; status changes (pending/paid/shipped/delivered/
  cancelled) through a CSRF-protected POST.
- `admin_require()` now sends guests and non-admin customers to
  `admin-login.php` instead of the customer login; new `admin_user_is_admin()`
  checks a user row before the session exists.
- `admin.php`: the artwork `<select>` became clickable icon tiles showing the
  actual drawn artwork, the tone select stays, and a new item pre-selects the
  icon matching its category. The orders stat links to the new page.
- `header.php`: **Orders** link for administrators (desktop + mobile).
- New language keys in English, Hindi and Kannada; new CSS for chips, the
  order detail layout and the icon picker.

## [2.0.1] - 2026-12-12

### Fixed
- `includes/ai-client.php`: the AI call no longer needs the PHP cURL
  extension. It uses cURL when present, and PHP's HTTP stream otherwise, so a
  default XAMPP install cannot stop the assistant page with
  `Call to undefined function curl_init()`. `ai_call()` always returns an
  array with `ok`, and never throws a fatal error.
- `python-ai/run.py`: `start` passed `--log-file` and `--access-log <path>` to
  uvicorn. Uvicorn accepts neither, so the service never started. The output
  now goes to `python-ai/runtime/ai.log` directly and access logging is off.
- `python-ai/run.py`: `status` and `stop` called `os.kill(pid, 0)`, which ends
  the process on Windows. A new `_pid_alive()` uses the Windows API there.
  `stop` uses `taskkill` on Windows.
- `python-ai/run.py`: finds the virtualenv python in `Scripts\` on Windows
  (not only `bin/`), reports the real python path in the manual hint, and
  prints the last log lines when the start fails.

### Changed
- `assistant.php` and `README.md`: the offline note says to open a terminal in
  `python-ai/` before `python run.py start`. The README has a PowerShell
  example for Windows.

## [2.1.0] - 2026-12-12

### Changed — assistant answers
- `python-ai/app/knowledge.py`: the local engine was a keyword match on five
  topics, so every crop question got the same paragraph. It is now a composer:
  it detects the crop (wheat, rice, cotton, maize, tomato, onion, chilli,
  sugarcane) and the intent (fertiliser, irrigation, pest, disease, sowing,
  harvest, soil, organic, price). The reply mixes the crop fact, general
  guidance, two tips and a follow-up question, so each question gets a
  different answer. It keeps the crop and the intent across the chat, so
  "and water?" after "wheat fertiliser" still answers about wheat.
- `python-ai/app/chatbot.py`: the local reply now comes from the composer and
  returns two follow-up suggestions. Fixed the `gemimi` typo in the Gemini URL
  check and the deprecated `log.warn` call.
- `assistant.php`: replies keep their line breaks, and the two follow-up
  suggestions show as clickable chips under the answer.
