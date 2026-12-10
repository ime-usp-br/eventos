<?php

namespace App\Policies;

use App\Models\Defense;
use App\Models\User;

class DefensePolicy
{
    /**
     * A gestão de defesas é restrita à secretaria e à administração.
     */
    public function viewAny(User $user): bool
    {
        return $this->isSecretary($user);
    }

    public function view(User $user, Defense $defense): bool
    {
        return $this->isSecretary($user);
    }

    public function update(User $user, Defense $defense): bool
    {
        return $this->isSecretary($user);
    }

    public function delete(User $user, Defense $defense): bool
    {
        return $this->isSecretary($user);
    }

    /**
     * A importação manual do Replicado é restrita à secretaria e à administração.
     */
    public function import(User $user): bool
    {
        return $this->isSecretary($user);
    }

    private function isSecretary(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Secretario da Pós-Graduação']);
    }
}
