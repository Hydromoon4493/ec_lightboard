# EC Lightboard --- Installation Guide

EC Lightboard is a hosted PHP/MariaDB application that queues display jobs for a Raspberry Pi worker. The worker polls the hosted HTTPS API, compiles generated Arduino sketches and uploads them to an ESP32 driving three 48×48 LED panels.

## Architecture

-   **Hosted server:** PHP application, MariaDB database and job API.
-   **Raspberry Pi:** Python worker and Arduino CLI.
-   **ESP32:** Runs generated FastLED firmware.
-   **Optional development machine:** XAMPP or another local PHP environment.

The hosted server does not need direct access to the Pi. The Pi initiates HTTPS requests to the server.

## 1. Requirements

### Hosted server

-   PHP and a compatible MariaDB database.
-   HTTPS enabled.
-   PHP database access (PDO MySQL).
-   Image processing dependencies required by the application; verify ImageMagick support if used by the deployed image pipeline.
-   Database credentials and permission to create tables.

The extracted production schema uses `utf8mb4_uca1400_ai_ci`, a MariaDB collation. Use a MariaDB version supporting this collation. MySQL 8 is not a drop-in target without adapting and testing the schema.

### Raspberry Pi

-   Python 3.
-   Arduino CLI installed at `/usr/local/bin/arduino-cli`, or configured accordingly.
-   ESP32 Arduino core installed.
-   FastLED library installed.
-   USB access to the ESP32.
-   Outbound HTTPS access to the hosted application.

### Hardware

-   Raspberry Pi.
-   ESP32 board.
-   Three 48×48 LED panels and suitable power supply.
-   Existing verified wiring and panel configuration.

## 2. Install the hosted application

Upload or deploy the repository to your hosting environment. Configure the public web root to serve the `web/` directory.

Existing deployment URL:

    https://lightshow.etowndb.com/ec_lightboard/web/

For another deployment, use its own HTTPS URL and update the worker API base URL accordingly.

## 3. Create and initialize the database

Create a new, empty MariaDB database using your hosting control panel or database administrator. Do not use the production database for initial import testing.

Import `schema.sql` into the selected empty database using Beekeeper Studio, phpMyAdmin, or the MariaDB command line.

Example (run locally with appropriate connection options):

    mariadb -h YOUR_HOST -u YOUR_USER -p YOUR_DATABASE < schema.sql

The file creates nine tables:

-   `roles`
-   `users`
-   `customDisplay`
-   `customDisplayFrames`
-   `presetDisplay`
-   `presetDisplayFrames`
-   `display_jobs`
-   `lightboard_state`
-   `schedule`

It preserves the extracted table definitions, keys, constraints and collations. Production rows and auto-increment counters are excluded. No views, triggers, procedures or functions were reported in the source database.

### Important: initial data is not yet finalized

`schema.sql` contains structure only. Before relying on a fresh installation, determine and document:

-   Required role IDs and names.
-   Initial `lightboard_state` row, if required.
-   Default preset images and frames, if required.
-   Supported first-administrator creation procedure.

Do not copy production user accounts, password hashes or personal data. Do not invent role IDs or initial state values without checking the application code. A separate `seed.sql` may be added after verification.

## 4. Configure PHP

Copy the example configuration:

    web/includes/config.php.example
    -> web/includes/config.php

Keep the real configuration out of version control.

Edit the database and board settings to match your environment. Typical database values:

    host: your database host
    port: 3306 (or the actual host-provided port)
    database: your database name
    username: your database username
    password: your database password

The supplied example's port entry should be corrected to valid PHP syntax before use, for example:

    'port' => 3306,

Confirm the actual array structure in your checked-out file before editing.

Set board paths, Arduino CLI path, serial port, board FQBN and timeout as required by the application. The previously supplied example used:

-   Sketch path: `/home/lightboard/Documents/ec_lightboard/sketches`
-   Arduino CLI: `/usr/local/bin/arduino-cli`
-   Serial port: `/dev/ttyUSB0`
-   FQBN: `esp32:esp32:esp32`
-   Timeout: 300 seconds
-   Image dimensions: 48×48
-   Maximum upload size: 8 MiB
-   Automatic resizing: enabled

These are configuration examples, not guaranteed values for every Pi or ESP32.

Set a strong, random Pi authentication token in the PHP configuration and use the same token in the worker. Never commit real credentials or tokens.

## 5. Install Arduino tooling on the Pi

Install Arduino CLI using the official Arduino instructions, then verify:

    arduino-cli version
    arduino-cli core update-index
    arduino-cli core install esp32:esp32
    arduino-cli lib install FastLED

Verify connected boards:

    arduino-cli board list

Confirm the correct serial port and FQBN. The ESP32 core installation may vary by Arduino CLI version; if necessary, configure the official ESP32 package index according to Arduino's ESP32 installation instructions.

Ensure the Pi user can access the serial device. On many Linux systems this requires membership in the appropriate serial-access group (often `dialout`) and a new login. Verify your distribution's configuration.

Create the sketch directory if needed:

    mkdir -p /home/lightboard/Documents/ec_lightboard/sketches

## 6. Install the Python worker

Clone or copy the repository to the Pi.

    cd /home/lightboard/Documents/ec_lightboard
    python3 -m venv .venv
    .venv/bin/python -m pip install --upgrade pip

The current worker uses Python's standard library for its core HTTP and process operations. If a comment-only `requirements.txt` is present, installing it is optional:

    .venv/bin/python -m pip install -r requirements.txt

This does not establish the dependencies of `png_to_fastled.py`; inspect that utility separately if you intend to run it on the Pi.

