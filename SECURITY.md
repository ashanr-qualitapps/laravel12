# Laravel Security Tools & Best Practices

This document outlines essential security tools, packages, and best practices for Laravel applications.

## Core Laravel Security Features

### 1. Laravel Sanctum (API Authentication)
**Status**: ✅ Installed with Breeze

Laravel Sanctum provides a featherweight authentication system for SPAs, mobile applications, and simple token-based APIs.

**Key Features:**
- API token authentication
- SPA authentication
- Mobile app authentication
- Token abilities/scopes

**Usage:**
```php
// In User model
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    // ...
}

// Create token
$token = $user->createToken('api-token')->plainTextToken;

// Use token in requests
Authorization: Bearer {token}
```

### 2. Laravel Passport (OAuth2 Server)
**Installation:**
```bash
composer require laravel/passport
php artisan passport:install
```

**Features:**
- Full OAuth2 server implementation
- Authorization code grant
- Implicit grant
- Client credentials grant
- Personal access tokens
- Password grant

**Usage:**
```php
// In AuthServiceProvider
use Laravel\Passport\Passport;

public function boot(): void
{
    Passport::routes();
    // ...
}
```

## Security Packages

### 3. Spatie Laravel Permission
**Installation:**
```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

**Features:**
- Role-based access control (RBAC)
- Permission-based access control
- Middleware for route protection
- Blade directives

**Usage:**
```php
// Assign role to user
$user->assignRole('admin');

// Check permissions
$user->hasPermissionTo('edit articles');

// In routes
Route::middleware(['role:admin'])->group(function () {
    // Admin routes
});
```

### 4. Laravel Security
**Installation:**
```bash
composer require pragmarx/firewall
```

**Features:**
- IP blocking/whitelisting
- Country-based blocking
- User agent filtering
- Rate limiting per IP
- Suspicious activity detection

**Usage:**
```php
// Block IP
Firewall::blacklist('192.168.1.1');

// Check if blocked
if (Firewall::isBlacklisted($ip)) {
    abort(403);
}
```

### 5. Laravel Shield
**Installation:**
```bash
composer require bezhansalleh/shield
php artisan shield:install
```

**Features:**
- Built-in roles and permissions
- Admin panel
- User management
- Two-factor authentication
- Social login integration

### 6. Laravel Auditing
**Installation:**
```bash
composer require owen-it/laravel-auditing
```

**Features:**
- Database activity auditing
- Model change tracking
- Audit logs
- Revision history

**Usage:**
```php
use OwenIt\LaravelAuditing\Auditable;

class User extends Model implements Auditable
{
    use \OwenIt\LaravelAuditing\Auditable;
    // ...
}
```

## Code Analysis & Security Scanning

### 7. Laravel Security Checker
**Installation:**
```bash
composer require enlightn/security-checker
```

**Usage:**
```bash
php artisan security-check
```

**Features:**
- Checks for known security vulnerabilities in dependencies
- Integrates with CI/CD pipelines
- Automatic security updates notifications

### 8. PHPStan (Static Analysis)
**Installation:**
```bash
composer require --dev phpstan/phpstan
composer require --dev phpstan/extension-installer
```

**Configuration** (`phpstan.neon`):
```neon
parameters:
    level: 8
    paths:
        - app/
        - config/
        - database/
        - resources/
        - routes/
    excludePaths:
        - vendor/
```

**Usage:**
```bash
composer phpstan
```

### 9. Psalm (Static Analysis)
**Status**: ✅ Installed and Configured

Psalm is a static analysis tool for PHP that finds type-related bugs and other issues in your code. It's more advanced than PHPStan and can catch complex issues.

**Key Features:**
- Advanced type checking
- Taint analysis for security vulnerabilities
- Dead code detection
- Performance issue detection
- Custom plugins support

**Installation & Setup:**
```bash
composer require --dev vimeo/psalm
./vendor/bin/psalm --init
```

**Configuration** (`psalm.xml`):
```xml
<?xml version="1.0"?>
<psalm
    errorLevel="7"
    resolveFromConfigFile="true"
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xmlns="https://getpsalm.org/schema/config"
    xsi:schemaLocation="https://getpsalm.org/schema/config vendor/vimeo/psalm/config.xsd"
    findUnusedBaselineEntry="true"
    findUnusedCode="true"
>
    <projectFiles>
        <directory name="app" />
        <directory name="database/factories" />
        <directory name="database/seeders" />
        <ignoreFiles>
            <directory name="vendor" />
        </ignoreFiles>
    </projectFiles>
</psalm>
```

**Usage:**
```bash
# Run full analysis
./vendor/bin/psalm

