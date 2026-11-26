# OrbitDrive

![OrbitDrive Banner](./banner-final.png)

A web app that uploads files and relays them to WhatsApp numbers through the [WAHA](https://waha.devlike.pro/) HTTP API. Plain PHP backend, no framework.

## Features

- **WAHA relay:** the server forwards uploaded files to WhatsApp through your own WAHA instance, with no cloud storage in between
- **Multi-file uploads:** send several files at once, with a configurable size cap (`MAX_FILE_MB`, default 50)
- **Responsive UI:** dark-mode first, drag and drop
- **rclone OAuth helpers:** `rclone-oauth/start.php` and `callback.php` for cloud storage hooks

## Tech stack

PHP 8.x (no Composer dependencies), Nginx or Apache, a running WAHA instance.

## Project layout

| File | Purpose |
|------|---------|
| `index.php` | Upload UI |
| `send.php` | Receives uploads and relays them to WAHA |
| `config.php` | Settings (placeholders only in this repo) |
| `rclone-oauth/` | OAuth start and callback helpers |

## Setup

1. Clone the repo into your web root:
   ```bash
   git clone https://github.com/Aboodseada1/orbitdrive.git
   ```
2. Edit `config.php` with your own values:

   | Key | Meaning |
   |-----|---------|
   | `WAHA_URL` | Base URL of your WAHA instance |
   | `WAHA_API_KEY` / `WAHA_API_KEY_PLAIN` | WAHA API key (hashed and plain forms) |
   | `WAHA_SESSION` | WAHA session name, default `default` |
   | `MAX_FILE_MB` | Upload size cap in MB |

   Keep your real keys on the server only. Never commit them to a public repo.
3. Create the uploads directory and give the web server user write access, without making it world-writable:
   ```bash
   mkdir -p uploads
   sudo chown www-data:www-data uploads   # use your web server user
   sudo chmod 755 uploads
   ```
   Do not use `chmod 777`. If the web user and your user share a group, `chmod 775` is enough.
4. Serve the directory over HTTPS.

## Usage

Open the site, drop a file, enter the destination WhatsApp number and send. The file is saved to `uploads/` and passed to WAHA, which delivers it from your configured session.

## Tests

There is no automated test suite yet. Test manually against a WAHA session you control.
