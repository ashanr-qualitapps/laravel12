# Copilot Instructions for Laravel 12 API

## Project Overview
This is a Laravel 12 API project following the Repository Pattern with proper response structures, HTTP status codes, and PSR-12 coding standards.

## Code Generation Preferences

### PSR-12 Coding Standards
- Follow PSR-12 coding style guidelines
- Use 4 spaces for indentation (no tabs)
- Line length should not exceed 120 characters
- Opening braces for classes and methods go on the next line
- Use camelCase for method names and variable names
- Use PascalCase for class names
- Use snake_case for file names and database columns
- Always use strict types declaration: `<?php declare(strict_types=1);`

### File Structure and Naming
- Controllers: `app/Http/Controllers/Api/V1/` (versioned APIs)
- Repositories: `app/Repositories/` 
- Interfaces: `app/Repositories/Contracts/`
- Models: `app/Models/`
- Requests: `app/Http/Requests/Api/V1/`
- Resources: `app/Http/Resources/Api/V1/`
- Services: `app/Services/`
- DTOs: `app/DTOs/`

## Repository Pattern Implementation

### Repository Structure
```php
<?php declare(strict_types=1);

namespace App\Repositories\Contracts;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;
    public function findByEmail(string $email): ?User;
    public function create(array $data): User;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function paginate(int $perPage = 15): LengthAwarePaginator;
}
```

### Repository Implementation
```php
<?php declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly User $model
    ) {}

    public function findById(int $id): ?User
    {
        return $this->model->find($id);
    }

    // ... other methods
}
```

### Service Provider Registration
Always register repositories in `AppServiceProvider`:
```php
$this->app->bind(UserRepositoryInterface::class, UserRepository::class);
```

## API Response Structure

### Standardized JSON Response Format
```php
<?php declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

abstract class BaseApiController
{
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    protected function errorResponse(
        string $message = 'Error',
        int $statusCode = Response::HTTP_BAD_REQUEST,
        array $errors = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }

    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        string $message = 'Data retrieved successfully'
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }
}
```

## HTTP Status Codes Usage

### Success Responses (2xx)
- `200 OK`: GET requests, successful updates
- `201 Created`: POST requests when resources are created
- `204 No Content`: DELETE requests, PUT requests without response body

### Client Error Responses (4xx)
- `400 Bad Request`: Invalid request data
- `401 Unauthorized`: Authentication required
- `403 Forbidden`: Insufficient permissions
- `404 Not Found`: Resource not found
- `422 Unprocessable Entity`: Validation errors
- `429 Too Many Requests`: Rate limiting

### Server Error Responses (5xx)
- `500 Internal Server Error`: Unexpected server errors

## Controller Pattern

### API Controller Example
```php
<?php declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UserController extends BaseApiController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function index(): JsonResponse
    {
        $users = $this->userRepository->paginate();
        
        return $this->paginatedResponse(
            $users->through(fn($user) => new UserResource($user)),
            'Users retrieved successfully'
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            return $this->errorResponse(
                'User not found',
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->successResponse(
            new UserResource($user),
            'User retrieved successfully'
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userRepository->create($request->validated());

        return $this->successResponse(
            new UserResource($user),
            'User created successfully',
            Response::HTTP_CREATED
        );
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            return $this->errorResponse(
                'User not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $this->userRepository->update($id, $request->validated());

        return $this->successResponse(
            new UserResource($user->fresh()),
            'User updated successfully'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            return $this->errorResponse(
                'User not found',
                Response::HTTP_NOT_FOUND
            );
        }

        $this->userRepository->delete($id);

        return $this->successResponse(
            null,
            'User deleted successfully',
            Response::HTTP_NO_CONTENT
        );
    }
}
```

## Request Validation

### Form Request Example
```php
<?php declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The name field is required.',
            'email.required' => 'The email field is required.',
            'email.unique' => 'This email is already registered.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY)
        );
    }
}
```

## API Resources

### Resource Example
```php
<?php declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
```

## Exception Handling