# Show additional info
./vendor/bin/psalm --show-info=true

# Check specific file
./vendor/bin/psalm app/Models/User.php

# Auto-fix issues (where possible)
./vendor/bin/psalm --alter --issues=MissingOverrideAttribute

# Dry run to see what would be fixed
./vendor/bin/psalm --alter --issues=MissingOverrideAttribute --dry-run

# Generate baseline for existing issues
./vendor/bin/psalm --use-baseline=psalm-baseline.xml

# Set baseline
./vendor/bin/psalm --set-baseline=psalm-baseline.xml
```

**Common Psalm Issues & Fixes:**

1. **MissingOverrideAttribute** - Add `#[\Override]` to overridden methods
2. **UnusedClass** - Remove unused classes or suppress if intentional
3. **PossiblyUnusedMethod** - Remove unused methods or suppress
4. **UndefinedClass** - Import missing classes or check namespaces
5. **UnusedClosureParam** - Remove unused parameters or prefix with `_`

**Example Fixes:**
```php
// Before
public function toArray(Request $request): array

// After
#[\Override]
public function toArray(Request $request): array

// Suppress unused class
/** @psalm-suppress UnusedClass */
class MyUnusedClass

// Suppress unused method
/** @psalm-suppress PossiblyUnusedMethod */
public function helperMethod()
```

**Psalm Levels:**
- **Level 1**: Basic type checking
- **Level 2**: More advanced checks
- **Level 3**: Even more checks
- **Level 4**: Most strict (recommended for libraries)
- **Level 5-8**: Experimental features

**Integration with CI/CD:**
```yaml
# GitHub Actions
- name: Run Psalm
  run: ./vendor/bin/psalm --output-format=github
```

### 10. Laravel Pint (Code Formatting)
**Status**: ✅ Installed and Configured

Laravel Pint is an opinionated PHP code style fixer for minimalists. It automatically fixes code style issues using predefined rules.

**Key Features:**
- Automatic code formatting
- PSR-12 compliance
- Laravel-specific conventions
- Fast and lightweight
- IDE integration support

**Installation & Setup:**
```bash
composer require --dev laravel/pint
```

**Configuration** (`pint.json`):
```json
{
    "preset": "laravel"
}
```

**Usage:**
```bash
# Check code style (dry run)
./vendor/bin/pint --test

# Fix code style issues
./vendor/bin/pint

# Fix specific file
./vendor/bin/pint app/Models/User.php

# Fix specific directory
./vendor/bin/pint app/Http/Controllers/
```

**Composer Scripts:**
```json
"pint": "vendor/bin/pint",
"pint-test": "vendor/bin/pint --test"
```

**Common Rules Applied:**
- PSR-12 compliance
- Consistent indentation (4 spaces)
- Proper brace positioning
- Single quotes for strings
- Trailing commas in multiline arrays
- Proper spacing around operators
- Ordered imports
- Class element ordering

**IDE Integration:**
- **VS Code**: Laravel Pint extension
- **PHPStorm**: External tool configuration
- **Pre-commit hooks**: Automatic formatting before commits

**GitHub Actions Example:**
```yaml
- name: Run Laravel Pint
  run: ./vendor/bin/pint --test
```

## Security Headers & Middleware

### 11. Laravel Security Headers
**Installation:**
```bash
composer require bepsvpt/secure-headers
```

**Features:**
- Content Security Policy (CSP)
- HSTS headers
- X-Frame-Options
- X-Content-Type-Options
- Referrer Policy

**Usage:**
```php
// In middleware
use Bepsvpt\SecureHeaders\SecureHeadersMiddleware;

protected $middleware = [
    SecureHeadersMiddleware::class,
];
```

### 12. Laravel CORS
**Installation:**
```bash
composer require fruitcake/laravel-cors
```

**Configuration** (`config/cors.php`):
```php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['http://localhost:3000'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
```

## Encryption & Data Protection

### 13. Laravel Encryption
**Built-in Features:**
- AES-256 encryption
- Secure key generation
- Automatic key rotation

**Usage:**
```php
// Encrypt data
$encrypted = encrypt('sensitive data');

// Decrypt data
$decrypted = decrypt($encrypted);
```

### 14. Laravel Hashing
**Features:**
- Argon2 hashing (default)
- Bcrypt support
- Automatic rehashing

**Usage:**
```php
// Hash password
$hashed = Hash::make('password');

// Verify password
if (Hash::check('password', $hashed)) {
    // Password matches
}
```

## Rate Limiting & Throttling

### 15. Laravel Rate Limiting
**Built-in Features:**
- Request throttling
- Custom rate limiters
- Cache-based limiting

