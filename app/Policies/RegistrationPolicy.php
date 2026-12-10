<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    /**
     * O autor do evento ou a moderação podem consultar a inscrição.
     */
    public function view(User $user, Registration $registration): bool
    {
        return $this->canManage($user, $registration);
    }

    /**
     * O autor do evento ou a moderação podem remover a inscrição.
     */
    public function delete(User $user, Registration $registration): bool
    {
        return $this->canManage($user, $registration);
    }

    private function canManage(User $user, Registration $registration): bool
    {
        if ($user->hasRole(['Administrador', 'Moderador'])) {
            return true;
        }

        $owner = optional($registration->evento)->criador;

        return $owner !== null && (int) $owner->id === (int) $user->id;
    }
}
