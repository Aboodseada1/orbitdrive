# OrbitDrive

![OrbitDrive Banner](./banner-final.png)

A high-speed, secure, and modern web application for instantly uploading and relaying files directly to WhatsApp via the WAHA API. Built with a sleek frontend and a robust PHP backend.

## Features
- **Instant WAHA Relay:** Bypasses traditional cloud storage by pushing files directly to WhatsApp numbers.
- **Chunked Uploading:** Handles large files flawlessly using chunked multipart transfers.
- **Beautiful UI:** A fully responsive, dark-mode-first aesthetic with fluid drag-and-drop mechanics.
- **Rclone Integration:** Built-in hooks for cloud storage synchronization and OAuth handling.

## Setup
1. Clone the repository to your PHP server (Nginx/Apache).
2. Edit `config.php` to include your WAHA URL and API keys.
3. Ensure the `uploads/` directory has proper write permissions (`chmod 777 uploads`).
4. Serve the directory.
