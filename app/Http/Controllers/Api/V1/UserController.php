<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\RegisterRequest;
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
            $users->through(fn ($user) => new UserResource($user)),
            'Users retrieved successfully'
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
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

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->userRepository->create($request->validated());

        return $this->successResponse(
            new UserResource($user),
            'User registered successfully',
            Response::HTTP_CREATED
        );
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        if (! $user) {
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

        if (! $user) {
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
