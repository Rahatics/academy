# Installation Guide

## Prerequisites

- PHP 8.0 or higher
- Composer
- MySQL or MariaDB
- XAMPP (recommended for Windows)

## Installation Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd saium-shilpigosthi
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Create environment file**
   ```bash
   cp .env.example .env
   ```

4. **Generate application key**
   ```bash
   php artisan key:generate
   ```

5. **Configure database**
   Update the `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=saium_shilpigosthi
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. **Create database**
   ```sql
   CREATE DATABASE saium_shilpigosthi;
   ```

7. **Run migrations**
   ```bash
   php artisan migrate
   ```

8. **Seed the database (optional)**
   ```bash
   php artisan db:seed
   ```

9. **Start the development server**
   ```bash
   php artisan serve
   ```

10. **Access the application**
    Open your browser and navigate to `http://localhost:8000`

## Admin Panel

The admin panel can be accessed at `http://localhost:8000/admin`

## Testing

To run tests:
```bash
php artisan test
```

## Configuration

- Organization information can be configured in `config/saimum.php`
- Application status options are defined in the same file
- Social media links are also configured there

## Directory Structure

```
app/                    # Application logic
  Http/                 # Controllers, middleware
  Models/               # Eloquent models
  Services/             # Business logic services
  Helpers/              # Helper functions
bootstrap/              # Application bootstrap
config/                 # Configuration files
database/               # Migrations, seeders, factories
docs/                   # Documentation
public/                 # Public assets
resources/              # Views, assets
  views/                # Blade templates
    admin/              # Admin panel views
    layouts/            # Layout templates
routes/                 # Route definitions
storage/                # File storage
tests/                  # Test files
vendor/                 # Composer dependencies
```

## Features

1. **Public Website**
   - Home page
   - About page
   - Notices page
   - Application form
   - Application status checker
   - Contact page
   - Login page

2. **Admin Panel**
   - Dashboard with statistics
   - Application management
   - Status updates

3. **Database**
   - Applications table
   - Users table (Laravel default)
   - Password resets table (Laravel default)

## Troubleshooting

1. **Database connection error**
   - Check database credentials in `.env`
   - Ensure MySQL service is running

2. **Class not found errors**
   - Run `composer dump-autoload`

3. **Permission denied errors**
   - Ensure proper file permissions on storage and bootstrap/cache directories

4. **Migration errors**
   - Ensure database exists
   - Check database connection settings