### API Exception Handler
```php
<?php declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    public function render($request, Throwable $e): Response|JsonResponse
    {
        if ($request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    private function handleApiException(Request $request, Throwable $exception): JsonResponse
    {
        if ($exception instanceof ValidationException) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($exception instanceof NotFoundHttpException) {
            return response()->json([
                'success' => false,
                'message' => 'Resource not found',
                'errors' => [],
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => false,
            'message' => 'Internal server error',
            'errors' => [],
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
```

## Testing Patterns

### Feature Test Example
```php
<?php declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class UserControllerTest extends TestCase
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

        $response = $this->postJson('/api/v1/users', $userData);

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
}
```

## Database Considerations

### Migration Example
```php
<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('content');
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
```

## Code Generation Guidelines

When generating code:

1. Always use strict types declaration
2. Use readonly properties where appropriate
3. Implement proper dependency injection
4. Follow the repository pattern consistently
5. Use proper HTTP status codes
6. Include comprehensive validation
7. Always return JSON responses with consistent structure
8. Use API resources for data transformation
9. Include proper error handling
10. Write corresponding tests
11. Follow PSR-12 formatting standards
12. Use meaningful variable and method names
13. Add proper PHPDoc comments for complex methods
14. Implement proper logging for debugging

## API Versioning

- Use URL versioning: `/api/v1/users`
- Keep controllers, requests, and resources versioned
- Maintain backward compatibility when possible
- Document API changes in CHANGELOG.md

## Security Best Practices

- Always validate input data
- Use Laravel's built-in authentication (Sanctum)
- Implement rate limiting
- Sanitize output data through API resources
- Use HTTPS in production
- Implement proper CORS configuration
- Use environment variables for sensitive data

## Performance Optimization

### Database Optimization
- Use database indexes strategically
- Implement query optimization with `select()` to avoid N+1 queries
- Use eager loading with `with()` for relationships
- Implement database connection pooling
- Use read replicas for read-heavy operations
- Consider database partitioning for large datasets

### Caching Strategy
```php
// Repository caching example
public function findById(int $id): ?User
{
    return Cache::remember(
        "user:{$id}",
        now()->addHours(1),
        fn() => $this->model->find($id)
    );
}

// API response caching
public function index(): JsonResponse
{
    $cacheKey = 'users:page:' . request('page', 1);
    
    $users = Cache::remember($cacheKey, now()->addMinutes(15), function () {
        return $this->userRepository->paginate();
    });
    
    return $this->paginatedResponse($users, 'Users retrieved successfully');
}
```

### Query Optimization
- Use `chunk()` for processing large datasets
- Implement pagination instead of loading all records
- Use database transactions for multiple related operations
- Optimize with `exists()` instead of `count() > 0`
- Use raw queries for complex operations when needed

### Memory Management
- Unset large variables when no longer needed
- Use generators for large datasets
- Implement lazy collections for memory-efficient processing
- Monitor memory usage in long-running processes

## Code Quality & Standards

### Static Analysis Tools
- PHP CodeSniffer (phpcs) for style checking
- PHP Code Beautifier (phpcbf) for automatic fixes
- PHPStan for static analysis
- Psalm for additional type checking
- PHP Mess Detector (phpmd) for code quality metrics

### Code Quality Rules
```php
// Use type hints everywhere
public function processUser(User $user, array $options = []): UserResult
{
    // Implementation
}

// Prefer early returns to reduce nesting
public function validateUser(User $user): bool
{
    if (!$user->isActive()) {
        return false;
    }
    
    if (!$user->hasPermission('api_access')) {
        return false;
    }
    
    return true;
}

// Use meaningful variable names
$activeUsersCount = $this->userRepository->getActiveUsersCount();
$recentOrders = $this->orderRepository->getRecentOrders($user);
```

### Error Handling & Logging
```php
// Structured logging
Log::info('User creation attempted', [
    'email' => $request->email,
    'ip_address' => $request->ip(),
    'user_agent' => $request->userAgent(),
]);

// Exception handling with context
try {
    $user = $this->userRepository->create($data);
    Log::info('User created successfully', ['user_id' => $user->id]);
    return $user;
} catch (QueryException $e) {
    Log::error('Database error during user creation', [
        'error' => $e->getMessage(),
        'data' => $data,
    ]);
    throw new UserCreationException('Failed to create user');
}
```

