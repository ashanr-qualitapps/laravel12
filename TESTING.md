# Testing Instructions

This document provides comprehensive instructions for running tests in the Laravel 12 API application.

## Prerequisites

Before running tests, ensure you have:

1. **PHP** installed (version 8.2 or higher)
2. **Composer** installed
3. **Node.js** and **npm** installed
4. **Database** configured (SQLite for testing)

## Environment Setup

### 1. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 2. Environment Configuration

Copy the environment file and configure for testing:

```bash
cp .env.example .env
```

Update `.env` file for testing:

```env
APP_ENV=testing
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# For API testing
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

### 3. Generate Application Key

```bash
php artisan key:generate
```

### 4. Database Setup

```bash
# Create SQLite database file
touch database/database.sqlite

# Run migrations
php artisan migrate

# Seed database (if needed)
php artisan db:seed
```

## Running Tests

### Basic Test Commands

#### Run All Tests
```bash
php artisan test
```

#### Run Tests with Coverage
```bash
php artisan test --coverage
```

#### Run Tests in Parallel (requires pcntl extension)
```bash
php artisan test --parallel
```

### Specific Test Types

#### Feature Tests
```bash
# Run all feature tests
php artisan test tests/Feature/

# Run specific feature test
php artisan test tests/Feature/Auth/
php artisan test tests/Feature/UserControllerTest.php
```

#### Unit Tests
```bash
# Run all unit tests
php artisan test tests/Unit/

# Run specific unit test
php artisan test tests/Unit/ExampleTest.php
```

### Test Filtering

#### Run Tests by Name Pattern
```bash
# Run tests containing "auth" in the name
php artisan test --filter=auth

# Run specific test method
php artisan test --filter=UserControllerTest::test_can_create_user
```

#### Run Tests by Group
```bash
# Run tests tagged with "api"
php artisan test --group=api

# Run tests tagged with "database"
php artisan test --group=database
```

### Verbose Output

#### Detailed Test Output
```bash
# Verbose mode
php artisan test -v

# Very verbose mode
php artisan test -vv
```

#### Show Test Execution Time
```bash
php artisan test --debug
```

## API Testing

### Authentication API Tests

#### Register User
```bash
# Test user registration
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

#### Login User
```bash
# Test user login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'
```

#### Access Protected Route
```bash
# Test authenticated route (replace TOKEN with actual token)
curl -X GET http://localhost:8000/api/user \
  -H "Authorization: Bearer TOKEN"
```

### Testing with Postman

1. **Import API Collection**: Use the provided Postman collection
2. **Set Environment Variables**:
   - `base_url`: `http://localhost:8000`
   - `token`: (set after login)
3. **Run Collection Tests**: Execute all API endpoints

## Code Quality Tools

### PHPStan (Static Analysis)
```bash
# Run PHPStan analysis
composer phpstan

# Generate baseline (for existing issues)
composer phpstan-baseline
```

### Laravel Pint (Code Formatting)
```bash
# Check code style
./vendor/bin/pint --test

# Fix code style issues
./vendor/bin/pint
```

### PHP CodeSniffer
```bash
# Check PSR-12 compliance
./vendor/bin/phpcs

# Fix code style issues
./vendor/bin/phpcbf
```

## Test-Driven Development (TDD)

### Creating New Tests

#### Generate Feature Test
```bash
php artisan make:test UserApiTest
```

#### Generate Unit Test
```bash
php artisan make:test UserServiceTest --unit
```

### Test Structure Example

```php
<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_user(): void
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/register', $userData);

        $response->assertStatus(Response::HTTP_CREATED)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'id',
                        'name',
                        'email',
                        'created_at',
                        'updated_at',
                    ],
                ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
        ]);
    }

    public function test_can_login_user(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $loginData = [
            'email' => $user->email,
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(Response::HTTP_OK)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'user',
                        'token',
                    ],
                ]);
    }
}
```

## Continuous Integration (CI)

