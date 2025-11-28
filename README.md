# Sansouci Desk V2 - Professional Ticketing System

## Overview
Complete refactoring of Sansouci V1 into modern, secure, maintainable PHP architecture.

## Features
- ✅ Modern MVC Architecture
- ✅ Dependency Injection Container
- ✅ Clean URL Routing
- ✅ Enterprise Security (CSRF, XSS, SQL Injection Protection)
- ✅ Repository Pattern for Data Access
- ✅ Service Layer for Business Logic
- ✅ PSR-4 Autoloading
- ✅ Environment-based Configuration
- ✅ Comprehensive Testing Framework

## Architecture
```
src/
├── Core/              # Framework components
├── Controllers/       # HTTP request handlers  
├── Services/          # Business logic layer
├── Repositories/      # Data access layer
├── Security/          # Security components
└── Views/             # Template files

config/                # Application configuration
public/                # Web-accessible files
bootstrap/             # Application bootstrap
storage/               # Logs, cache, uploads
tests/                 # Test suite
```

## Installation

1. **Clone and Install Dependencies**
```bash
composer install
```

2. **Environment Setup**
```bash
cp .env.example .env
# Edit .env with your database credentials
php -r "echo 'APP_KEY=base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"
# Copy generated key to .env
```

3. **Database Setup**
```bash
# Import your existing database or create new tables
mysql -u root -p sansouci_desk < your_database.sql
```

4. **File Permissions**
```bash
chmod -R 775 storage/
```

## Usage

1. **Development Server**
```bash
php -S localhost:8080 -t public/
```

2. **Production Deployment**
- Point web server document root to `public/`
- Ensure `.htaccess` is active (Apache)
- Set `APP_ENV=production` in `.env`

## Security Features
- CSRF token protection on all forms
- XSS prevention with input sanitization
- SQL injection protection via prepared statements
- Secure session management
- Security headers implementation
- Input validation and sanitization

## Testing
```bash
composer test          # Run test suite
composer analyze        # Static analysis
composer psalm          # Security analysis
```

## Migration from V1
Your existing database structure is preserved. The V2 architecture provides:
- Clean separation of concerns
- Maintainable codebase
- Enhanced security
- Scalable architecture
- Professional patterns

## Next Steps
1. Customize business logic in Services layer
2. Add your specific validation rules
3. Implement additional features as needed
4. Deploy to production environment

Built with enterprise-grade security and modern PHP best practices.