### Service Layer Pattern
```php
<?php declare(strict_types=1);

namespace App\Services;

use App\DTOs\CreateUserDTO;
use App\Events\UserCreated;
use App\Exceptions\UserCreationException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function createUser(CreateUserDTO $dto): User
    {
        return DB::transaction(function () use ($dto) {
            $user = $this->userRepository->create([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
            ]);

            event(new UserCreated($user));

            return $user;
        });
    }
}
```

## Monitoring & Observability

### Application Monitoring
```php
// Performance monitoring
$startTime = microtime(true);
$result = $this->expensiveOperation();
$executionTime = microtime(true) - $startTime;

Log::info('Operation performance', [
    'operation' => 'expensive_operation',
    'execution_time' => $executionTime,
    'memory_usage' => memory_get_peak_usage(true),
]);

// Health check endpoint
public function health(): JsonResponse
{
    $checks = [
        'database' => $this->checkDatabase(),
        'cache' => $this->checkCache(),
        'storage' => $this->checkStorage(),
    ];

    $allHealthy = collect($checks)->every(fn($status) => $status === 'ok');

    return response()->json([
        'status' => $allHealthy ? 'healthy' : 'unhealthy',
        'checks' => $checks,
        'timestamp' => now()->toISOString(),
    ], $allHealthy ? 200 : 503);
}
```

### Metrics Collection
- Implement request/response time tracking
- Monitor database query counts and execution times
- Track error rates and types
- Monitor memory and CPU usage
- Implement custom business metrics

## Security Enhancements

### Input Validation & Sanitization
```php
// Custom validation rules
public function rules(): array
{
    return [
        'email' => ['required', 'email:rfc,dns', 'max:255'],
        'phone' => ['required', 'regex:/^\+?[1-9]\d{1,14}$/'],
        'content' => ['required', 'string', 'max:1000', new NoScriptTags()],
    ];
}

// Rate limiting
Route::middleware(['throttle:api'])->group(function () {
    Route::apiResource('users', UserController::class);
});
```

### Security Headers & CORS
```php
// In middleware or service provider
$response->headers->set('X-Content-Type-Options', 'nosniff');
$response->headers->set('X-Frame-Options', 'DENY');
$response->headers->set('X-XSS-Protection', '1; mode=block');
```

## Testing Strategy

### Test Coverage Goals
- Aim for 80%+ code coverage
- Focus on critical business logic
- Test edge cases and error conditions
- Mock external dependencies

### Test Organization
```php
// Repository tests
class UserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_find_user_by_email(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $repository = new UserRepository(new User());

        $foundUser = $repository->findByEmail('test@example.com');

        $this->assertInstanceOf(User::class, $foundUser);
        $this->assertEquals($user->id, $foundUser->id);
    }
}

// Service tests with mocking
class UserServiceTest extends TestCase
{
    public function test_creates_user_with_hashed_password(): void
    {
        $mockRepository = Mockery::mock(UserRepositoryInterface::class);
        $service = new UserService($mockRepository);
        
        $dto = new CreateUserDTO('John Doe', 'john@example.com', 'password123');
        
        $mockRepository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($data) {
                return $data['email'] === 'john@example.com' 
                    && Hash::check('password123', $data['password']);
            }))
            ->andReturn(new User());

        $service->createUser($dto);
    }
}
```

## Deployment & DevOps

### Environment Configuration
- Use environment-specific configuration files
- Implement feature flags for gradual rollouts
- Configure proper logging levels per environment
- Set up database connection pooling
- Configure opcache for production

### CI/CD Pipeline
- Automated testing on pull requests
- Code quality checks (PHPStan, CodeSniffer)
- Security vulnerability scanning
- Performance regression testing
- Automated deployment with rollback capability

### Production Monitoring
- Application Performance Monitoring (APM)
- Log aggregation and analysis
- Real-time alerting for critical errors
- Database performance monitoring
- Infrastructure monitoring

## Documentation

- Document all API endpoints
- Include request/response examples
- Use OpenAPI/Swagger for API documentation
- Keep README.md updated with setup instructions
- Document any custom business logic
- Maintain architectural decision records (ADRs)
- Document deployment procedures
- Keep security guidelines updated