### GitHub Actions Example

Create `.github/workflows/tests.yml`:

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest

    steps:
    - uses: actions/checkout@v3

    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.2'
        extensions: pdo, pdo_sqlite

    - name: Install dependencies
      run: composer install --no-progress --prefer-dist --optimize-autoloader

    - name: Copy environment file
      run: cp .env.ci .env

    - name: Generate application key
      run: php artisan key:generate

    - name: Run migrations
      run: php artisan migrate --force

    - name: Run tests
      run: php artisan test --coverage
```

## Debugging Tests

### Common Issues

#### Database Connection Issues
```bash
# Check database configuration
php artisan tinker
> config('database.default')
> DB::connection()->getPdo()
```

#### Test Database Setup
```bash
# Refresh database for testing
php artisan migrate:fresh --seed
```

#### Verbose Test Output
```bash
# Show detailed test execution
php artisan test -v --debug
```

### Debugging Tools

#### Laravel Dusk (Browser Testing)
```bash
# Install Dusk
php artisan dusk:install

# Run browser tests
php artisan dusk
```

#### Laravel Telescope (Debugging)
```bash
# Install Telescope
php artisan telescope:install

# Publish assets
php artisan telescope:publish
```

## Performance Testing

### Load Testing with Artillery

1. **Install Artillery**:
```bash
npm install -g artillery
```

2. **Create Load Test Script** (`load-test.yml`):
```yaml
config:
  target: 'http://localhost:8000'
  phases:
    - duration: 60
      arrivalRate: 5
  defaults:
    headers:
      Content-Type: 'application/json'

scenarios:
  - name: 'User registration and login'
    flow:
      - post:
          url: '/api/register'
          json:
            name: 'Load Test User {{ $randomInt }}'
            email: 'user{{ $randomInt }}@example.com'
            password: 'password123'
            password_confirmation: 'password123'
      - post:
          url: '/api/login'
          json:
            email: 'user{{ $randomInt }}@example.com'
            password: 'password123'
```

3. **Run Load Test**:
```bash
artillery run load-test.yml
```

## Best Practices

### Test Organization
- Keep tests in appropriate directories (`tests/Feature/`, `tests/Unit/`)
- Use descriptive test method names
- Group related tests in test classes
- Use data providers for similar test cases

### Test Data Management
- Use factories for test data creation
- Clean up test data between tests
- Use `RefreshDatabase` trait for database isolation
- Avoid hard-coded test data

### API Testing Best Practices
- Test all CRUD operations
- Test authentication and authorization
- Test error responses and edge cases
- Use realistic test data
- Test rate limiting and throttling

### Code Coverage
- Aim for >80% code coverage
- Focus on critical business logic
- Use coverage reports to identify untested code
- Don't aim for 100% coverage on trivial code

## Troubleshooting

### Common Test Failures

#### Database Migration Errors
```bash
# Reset database
php artisan migrate:fresh

# Check migration status
php artisan migrate:status
```

#### Environment Configuration Issues
```bash
# Check environment variables
php artisan tinker
> env('APP_ENV')
> config('app.env')
```

#### Permission Issues
```bash
# Fix storage permissions
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/
```

### Getting Help

- Check Laravel documentation: https://laravel.com/docs/testing
- Laravel Breeze documentation: https://laravel.com/docs/starter-kits#breeze
- PHPUnit documentation: https://phpunit.readthedocs.io/

## Quick Reference

```bash
# Quick test commands
php artisan test                    # Run all tests
php artisan test --coverage         # With coverage
php artisan test tests/Feature/     # Feature tests only
php artisan test --filter=auth      # Filter by name
php artisan test --group=api        # Filter by group

# Code quality
composer phpstan                    # Static analysis
./vendor/bin/pint                   # Code formatting
./vendor/bin/phpcs                  # Code style check

# Database
php artisan migrate:fresh           # Reset database
php artisan db:seed                 # Seed database
```