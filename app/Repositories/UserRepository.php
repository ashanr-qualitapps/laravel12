<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly User $model
    ) {}

    #[\Override]
    public function findById(int $id): ?User
    {
        return $this->model->find($id);
    }

    #[\Override]
    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    #[\Override]
    public function create(array $data): User
    {
        return $this->model->create($data);
    }

    #[\Override]
    public function update(int $id, array $data): bool
    {
        $user = $this->findById($id);

        if (! $user) {
            return false;
        }

        return $user->update($data);
    }

    #[\Override]
    public function delete(int $id): bool
    {
        $user = $this->findById($id);

        if (! $user) {
            return false;
        }

        return $user->delete();
    }

    #[\Override]
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->paginate($perPage);
    }
}
