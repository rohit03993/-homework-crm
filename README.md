# Homework Management System

A comprehensive Homework Management System with CRM-like features for students and teachers, built with Laravel 11.

## Features

### 👥 Role-Based Access Control
- **Admin**: Full system management
- **Teacher**: Homework upload and class management
- **Student**: View homework and manage assignments

### 📚 Homework Management
- Upload homework with PDF, image, or text content
- Automatic in-app notifications to students
- WhatsApp notifications via AI Sensy API
- Homework view tracking and statistics
- Class-specific homework assignments

### 👨‍🎓 Student Management
- Bulk CSV upload for students
- Roll number-based login
- Multiple phone numbers per student (up to 5)
- Automatic class assignment
- Password management with admin visibility

### 🎓 Class Management
- Create and manage classes
- Assign students to multiple classes
- View class statistics and homework

### 📊 Reports & Analytics
- Overall system statistics
- Homework view tracking
- Most active students
- Date-wise filtering

### 📱 Mobile-Friendly
- Fully responsive design
- Modern Tailwind CSS UI
- Optimized for mobile devices

## Technology Stack

- **Backend**: Laravel 11
- **Database**: MySQL
- **Frontend**: Blade Templates, Tailwind CSS, Alpine.js
- **Notifications**: WhatsApp via AI Sensy API
- **Authentication**: Laravel Breeze

## Installation

### Prerequisites
- PHP >= 8.2
- Composer
- MySQL
- Node.js & NPM

### Setup Instructions

1. **Clone the repository**
```bash
git clone <repository-url>
cd homework-crm
```

2. **Install dependencies**
```bash
composer install
npm install
```

3. **Configure environment**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Update .env file**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

SENSY_API_KEY=your_sensy_api_key_here
APP_TIMEZONE=Asia/Kolkata
```

5. **Run migrations**
```bash
php artisan migrate
php artisan db:seed
```

6. **Build frontend assets**
```bash
npm run build
```

7. **Start the server**
```bash
php artisan serve
```

8. **Access the application**
- URL: http://localhost:8000
- Default Admin: Check `database/seeders/UsersSeeder.php`

## Default Credentials

Check `database/seeders/UsersSeeder.php` for default login credentials.

## Deployment

For production deployment:

1. Run `composer install --optimize-autoloader --no-dev`
2. Run `npm run build`
3. Set up proper file permissions
4. Configure web server (Apache/Nginx)
5. Set up SSL certificate
6. Configure queue workers for notifications (optional)

## License

MIT License

## Support

For issues and questions, please contact the development team.
