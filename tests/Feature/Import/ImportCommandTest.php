<?php

namespace Tests\Feature\Import;

use App\Models\Advisor;
use App\Models\Committee;
use App\Models\Defense;
use App\Models\Student;
use App\Models\Thesis;
use App\Services\ReplicadoDefenseImporter;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class ImportCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function studentRow(int $codpes, string $nivpgm = 'ME', string $nomcur = 'Matemática', string $nome = 'Aluno Teste'): array
    {
        return [
            'codpes' => $codpes,
            'nompes' => $nome,
            'nivpgm' => $nivpgm,
            'nomcur' => $nomcur,
            'sexo' => 'M',
        ];
    }

    private function thesisRow(string $titulo = 'Título da tese'): array
    {
        return [
            'titulo' => $titulo,
            'resumo' => 'Resumo',
            'palavrasChave' => 'palavra, chave',
            'title' => 'Thesis title',
            'abstract' => 'Abstract',
            'keyWords' => 'key, words',
        ];
    }

    private function committeeRow(): array
    {
        return [
            'nome' => 'Membro da banca',
            'codpes' => 555555,
            'vinculo' => 'TIT',
            'sexo' => 'F',
            'staptp' => 'S',
        ];
    }

    private function advisorRow(): array
    {
        return [
            'nome' => 'Orientador Teste',
            'codpes' => 777777,
            'tipo' => 'ORI',
            'sexo' => 'M',
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $students
     * @param array<int,array<int,array<string,mixed>>> $theses
     * @param array<int,array<int,array<string,mixed>>> $committee
     * @param array<int,array<int,array<string,mixed>>> $advisors
     */
    private function mockReplicado(
        array $students,
        array $theses = [],
        array $committee = [],
        array $advisors = []
    ): void {
        $db = Mockery::mock('alias:Uspdev\Replicado\DB');

        $db->shouldReceive('fetchAll')->andReturnUsing(
            function (string $query, array $param = []) use ($students, $theses, $committee, $advisors): array {
                if (str_contains($query, 'FROM CURSO as C')) {
                    return $students;
                }

                $codpes = $param['codpes'] ?? $param['codpespgm'] ?? null;

                if (str_contains($query, 'DDTDEPOSITOTRABALHO')) {
                    return $theses[$codpes] ?? [];
                }

                if (str_contains($query, 'R48PGMTRBDOC')) {
                    return $committee[$codpes] ?? [];
                }

                if (str_contains($query, 'R39PGMORIDOC')) {
                    return $advisors[$codpes] ?? [];
                }

                return [];
            }
        );
    }

    public function test_command_imports_defense_related_records(): void
    {
        $student = $this->studentRow(123456, 'ME', 'Matemática', 'Fulano de Tal');

        $this->mockReplicado(
            [$student],
            [123456 => [$this->thesisRow()]],
            [123456 => [$this->committeeRow()]],
            [123456 => [$this->advisorRow()]]
        );

        $this->artisan('import:defenses')->assertExitCode(0);

        $this->assertDatabaseHas('students', [
            'codpes' => 123456,
            'nome' => 'Fulano de Tal',
            'sexo' => 'M',
        ]);

        $aluno = Student::where('codpes', 123456)->firstOrFail();

        $this->assertDatabaseHas('defenses', [
            'alunoID' => $aluno->id,
            'nivel' => 'Mestrado',
            'programa' => 'Matemática',
            'sigla' => 'MAT',
        ]);

        $defesa = Defense::where('alunoID', $aluno->id)->firstOrFail();

        $this->assertDatabaseHas('theses', [
            'defesaID' => $defesa->id,
            'alunoID' => $aluno->id,
            'titulo' => 'Título da tese',
        ]);

        $banca = Committee::where('defesaID', $defesa->id)->firstOrFail();

        $this->assertDatabaseHas('committee_members', [
            'bancaID' => $banca->id,
            'codpes' => 555555,
            'vinculo' => 'Titular',
            'staptp' => 1,
        ]);

        $orientador = Advisor::where('codpes', 777777)->firstOrFail();

        $this->assertDatabaseHas('advisors', [
            'codpes' => 777777,
            'tipo' => 'Orientador',
            'nome' => 'Orientador Teste',
        ]);

        $this->assertDatabaseHas('advisor_student', [
            'advisor_id' => $orientador->id,
            'student_id' => $aluno->id,
        ]);
    }

    public function test_rerun_does_not_duplicate_records(): void
    {
        $student = $this->studentRow(123456);

        $this->mockReplicado(
            [$student],
            [123456 => [$this->thesisRow()]],
            [123456 => [$this->committeeRow()]],
            [123456 => [$this->advisorRow()]]
        );

        $this->artisan('import:defenses')->assertExitCode(0);
        $this->artisan('import:defenses')->assertExitCode(0);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, Defense::count());
        $this->assertSame(1, Thesis::count());
        $this->assertSame(1, Committee::count());
        $this->assertSame(1, \App\Models\CommitteeMember::count());
        $this->assertSame(1, Advisor::count());
        $this->assertDatabaseCount('advisor_student', 1);
    }

    public function test_failure_while_importing_second_student_does_not_leave_partial_writes(): void
    {
        $first = $this->studentRow(111111, 'ME', 'Matemática', 'Primeiro Aluno');
        $second = $this->studentRow(222222, 'DO', 'Matemática', 'Segundo Aluno');

        $this->mockReplicado(
            [$first, $second],
            [
                111111 => [$this->thesisRow('Primeira tese')],
                222222 => [$this->thesisRow('Segunda tese')],
            ],
            [
                111111 => [$this->committeeRow()],
                222222 => [$this->committeeRow()],
            ],
            [
                111111 => [$this->advisorRow()],
                222222 => [$this->advisorRow()],
            ]
        );

        $calls = 0;
        Thesis::creating(function () use (&$calls) {
            $calls++;

            if ($calls === 2) {
                throw new RuntimeException('falha simulada no meio da importação');
            }
        });

        try {
            app(ReplicadoDefenseImporter::class)->import();
            $this->fail('A falha simulada deveria interromper a importação.');
        } catch (RuntimeException $exception) {
            $this->assertSame('falha simulada no meio da importação', $exception->getMessage());
        }

        $this->assertDatabaseHas('students', ['codpes' => 111111]);
        $this->assertDatabaseMissing('students', ['codpes' => 222222]);
        $this->assertDatabaseMissing('defenses', ['nivel' => 'Doutorado']);
        $this->assertSame(1, Student::count());
        $this->assertSame(1, Defense::count());
        $this->assertSame(1, Thesis::count());
        $this->assertSame(1, Committee::count());
        $this->assertSame(1, \App\Models\CommitteeMember::count());
        $this->assertSame(1, Advisor::count());
        $this->assertDatabaseCount('advisor_student', 1);
    }

    public function test_unknown_level_or_course_is_logged_and_skipped(): void
    {
        $unknownLevel = $this->studentRow(333333, 'XX', 'Matemática');
        $unknownCourse = $this->studentRow(444444, 'ME', 'Curso Inexistente');
        $valid = $this->studentRow(123456, 'ME', 'Matemática');

        $this->mockReplicado(
            [$unknownLevel, $unknownCourse, $valid],
            [123456 => [$this->thesisRow()]],
            [123456 => [$this->committeeRow()]],
            [123456 => [$this->advisorRow()]]
        );

        Log::spy();

        $result = app(ReplicadoDefenseImporter::class)->import();

        Log::shouldHaveReceived('warning')->twice();

        $this->assertSame(1, $result['processed']);
        $this->assertSame(2, $result['skipped']);
        $this->assertDatabaseHas('students', ['codpes' => 123456]);
        $this->assertDatabaseMissing('students', ['codpes' => 333333]);
        $this->assertDatabaseMissing('students', ['codpes' => 444444]);
        $this->assertSame(1, Student::count());
    }

    public function test_manual_route_imports_same_records_as_command(): void
    {
        $student = $this->studentRow(123456);

        $this->mockReplicado(
            [$student],
            [123456 => [$this->thesisRow()]],
            [123456 => [$this->committeeRow()]],
            [123456 => [$this->advisorRow()]]
        );

        $user = UserFactory::new()->create();
        Role::findOrCreate('Administrador', 'web');
        $user->assignRole('Administrador');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user)
            ->get(route('defenses.import'))
            ->assertRedirect();

        $aluno = Student::where('codpes', 123456)->firstOrFail();
        $defesa = Defense::where('alunoID', $aluno->id)->firstOrFail();

        $this->assertDatabaseHas('theses', [
            'defesaID' => $defesa->id,
            'titulo' => 'Título da tese',
        ]);
        $this->assertDatabaseHas('committee_members', ['codpes' => 555555]);
        $this->assertDatabaseHas('advisor_student', ['student_id' => $aluno->id]);
    }
}
