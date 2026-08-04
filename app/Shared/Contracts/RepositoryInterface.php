<?php

namespace App\Shared\Contracts;

use Illuminate\Support\Collection;

/**
 * @template T of \Illuminate\Database\Eloquent\Model
 */
interface RepositoryInterface
{
    /**
     * @return T|null
     */
    public function find(int $id): mixed;

    /**
     * @return Collection<int, T>
     */
    public function all(): mixed;

    /**
     * @param  array<string, mixed>  $data
     * @return T
     */
    public function create(array $data): mixed;

    /**
     * @param  T  $model
     * @param  array<string, mixed>  $data
     * @return T
     */
    public function update(mixed $model, array $data): mixed;

    /**
     * @param  T  $model
     */
    public function delete(mixed $model): void;
}