**Usage:**
```php
// In routes
Route::middleware(['throttle:api'])->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
});

// Custom limiter
RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});
```

## Input Validation & Sanitization

### 16. Laravel Validation
**Built-in Features:**
- Comprehensive validation rules
- Custom validation rules
- Form request validation
- API validation

**Usage:**
```php
// In controller
public function store(Request $request)
{
    $validated = $request->validate([
        'email' => 'required|email|unique:users',
        'password' => 'required|min:8|confirmed',
    ]);

    // Data is validated
}
```

### 17. Laravel Purifier (HTML Sanitization)
**Installation:**
```bash
composer require mews/purifier
```

**Usage:**
```php
// Clean HTML input
$cleanHtml = Purifier::clean($dirtyHtml);
```

## Monitoring & Logging

### 18. Laravel Telescope
**Installation:**
```bash
composer require laravel/telescope
php artisan telescope:install
php artisan migrate
```

**Features:**
- Request monitoring
- Database query monitoring
- Cache monitoring
- Exception tracking
- Mail monitoring

### 19. Laravel Horizon (Queue Monitoring)
**Installation:**
```bash
composer require laravel/horizon
php artisan horizon:install
php artisan migrate
```

**Features:**
- Queue monitoring
- Failed job tracking
- Queue metrics
- Real-time dashboard

## Security Best Practices

### 20. Environment Security
```bash
# Never commit sensitive files
echo ".env" >> .gitignore
echo "storage/logs/*.log" >> .gitignore

# Use strong APP_KEY
php artisan key:generate

# Environment-specific configuration
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
```

### 21. Database Security
```php
// Use parameterized queries (Laravel does this automatically)
User::where('email', $email)->first();

// Avoid raw queries when possible
// DON'T DO THIS:
DB::select("SELECT * FROM users WHERE email = '$email'");

// DO THIS INSTEAD:
DB::select('SELECT * FROM users WHERE email = ?', [$email]);
```

### 22. File Upload Security
```php
// Validate file uploads
$request->validate([
    'avatar' => 'image|mimes:jpeg,png,jpg|max:2048',
]);

// Store securely
$path = $request->file('avatar')->store('avatars', 'public');

// Generate secure filename
$filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
```

### 23. CSRF Protection
**Laravel automatically provides CSRF protection for web routes.**

```php
// In forms
<form method="POST">
    @csrf
    <!-- form fields -->
</form>

// For API routes, use Sanctum tokens
Authorization: Bearer {token}
```

### 24. XSS Prevention
**Laravel automatically escapes output in Blade templates.**

```php
<!-- This is automatically escaped -->
{{ $userInput }}

<!-- For trusted HTML -->
{!! $trustedHtml !!}
```

## Security Checklist

### Pre-deployment Checklist
- [ ] Environment variables configured securely
- [ ] APP_DEBUG set to false in production
- [ ] Strong APP_KEY generated
- [ ] Database credentials secured
- [ ] File permissions set correctly (755 for directories, 644 for files)
- [ ] Storage directories not publicly accessible
- [ ] HTTPS enabled
- [ ] Security headers configured

### Regular Maintenance
- [ ] Dependencies updated regularly
- [ ] Security scans run weekly
- [ ] Logs monitored for suspicious activity
- [ ] Failed login attempts monitored
- [ ] Database backups secured
- [ ] SSL certificates renewed

## Security Monitoring Commands

```bash
# Check for security vulnerabilities
composer audit

# Run security checker
php artisan security-check

# Check file permissions
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;

# Monitor logs
tail -f storage/logs/laravel.log

# Check environment
php artisan tinker
> config('app.debug')
> config('app.env')
```

## Additional Security Resources

- [Laravel Security Documentation](https://laravel.com/docs/security)
- [OWASP PHP Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/PHP_Security_Cheat_Sheet.html)
- [Laravel Security Best Practices](https://github.com/laravel/framework/blob/master/SECURITY.md)
- [Spatie Laravel Security Package](https://github.com/spatie/laravel-security)

## Emergency Response

### Security Incident Response
1. **Isolate**: Disconnect affected systems
2. **Assess**: Determine scope of breach
3. **Contain**: Prevent further damage
4. **Eradicate**: Remove malicious code
5. **Recover**: Restore systems from backups
6. **Learn**: Update security measures

### Contact Information
- Laravel Security: security@laravel.com
- PHP Security: php-security@php.net
- Your hosting provider security team

Remember: Security is an ongoing process, not a one-time setup. Regularly update dependencies, monitor logs, and stay informed about security best practices.