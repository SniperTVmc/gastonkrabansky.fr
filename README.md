# gastonkrabansky.fr

My personal website, developed with PHP and hosted on a shared hosting platform.
The website showcases my portfolio, skills, and projects, allowing visitors to learn more about my work and background.
It is designed to be responsive and user-friendly, providing visitors with an engaging experience across different devices.

## Features
- Portfolio showcase
- Skills and expertise section
- Projects and case studies
- Contact form with hCaptcha, database-backed admin inbox, and reusable notifications
- Responsive design for mobile and desktop users

## Installation
To set up the website on your own server, follow these steps:
1. Ensure that your server supports PHP 8+ with PDO MySQL and Apache `mod_rewrite`.
2. Clone the repository to your local machine:
   ```bash
   git clone https://github.com/gastonkrabansky/gastonkrabansky.fr.git
   ```
3. Upload the files to your web server using FTP or any other preferred method.
4. Prepare the database by creating a new MySQL database, and then run the following SQL command to create the necessary tables:
    ```sql
   CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

   CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(120) NOT NULL,
        `email` VARCHAR(254) NOT NULL,
        `subject` VARCHAR(190) NOT NULL,
        `message_type` VARCHAR(32) NOT NULL,
        `message` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `read_at` DATETIME NULL,
        INDEX `idx_contact_messages_read_created` (`read_at`, `created_at`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

   CREATE TABLE IF NOT EXISTS `notifications` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NOT NULL,
        `type` VARCHAR(64) NOT NULL,
        `title` VARCHAR(190) NOT NULL,
        `message` TEXT NOT NULL,
        `link` VARCHAR(512) NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `read_at` DATETIME NULL,
        INDEX `idx_notifications_user_read_created` (`user_id`, `read_at`, `created_at`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
   ```
   `user_id` identifies the notification recipient without a foreign key, so this table remains compatible with the existing `users` table engine and ID definition.
   Get your hashed password using the following command:
   ```bash
   php -r "echo password_hash('your_password', PASSWORD_ARGON2ID);"
   ```
   Replace `your_password` with your desired password. Copy the output and insert it into the `password` field of the `users` table for your user.
5. Copy the `.env.example` file to `.env`, update the database credentials, and set the hCaptcha site key and secret key. The contact form uses hCaptcha verification directly and stores submissions in `contact_messages`; it creates a separate notification for each admin user in `users`.
6. Configure the web server document root to this repository directory, enable Apache `mod_rewrite`, and allow `.htaccess` overrides. Existing files such as assets are served directly; application routes are dispatched through `index.php`.

## Help and Support
If you encounter any issues or need assistance,
please feel free to reach out via the contact form on the website or open an issue in the GitHub repository.
I will do my best to respond promptly and provide the necessary support.
