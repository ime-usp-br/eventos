<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Event;
use App\Models\User;

class AttachmentPolicy
{
    /**
     * Anexos de eventos aprovados são públicos; os de eventos pendentes ficam
     * restritos ao criador e à moderação autenticada.
     */
    public function view(?User $user, Attachment $attachment): bool
    {
        return $this->canAccess($user, $attachment);
    }

    /**
     * A transferência do arquivo segue a mesma visibilidade do anexo.
     */
    public function download(?User $user, Attachment $attachment): bool
    {
        return $this->canAccess($user, $attachment);
    }

    /**
     * Somente o criador do evento ou a moderação podem remover o anexo.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        $event = $attachment->evento;

        return $this->isModerator($user) || $this->isOwner($user, $event);
    }

    private function canAccess(?User $user, Attachment $attachment): bool
    {
        $event = $attachment->evento;

        if ($event === null) {
            return $this->isModerator($user);
        }

        if ($event->aprovado) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $this->isModerator($user) || $this->isOwner($user, $event);
    }

    private function isModerator(?User $user): bool
    {
        return $user !== null && $user->hasRole(['Administrador', 'Moderador']);
    }

    private function isOwner(?User $user, ?Event $event): bool
    {
        return $user !== null
            && $event !== null
            && $event->cadastradorID !== null
            && (int) $event->cadastradorID === (int) $user->id;
    }
}