## 7. Configure the worker

Review the settings in `worker.py`:

-   Hosted API base URL.
-   Authentication token.
-   Arduino CLI executable.
-   Sketch directory and sketch name.
-   Serial port.
-   ESP32 FQBN.
-   Polling and retry settings.
-   Compile/upload timeout.

The existing worker was supplied with a fixed hosted API URL and token setting. If the worker is updated to read `LIGHTBOARD_PI_TOKEN`, export it before running:

    export LIGHTBOARD_PI_TOKEN='YOUR_PI_TOKEN'
    .venv/bin/python worker.py

This environment variable works only after the corresponding worker code change is applied. If your current worker still uses a Python constant, configure it securely according to that version instead. Do not expose the token in source control, shell history or logs.

The worker should authenticate using the same token expected by the PHP API.

## 8. Start and test

1.  Confirm the hosted application loads over HTTPS.
2.  Confirm the database connection works.
3.  Complete verified initial role/admin setup.
4.  Connect the ESP32 to the Pi.
5.  Verify the serial port and Arduino CLI.
6.  Start the worker.
7.  Submit a small test display through the web application.
8.  Confirm the worker claims the job, compiles the sketch, uploads it and reports completion.

Expected worker behavior:

-   Polls the hosted API for jobs.
-   Downloads or receives generated sketch content.
-   Writes the sketch to the configured directory.
-   Compiles and uploads using Arduino CLI.
-   Reports success or failure and logs to the hosted API.
-   Retries network errors with backoff.

## 9. Optional: run as a systemd service

After confirming manual operation, create `/etc/systemd/system/ec-lightboard.service`:

    [Unit]
    Description=EC Lightboard worker
    After=network-online.target
    Wants=network-online.target

    [Service]
    Type=simple
    User=lightboard
    WorkingDirectory=/home/lightboard/Documents/ec_lightboard
    EnvironmentFile=/etc/ec-lightboard/worker.env
    ExecStart=/home/lightboard/Documents/ec_lightboard/.venv/bin/python /home/lightboard/Documents/ec_lightboard/worker.py
    Restart=on-failure
    RestartSec=10

    [Install]
    WantedBy=multi-user.target

Adjust the username and paths to the actual installation. If using an environment-based token, store it in `/etc/ec-lightboard/worker.env`, readable only by the service user and root, for example:

    LIGHTBOARD_PI_TOKEN=YOUR_PI_TOKEN

Do not use this service token mechanism until the worker supports the environment variable.

Enable the service:

    sudo systemctl daemon-reload
    sudo systemctl enable --now ec-lightboard.service
    sudo systemctl status ec-lightboard.service

View logs:

    journalctl -u ec-lightboard.service -f

## 10. Optional local development with XAMPP

Local XAMPP is not required for the hosted installation or Pi worker.

-   Place the repository in your local web directory.
-   Create a separate local MariaDB database.
-   Import `schema.sql`.
-   Copy and configure `web/includes/config.php`.
-   Use local credentials, not production credentials.
-   Verify the local MariaDB version supports the schema's collations.
-   Do not point local development at production unless explicitly authorized.

A local XAMPP database may use an older MariaDB version and reject `utf8mb4_uca1400_ai_ci`; upgrade to a compatible MariaDB version or create and test a deliberately adapted local schema.

## 11. Troubleshooting

### Database import fails on collation

Check:

    SELECT VERSION();

Use a MariaDB release supporting `utf8mb4_uca1400_ai_ci`. Do not silently replace collations in the production schema.

### PHP database connection fails

Verify host, port, database name, username, password, PDO MySQL support and hosting firewall permissions.

### Worker receives unauthorized responses

Verify the hosted token and worker token match, and that the API URL is correct. Never publish the token.

### Arduino CLI cannot find the board

Run:

    arduino-cli board list

Check USB connection, permissions, serial port and installed ESP32 core.

### Compilation fails

Verify ESP32 core, FastLED version, FQBN, generated sketch and compile logs. Ensure the configured timeout is adequate.

### Upload fails

Check serial permissions, cable, board selection, port and any other process using the port.

### Fresh installation cannot create users or display presets

Check whether required role, initial board state or preset data has been seeded. The current schema does not contain those rows.

## 12. Security and maintenance

-   Use HTTPS for all worker API requests.
-   Keep PHP configuration, passwords and tokens out of Git.
-   Use separate production and test databases.
-   Restrict database permissions to what the application needs.
-   Back up production before schema changes.
-   Do not commit production data exports.
-   Review uploaded files and image processing limits.
-   Rotate credentials if exposed.
-   Test schema changes on an empty or disposable database first.

## Installation status / remaining verification

-   [x] Extract nine production table definitions.
-   [x] Create structure-only `schema.sql`.
-   [ ] Test schema import on compatible MariaDB.
-   [ ] Confirm exact supported MariaDB version.
-   [ ] Verify role definitions and initial board state.
-   [ ] Document or add safe seed data if required.
-   [ ] Verify first administrator setup.
-   [ ] Verify hosted image-processing dependencies.
-   [ ] Fix and validate `config.php.example` port syntax.
-   [ ] Implement and test environment-based worker token, if desired.
-   [ ] Confirm Python utility dependencies.
-   [ ] Test end-to-end job processing on the Pi and ESP32.
-   [ ] Verify systemd deployment with actual paths and permissions.

This guide reflects the supplied repository configuration and database definitions. It has not been validated through a complete fresh installation. Existing production operation does not by itself prove that an empty installation is ready without seed data.
