<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * Qualquer usuário autenticado pode listar os eventos do sistema.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * A visão detalhada pública é controlada por link assinado ou moderação.
     */
    public function view(User $user, Event $event): bool
    {
        return $this->isModerator($user) || $this->isOwner($user, $event);
    }

    /**
     * Qualquer usuário autenticado pode cadastrar eventos.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Somente o autor do evento ou a moderação podem alterá-lo.
     */
    public function update(User $user, Event $event): bool
    {
        return $this->isModerator($user) || $this->isOwner($user, $event);
    }

    /**
     * Somente o autor do evento ou a moderação podem removê-lo.
     */
    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    /**
     * Aprovar e invalidar eventos é ato exclusivo de moderação.
     */
    public function moderate(User $user, Event $event): bool
    {
        return $this->isModerator($user);
    }

    /**
     * A lista de inscritos pode ser vista pelo autor do evento ou moderação.
     */
    public function viewRegistrations(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    private function isModerator(User $user): bool
    {
        return $user->hasRole(['Administrador', 'Moderador']);
    }

    private function isOwner(User $user, Event $event): bool
    {
        return $event->cadastradorID !== null
            && (int) $event->cadastradorID === (int) $user->id;
    }
}
