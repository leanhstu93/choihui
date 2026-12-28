<?php

declare(strict_types=1);

namespace App\Policies\Kids;

use App\Models\Kids\KidModel;
use App\Models\User;

/**
 * Dùng chung cho mọi model của Góc của con: chỉ chủ tài khoản được xem và sửa (BE-20).
 */
class KidsPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, KidModel $model): bool
    {
        return $model->isOwnedBy($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, KidModel $model): bool
    {
        return $model->isOwnedBy($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, KidModel $model): bool
    {
        return $model->isOwnedBy($user);
    }
}
