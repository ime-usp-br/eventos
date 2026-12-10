<?php

namespace App\Services\Privacy;

use App\Models\Advisor;
use App\Models\Attachment;
use App\Models\CommitteeMember;
use App\Models\DataSubjectRequest;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PrivacyAuditLog;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class PrivacyDatabaseAdapter
{
    public function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * @param callable(Collection<int,Registration>):void $callback
     */
    public function chunkRegistrationsWithEvent(int $size, callable $callback): void
    {
        Registration::query()->with('evento')->chunkById($size, $callback);
    }

    /**
     * @param array<int,int> $ids
     */
    public function deleteRegistrationsByIds(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Registration::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param callable(Collection<int,Attachment>):void $callback
     */
    public function chunkAttachmentsWithEvent(int $size, callable $callback): void
    {
        Attachment::query()->with('evento')->chunkById($size, $callback);
    }

    public function deleteAttachmentById(int $id): void
    {
        Attachment::query()->whereKey($id)->delete();
    }

    /**
     * @return Collection<int,Attachment>
     */
    public function attachmentsForEvent(int $eventId): Collection
    {
        return Attachment::query()->where('eventoID', $eventId)->get();
    }

    /**
     * @param array<int,int> $eventIds
     * @return Collection<int,Attachment>
     */
    public function attachmentsForEventIds(array $eventIds): Collection
    {
        if ($eventIds === []) {
            return new Collection();
        }

        return Attachment::query()->whereIn('eventoID', $eventIds)->get();
    }

    /**
     * @return Collection<int,Attachment>
     */
    public function attachmentsForUser(User $user): Collection
    {
        $eventIds = Event::query()->where('cadastradorID', $user->id)->pluck('id')->all();

        return $this->attachmentsForEventIds($eventIds);
    }

    public function saveModel(Model $model): void
    {
        $model->save();
    }

    public function deleteModel(Model $model): void
    {
        $model->delete();
    }

    /**
     * @param callable(Collection<int,Model>):void $callback
     */
    public function chunkAnonymizable(string $entity, int $size, callable $callback): void
    {
        $this->anonymizableQuery($entity)->chunkById($size, $callback);
    }

    public function findDefense(?int $id): ?Defense
    {
        return $id === null ? null : Defense::query()->find($id);
    }

    public function deletePersonalAccessTokens(User $user): void
    {
        DB::table('personal_access_tokens')
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->id)
            ->delete();
    }

    public function deleteUserAccessLinks(User $user): void
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->id)
                ->delete();
        }
    }

    public function userHasAccessLinks(User $user): bool
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $exists = DB::table($table)
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->id)
                ->exists();

            if ($exists) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string,mixed> $attributes
     */
    public function createAuditLog(array $attributes): void
    {
        PrivacyAuditLog::create($attributes);
    }

    public function findRegistration(int $id): ?Registration
    {
        return Registration::query()->find($id);
    }

    public function findUser(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findStudent(int $id): ?Student
    {
        return Student::query()->find($id);
    }

    /**
     * @return Collection<int,Registration>
     */
    public function registrationsByEmail(string $email): Collection
    {
        return Registration::query()->where('email', $email)->get();
    }

    /**
     * @return Collection<int,User>
     */
    public function usersByEmail(string $email): Collection
    {
        return User::query()->where('email', $email)->get();
    }

    /**
     * @return Collection<int,Defense>
     */
    public function defensesForStudent(int $studentId): Collection
    {
        return Defense::query()->where('alunoID', $studentId)->get();
    }

    /**
     * @return Collection<int,Thesis>
     */
    public function thesesForStudent(int $studentId): Collection
    {
        return Thesis::query()->where('alunoID', $studentId)->get();
    }

    /**
     * @param array<int,int> $defenseIds
     * @return array<int,int>
     */
    public function committeeIdsForDefenses(array $defenseIds): array
    {
        if ($defenseIds === []) {
            return [];
        }

        return DB::table('committees')->whereIn('defesaID', $defenseIds)->pluck('id')->all();
    }

    /**
     * @param array<int,int> $committeeIds
     * @return Collection<int,CommitteeMember>
     */
    public function committeeMembersForCommittees(array $committeeIds): Collection
    {
        if ($committeeIds === []) {
            return new Collection();
        }

        return CommitteeMember::query()->whereIn('bancaID', $committeeIds)->get();
    }

    /**
     * @return Collection<int,Advisor>
     */
    public function advisorsForStudent(Student $student): Collection
    {
        return $student->orientadores()->get();
    }

    /**
     * @return Collection<int,Event>
     */
    public function eventsForUser(User $user): Collection
    {
        return Event::query()
            ->where('cadastradorID', $user->id)
            ->orWhere('moderadorID', $user->id)
            ->get();
    }

    /**
     * @param array<string,mixed> $attributes
     */
    public function createDataSubjectRequest(array $attributes): DataSubjectRequest
    {
        return DataSubjectRequest::create($attributes);
    }

    private function anonymizableQuery(string $entity)
    {
        return match ($entity) {
            'events' => Event::query(),
            'defenses' => Defense::query(),
            'theses' => Thesis::query(),
            'students' => Student::query()->with('defesas'),
            'advisors' => Advisor::query()->with('orientandos.defesas'),
            'committee_members' => CommitteeMember::query()->with('banca.defesa'),
            'users' => User::query(),
            default => throw new InvalidArgumentException("Entidade de anonimização desconhecida: {$entity}"),
        };
    }
}
