<?php

namespace Tests\Feature\Privacy;

use App\Models\Defense;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Database\Factories\AdvisorFactory;
use Database\Factories\AttachmentFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_expired_registrations_and_attachments_are_purged_with_files_and_queue_payloads(): void
    {
        $expiredEvent = EventFactory::new()->create([
            'dataInicial' => now()->subDays(500)->format('d/m/Y'),
            'dataFinal' => null,
        ]);
        $recentEvent = EventFactory::new()->create([
            'dataInicial' => now()->subDays(1)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $expiredRegistration = RegistrationFactory::new()->create([
            'eventoID' => $expiredEvent->id,
            'email' => 'expirado@example.test',
        ]);
        $recentRegistration = RegistrationFactory::new()->create([
            'eventoID' => $recentEvent->id,
            'email' => 'recente@example.test',
        ]);

        $expiredPath = 'attachments/expirado.pdf';
        $recentPath = 'attachments/recente.pdf';
        Storage::disk('local')->put($expiredPath, 'conteudo-expirado');
        Storage::disk('local')->put($recentPath, 'conteudo-recente');

        $expiredAttachment = AttachmentFactory::new()->create([
            'eventoID' => $expiredEvent->id,
            'nome' => 'expirado.pdf',
            'caminhoArquivo' => $expiredPath,
        ]);
        $recentAttachment = AttachmentFactory::new()->create([
            'eventoID' => $recentEvent->id,
            'nome' => 'recente.pdf',
            'caminhoArquivo' => $recentPath,
        ]);

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['email' => 'expirado@example.test']),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => 'dsar-expired-job',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['email' => 'expirado@example.test']),
            'exception' => 'falha simulada',
            'failed_at' => now(),
        ]);

        $this->artisan('privacy:purge-registrations')->assertExitCode(0);

        $this->assertDatabaseMissing('registrations', ['id' => $expiredRegistration->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $expiredAttachment->id]);
        $this->assertDatabaseHas('registrations', ['id' => $recentRegistration->id]);
        $this->assertDatabaseHas('attachments', ['id' => $recentAttachment->id]);

        Storage::disk('local')->assertMissing($expiredPath);
        Storage::disk('local')->assertExists($recentPath);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'purge',
            'entity' => 'registrations',
            'result' => 'success',
        ]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'purge',
            'entity' => 'attachments',
            'result' => 'success',
        ]);
    }

    public function test_purge_dry_run_reports_without_changing_data(): void
    {
        $event = EventFactory::new()->create([
            'dataInicial' => now()->subDays(500)->format('d/m/Y'),
            'dataFinal' => null,
        ]);

        $registration = RegistrationFactory::new()->create([
            'eventoID' => $event->id,
            'email' => 'dryrun@example.test',
        ]);

        $path = 'attachments/dryrun.pdf';
        Storage::disk('local')->put($path, 'conteudo');
        $attachment = AttachmentFactory::new()->create([
            'eventoID' => $event->id,
            'caminhoArquivo' => $path,
        ]);

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['email' => 'dryrun@example.test']),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->timestamp,
            'created_at' => now()->timestamp,
        ]);

        $this->artisan('privacy:purge-registrations', ['--dry-run' => true])
            ->expectsOutputToContain('Dry-run')
            ->assertExitCode(0);

        $this->assertDatabaseHas('registrations', ['id' => $registration->id]);
        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);
        $this->assertDatabaseCount('jobs', 1);
        Storage::disk('local')->assertExists($path);
        $this->assertDatabaseCount('privacy_audit_logs', 0);
    }

    public function test_academic_data_and_users_are_irreversibly_anonymized_after_retention(): void
    {
        config([
            'privacy.entities.defenses.retention_days' => 365,
            'privacy.entities.theses.retention_days' => 365,
            'privacy.entities.students.retention_days' => 365,
            'privacy.entities.advisors.retention_days' => 365,
            'privacy.entities.committee_members.retention_days' => 365,
        ]);

        $oldStudent = StudentFactory::new()->create([
            'nome' => 'Aluno Antigo',
            'codpes' => 12345678,
            'sexo' => 'M',
        ]);
        $oldDefense = DefenseFactory::new()->create([
            'alunoID' => $oldStudent->id,
            'data' => now()->subDays(500)->format('d/m/Y'),
            'link' => 'https://meet.example.test/antigo',
        ]);
        $oldThesis = ThesisFactory::new()->create([
            'alunoID' => $oldStudent->id,
            'defesaID' => $oldDefense->id,
            'resumo' => 'Resumo com dado pessoal',
            'abstract' => 'Abstract with personal data',
            'palavrasChave' => 'pii, dado',
            'keyWords' => 'pii, data',
        ]);
        $oldCommittee = CommitteeFactory::new()->create(['defesaID' => $oldDefense->id]);
        $oldMember = CommitteeMemberFactory::new()->create([
            'bancaID' => $oldCommittee->id,
            'nome' => 'Membro Antigo',
            'codpes' => 22222222,
            'sexo' => 'F',
        ]);
        $oldAdvisor = AdvisorFactory::new()->create([
            'nome' => 'Orientador Antigo',
            'codpes' => 33333333,
            'sexo' => 'M',
        ]);
        $oldAdvisor->orientandos()->attach($oldStudent->id);

        $recentStudent = StudentFactory::new()->create(['nome' => 'Aluno Recente']);
        DefenseFactory::new()->create([
            'alunoID' => $recentStudent->id,
            'data' => now()->subDays(10)->format('d/m/Y'),
        ]);

        $oldUser = UserFactory::new()->create([
            'name' => 'Usuario Antigo',
            'email' => 'usuario-antigo@example.test',
        ]);
        $oldUser->forceFill(['codpes' => 44444444])->save();
        DB::table('users')->where('id', $oldUser->id)->update(['updated_at' => now()->subDays(500)]);

        $this->artisan('privacy:anonymize-academic')->assertExitCode(0);

        $this->assertDatabaseHas('students', [
            'id' => $oldStudent->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
            'sexo' => 'I',
        ]);
        $this->assertDatabaseHas('advisors', [
            'id' => $oldAdvisor->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
            'sexo' => 'I',
        ]);
        $this->assertDatabaseHas('committee_members', [
            'id' => $oldMember->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
            'sexo' => 'I',
        ]);
        $this->assertSame(
            '[anonimizado por política de retenção]',
            Thesis::query()->findOrFail($oldThesis->id)->getRawOriginal('resumo')
        );
        $this->assertNull(Defense::query()->findOrFail($oldDefense->id)->getRawOriginal('link'));

        $this->assertDatabaseHas('students', [
            'id' => $recentStudent->id,
            'nome' => 'Aluno Recente',
        ]);

        $freshUser = User::query()->findOrFail($oldUser->id);
        $this->assertSame('Anonimizado', $freshUser->name);
        $this->assertSame('anonimizado+'.$oldUser->id.'@anonimizado.local', $freshUser->email);
        $this->assertSame(0, (int) $freshUser->codpes);

        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'anonymize',
            'entity' => 'students',
            'result' => 'success',
        ]);
        $this->assertDatabaseHas('privacy_audit_logs', [
            'action' => 'anonymize',
            'entity' => 'users',
            'result' => 'success',
        ]);

        $this->artisan('privacy:anonymize-academic')->assertExitCode(0);

        $this->assertDatabaseHas('students', [
            'id' => $oldStudent->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
            'sexo' => 'I',
        ]);
        $this->assertDatabaseMissing('students', ['nome' => 'Aluno Antigo']);
        $this->assertDatabaseMissing('advisors', ['nome' => 'Orientador Antigo']);
    }

    public function test_retention_preserves_advisor_shared_with_active_student(): void
    {
        config([
            'privacy.entities.students.retention_days' => 365,
            'privacy.entities.advisors.retention_days' => 365,
        ]);

        $advisor = AdvisorFactory::new()->create([
            'nome' => 'Orientador Compartilhado',
            'codpes' => 55555555,
            'sexo' => 'M',
        ]);

        $expiredStudent = StudentFactory::new()->create([
            'nome' => 'Discente Expirado Compartilhado',
            'codpes' => 66666666,
        ]);
        DefenseFactory::new()->create([
            'alunoID' => $expiredStudent->id,
            'data' => now()->subDays(500)->format('d/m/Y'),
        ]);

        $activeStudent = StudentFactory::new()->create([
            'nome' => 'Discente Ativo Compartilhado',
            'codpes' => 77777777,
        ]);
        DefenseFactory::new()->create([
            'alunoID' => $activeStudent->id,
            'data' => now()->addDays(30)->format('d/m/Y'),
        ]);

        $advisor->orientandos()->attach($expiredStudent->id);
        $advisor->orientandos()->attach($activeStudent->id);

        $this->artisan('privacy:anonymize-academic')->assertExitCode(0);

        $this->assertDatabaseHas('students', [
            'id' => $expiredStudent->id,
            'nome' => 'Anonimizado',
            'codpes' => 0,
        ]);
        $this->assertDatabaseHas('advisors', [
            'id' => $advisor->id,
            'nome' => 'Orientador Compartilhado',
            'codpes' => 55555555,
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $activeStudent->id,
            'nome' => 'Discente Ativo Compartilhado',
        ]);
    }

    public function test_scheduler_lists_privacy_retention_commands(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('privacy:purge-registrations')
            ->expectsOutputToContain('privacy:anonymize-academic')
            ->assertSuccessful();
    }
}
