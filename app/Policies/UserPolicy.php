<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * A gestão de usuários exige a permissão declarativa de edição.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function view(User $user, User $target): bool
    {
        return $this->canManageUsers($user);
    }

    public function update(User $user, User $target): bool
    {
        return $this->canManageUsers($user);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->canManageUsers($user);
    }

    /**
     * A personificação (loginas) usa a mesma permissão de gestão de usuários.
     */
    public function impersonate(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    private function canManageUsers(User $user): bool
    {
        return $user->can('editar usuario');
    }
}
