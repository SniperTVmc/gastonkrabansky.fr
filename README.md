# gastonkrabansky.fr

My personal website, developed with PHP and hosted on a shared hosting platform.
The website showcases my portfolio, skills, and projects, allowing visitors to learn more about my work and background.
It is designed to be responsive and user-friendly, providing visitors with an engaging experience across different devices.

## Features
- Portfolio showcase
- Skills and expertise section
- Projects and case studies
- Contact form for inquiries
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
   ```
   Get your hashed password using the following command:
   ```bash
   php -r "echo password_hash('your_password', PASSWORD_ARGON2ID);"
   ```
   Replace `your_password` with your desired password. Copy the output and insert it into the `password` field of the `users` table for your user.
5. Copy the `.env.example` file to `.env` and update the database credentials.
6. Configure the web server document root to this repository directory, enable Apache `mod_rewrite`, and allow `.htaccess` overrides. Existing files such as assets are served directly; application routes are dispatched through `index.php`.

## Help and Support
If you encounter any issues or need assistance,
please feel free to reach out via the contact form on the website or open an issue in the GitHub repository.
I will do my best to respond promptly and provide the necessary support.
