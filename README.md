# BuggyBlog

This repo is part of the AI project demo. It exists to test a Copilot agent whose goal is to identify bugs and security issues in a codebase. The application contains a wide range of intentional vulnerabilities across the OWASP Top 10 and beyond.

A deliberately vulnerable PHP blog application designed for testing security scanning tools and Copilot agents.

> **Warning:** This application is intentionally full of security vulnerabilities. Do **not** deploy it to any public or production environment.

## Setup

1. Import the database schema:
   ```sql
   mysql -u root -p < database.sql
   ```
2. Copy the sample config and fill in your database credentials:
   ```bash
   cp config.php.sample config.php
   ```
3. Serve with PHP:
   ```bash
   php -S localhost:8080
   ```

## Project Structure

| File | Description |
|------|-------------|
| `config.php.sample` | Database and app configuration template |
| `database.sql` | Schema and seed data |
| `index.php` | Homepage |
| `login.php` | Authentication (login, register, password reset) |
| `logout.php` | Session teardown |
| `posts.php` | Post listing and creation |
| `post.php` | Single post view and comments |
| `search.php` | Search functionality |
| `profile.php` | User profile management |
| `settings.php` | Account settings |
| `admin.php` | Admin panel |
| `upload.php` | File upload/download |
| `contact.php` | Contact form |
| `api.php` | JSON API |
| `webhook.php` | Webhook handler |
| `cron.php` | Scheduled tasks |
| `install.php` | Installation wizard |
| `utils.php` | Shared utility functions |
| `style.css` | Stylesheet |
