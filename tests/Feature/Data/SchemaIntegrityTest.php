<?php

namespace Tests\Feature\Data;

use App\Models\CommitteeMember;
use App\Models\EventModerationLog;
use App\Models\Thesis;
use Database\Factories\AttachmentFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SchemaIntegrityTest extends TestCase
{
    use DatabaseMigrations;

    public function runDatabaseMigrations()
    {
        $this->artisan('migrate:fresh');
        $this->app[\Illuminate\Contracts\Console\Kernel::class]->setArtisan(null);
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_schema_from_zero_enforces_references_uniqueness_and_native_dates(): void
    {
        $this->assertForeignKey('events', 'cadastradorID', 'users', 'set null');
        $this->assertForeignKey('events', 'moderadorID', 'users', 'set null');
        $this->assertForeignKey('events', 'localID', 'locations', 'restrict');
        $this->assertForeignKey('events', 'idiomaID', 'languages', 'restrict');
        $this->assertForeignKey('events', 'modalidadeID', 'modalities', 'restrict');
        $this->assertForeignKey('events', 'tipoID', 'kinds', 'restrict');
        $this->assertForeignKey('defenses', 'alunoID', 'students', 'restrict');
        $this->assertForeignKey('defenses', 'localID', 'locations', 'set null');
        $this->assertForeignKey('theses', 'defesaID', 'defenses', 'restrict');
        $this->assertForeignKey('committees', 'defesaID', 'defenses', 'restrict');
        $this->assertForeignKey('committee_members', 'bancaID', 'committees', 'restrict');
        $this->assertForeignKey('registrations', 'eventoID', 'events', 'set null');
        $this->assertForeignKey('attachments', 'eventoID', 'events', 'set null');
        $this->assertForeignKey('event_moderation_logs', 'eventoID', 'events', 'set null');

        $this->assertUniqueIndex('theses', 'defesaID');
        $this->assertUniqueIndex('committees', 'defesaID');

        $this->assertSame('date', strtolower(Schema::getColumnType('events', 'dataInicial')));
        $this->assertSame('date', strtolower(Schema::getColumnType('events', 'dataFinal')));
        $this->assertSame('date', strtolower(Schema::getColumnType('events', 'dataAprovacao')));
        $this->assertSame('datetime', strtolower(Schema::getColumnType('events', 'dataInicioInscricoes')));
        $this->assertSame('datetime', strtolower(Schema::getColumnType('events', 'dataFimInscricoes')));
        $this->assertSame('time', strtolower(Schema::getColumnType('events', 'horarioInicial')));
        $this->assertSame('time', strtolower(Schema::getColumnType('events', 'horarioFinal')));
        $this->assertSame('date', strtolower(Schema::getColumnType('defenses', 'data')));
        $this->assertSame('time', strtolower(Schema::getColumnType('defenses', 'horario')));

        $this->assertQueryFails(fn () => DefenseFactory::new()->create(['alunoID' => 999999]));

        $student = StudentFactory::new()->create();
        $defense = DefenseFactory::new()->create(['alunoID' => $student->id]);

        $thesis = ThesisFactory::new()->create([
            'alunoID' => $student->id,
            'defesaID' => $defense->id,
        ]);

        $this->assertQueryFails(fn () => Thesis::create([
            'titulo' => 'Duplicado',
            'alunoID' => $student->id,
            'defesaID' => $defense->id,
        ]));

        $committee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        $this->assertQueryFails(fn () => CommitteeFactory::new()->create(['defesaID' => $defense->id]));

        $event = EventFactory::new()->create();

        $this->assertQueryFails(fn () => DB::table('events')
            ->where('id', $event->id)
            ->update(['dataInicial' => '2026-02-31']));

        $this->assertSame($thesis->id, $thesis->fresh()->id);
        $this->assertSame($committee->id, $committee->fresh()->id);
    }

    public function test_dirty_legacy_mass_is_sanitized_and_temporal_migration_completes(): void
    {
        $this->dropForeignKeys();
        $this->dropUniqueConstraints();
        $this->revertReferenceColumnsToLegacyTypes();
        $this->revertTemporalColumnsToText();

        $validEvent = EventFactory::new()->create();

        DB::table('events')->where('id', $validEvent->id)->update([
            'cadastradorID' => 999999,
            'moderadorID' => 999998,
            'dataInicial' => '25/12/2026',
            'dataFinal' => '26/12/2026',
            'dataAprovacao' => '30/11/2026',
            'horarioInicial' => '10:00',
            'horarioFinal' => '12:00',
            'dataInicioInscricoes' => '01/12/2026 00:00:00',
            'dataFimInscricoes' => '20/12/2026 23:59:59',
        ]);

        $orphanEventId = DB::table('events')->insertGetId([
            'titulo' => 'Evento órfão legado',
            'cadastradorID' => 999997,
            'dataInicial' => '31/02/2026',
            'dataFinal' => null,
            'horarioInicial' => '09:00',
            'horarioFinal' => null,
            'localID' => 999996,
            'exigeInscricao' => false,
            'gratuito' => true,
            'emiteCertificado' => false,
            'idiomaID' => '999995',
            'nomeOrganizador' => 'Legado',
            'descricao' => 'Registro legado inválido',
            'aprovado' => false,
            'moderadorID' => null,
            'dataAprovacao' => null,
            'modalidadeID' => 999994,
            'tipoID' => 999993,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orphanDefense = DefenseFactory::new()->create();
        DB::table('defenses')->where('id', $orphanDefense->id)->update(['alunoID' => 999999]);

        $orphanThesis = ThesisFactory::new()->create(['defesaID' => 999999]);

        $orphanCommittee = CommitteeFactory::new()->create(['defesaID' => 999999]);
        $memberUnderOrphanCommittee = CommitteeMemberFactory::new()->create(['bancaID' => $orphanCommittee->id]);
        $orphanMember = CommitteeMemberFactory::new()->create(['bancaID' => 999999]);

        $student = StudentFactory::new()->create();
        $defense = DefenseFactory::new()->create(['alunoID' => $student->id]);

        $keptThesis = ThesisFactory::new()->create([
            'alunoID' => $student->id,
            'defesaID' => $defense->id,
        ]);
        $duplicateThesis = ThesisFactory::new()->create([
            'alunoID' => $student->id,
            'defesaID' => $defense->id,
        ]);

        $keptCommittee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);
        $duplicateCommittee = CommitteeFactory::new()->create(['defesaID' => $defense->id]);

        $keptMember = CommitteeMemberFactory::new()->create(['bancaID' => $keptCommittee->id]);
        $duplicateMember = CommitteeMemberFactory::new()->create(['bancaID' => $duplicateCommittee->id]);

        $registration = RegistrationFactory::new()->create();
        DB::table('registrations')->where('id', $registration->id)->update(['eventoID' => 999999]);

        $attachment = AttachmentFactory::new()->create();
        DB::table('attachments')->where('id', $attachment->id)->update(['eventoID' => 999999]);

        $log = EventModerationLog::create([
            'eventoID' => 999999,
            'evento_titulo' => 'Evento congelado',
            'acao' => EventModerationLog::ACAO_APROVADO,
            'estado_anterior' => 'pendente',
            'estado_novo' => 'aprovado',
            'payload' => ['origem' => 'legado'],
            'ocorrido_em' => now(),
        ]);

        $countsBefore = $this->tableCounts();

        $this->assertSame(0, Artisan::call('data:audit-integrity', ['--json' => true]));

        $report = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        foreach ([
            'events.cadastradorID',
            'events.moderadorID',
            'events.localID',
            'events.idiomaID',
            'events.modalidadeID',
            'events.tipoID',
            'defenses.alunoID',
            'theses.defesaID',
            'committees.defesaID',
            'committee_members.bancaID',
            'registrations.eventoID',
            'attachments.eventoID',
            'event_moderation_logs.eventoID',
        ] as $relation) {
            $this->assertGreaterThanOrEqual(
                1,
                $this->auditOrphanTotal($report, $relation),
                'Órfãos não reportados para '.$relation
            );
        }

        $thesesDuplicates = $this->auditDuplicate($report, 'theses.defesaID');
        $this->assertSame(1, $thesesDuplicates['groups']);
        $this->assertSame(2, $thesesDuplicates['rows']);

        $committeesDuplicates = $this->auditDuplicate($report, 'committees.defesaID');
        $this->assertSame(1, $committeesDuplicates['groups']);
        $this->assertSame(2, $committeesDuplicates['rows']);

        $invalidDates = $this->auditTemporal($report, 'events.dataInicial');
        $this->assertGreaterThanOrEqual(1, $invalidDates['total']);
        $this->assertTrue(
            collect($invalidDates['samples'])->contains(static fn (string $sample): bool => str_contains($sample, '31/02/2026')),
            'A amostra 31/02/2026 não foi reportada em events.dataInicial.'
        );

        $this->assertSame($countsBefore, $this->tableCounts());
        $this->assertSame('31/02/2026', DB::table('events')->where('id', $orphanEventId)->value('dataInicial'));

        $this->migration('2026_12_10_000400_harden_referential_integrity_and_unique_constraints.php')->up();
        $this->migration('2026_12_10_000500_convert_event_and_defense_temporal_columns.php')->up();

        $this->assertDatabaseMissing('events', ['id' => $orphanEventId]);
        $this->assertDatabaseMissing('defenses', ['id' => $orphanDefense->id]);
        $this->assertDatabaseMissing('theses', ['id' => $orphanThesis->id]);
        $this->assertDatabaseMissing('theses', ['id' => $duplicateThesis->id]);
        $this->assertDatabaseMissing('committees', ['id' => $orphanCommittee->id]);
        $this->assertDatabaseMissing('committees', ['id' => $duplicateCommittee->id]);
        $this->assertDatabaseMissing('committee_members', ['id' => $memberUnderOrphanCommittee->id]);
        $this->assertDatabaseMissing('committee_members', ['id' => $orphanMember->id]);

        $this->assertDatabaseHas('theses', ['id' => $keptThesis->id, 'defesaID' => $defense->id]);
        $this->assertDatabaseHas('committees', ['id' => $keptCommittee->id, 'defesaID' => $defense->id]);
        $this->assertSame(1, Thesis::where('defesaID', $defense->id)->count());
        $this->assertSame(1, DB::table('committees')->where('defesaID', $defense->id)->count());
        $this->assertSame(2, CommitteeMember::whereIn('id', [$keptMember->id, $duplicateMember->id])->where('bancaID', $keptCommittee->id)->count());

        $this->assertNull(DB::table('events')->where('id', $validEvent->id)->value('cadastradorID'));
        $this->assertNull(DB::table('events')->where('id', $validEvent->id)->value('moderadorID'));
        $this->assertNull(DB::table('registrations')->where('id', $registration->id)->value('eventoID'));
        $this->assertNull(DB::table('attachments')->where('id', $attachment->id)->value('eventoID'));
        $this->assertNull(DB::table('event_moderation_logs')->where('id', $log->id)->value('eventoID'));
        $this->assertSame('Evento congelado', DB::table('event_moderation_logs')->where('id', $log->id)->value('evento_titulo'));
        $this->assertSame(
            ['origem' => 'legado'],
            json_decode((string) DB::table('event_moderation_logs')->where('id', $log->id)->value('payload'), true)
        );

        $this->assertUniqueIndex('theses', 'defesaID');
        $this->assertUniqueIndex('committees', 'defesaID');
        $this->assertForeignKey('theses', 'defesaID', 'defenses', 'restrict');
        $this->assertForeignKey('committees', 'defesaID', 'defenses', 'restrict');

        $this->assertSame('2026-12-25', DB::table('events')->where('id', $validEvent->id)->value('dataInicial'));
        $this->assertSame('2026-12-26', DB::table('events')->where('id', $validEvent->id)->value('dataFinal'));
        $this->assertSame('2026-11-30', DB::table('events')->where('id', $validEvent->id)->value('dataAprovacao'));
        $this->assertSame('10:00:00', DB::table('events')->where('id', $validEvent->id)->value('horarioInicial'));
        $this->assertSame('12:00:00', DB::table('events')->where('id', $validEvent->id)->value('horarioFinal'));
        $this->assertSame('2026-12-01 00:00:00', DB::table('events')->where('id', $validEvent->id)->value('dataInicioInscricoes'));
        $this->assertSame('2026-12-20 23:59:59', DB::table('events')->where('id', $validEvent->id)->value('dataFimInscricoes'));

        $this->assertSame('date', strtolower(Schema::getColumnType('events', 'dataInicial')));
        $this->assertSame('datetime', strtolower(Schema::getColumnType('events', 'dataInicioInscricoes')));
        $this->assertSame('time', strtolower(Schema::getColumnType('events', 'horarioInicial')));
        $this->assertSame('date', strtolower(Schema::getColumnType('defenses', 'data')));
        $this->assertSame('time', strtolower(Schema::getColumnType('defenses', 'horario')));
    }

    public function test_temporal_migration_aborts_with_report_instead_of_nulling_invalid_values(): void
    {
        $event = EventFactory::new()->create();

        Schema::table('events', function (Blueprint $table): void {
            $table->string('dataInicial', 191)->nullable(false)->change();
        });

        DB::table('events')->where('id', $event->id)->update(['dataInicial' => '31/02/2026']);

        try {
            $this->migration('2026_12_10_000500_convert_event_and_defense_temporal_columns.php')->up();
            $this->fail('A conversão temporal deveria abortar com relatório.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('events.dataInicial', $exception->getMessage());
            $this->assertStringContainsString('31/02/2026', $exception->getMessage());
        }

        $this->assertSame('31/02/2026', DB::table('events')->where('id', $event->id)->value('dataInicial'));
    }

    public function test_event_deletion_preserves_frozen_moderation_trail(): void
    {
        $event = EventFactory::new()->create();

        $log = EventModerationLog::create([
            'eventoID' => $event->id,
            'evento_titulo' => $event->titulo,
            'acao' => EventModerationLog::ACAO_APROVADO,
            'estado_anterior' => 'pendente',
            'estado_novo' => 'aprovado',
            'autor_nome' => 'Moderador',
            'justificativa' => 'Aprovado',
            'payload' => ['titulo' => $event->titulo, 'estado' => 'aprovado'],
            'ocorrido_em' => now(),
        ]);

        $event->delete();

        $preserved = $log->fresh();

        $this->assertNotNull($preserved);
        $this->assertNull($preserved->eventoID);
        $this->assertSame($log->evento_titulo, $preserved->evento_titulo);
        $this->assertEquals(['titulo' => $log->evento_titulo, 'estado' => 'aprovado'], $preserved->payload);
    }

    private function migration(string $file)
    {
        return require database_path('migrations/'.$file);
    }

    private function assertForeignKey(string $table, string $column, string $parent, string $onDelete): void
    {
        $found = null;

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if (in_array($column, $foreignKey['columns'], true)) {
                $found = $foreignKey;

                break;
            }
        }

        $this->assertNotNull($found, 'Chave estrangeira ausente para '.$table.'.'.$column);
        $this->assertSame($parent, $found['foreign_table']);
        $this->assertSame($onDelete, strtolower((string) $found['on_delete']));
    }

    private function assertUniqueIndex(string $table, string $column): void
    {
        $found = false;

        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique'] && $index['columns'] === [$column]) {
                $found = true;

                break;
            }
        }

        $this->assertTrue($found, 'Índice único ausente para '.$table.'.'.$column);
    }

    private function assertQueryFails(callable $callback): void
    {
        try {
            $callback();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('A operação deveria ser rejeitada pelo banco de dados.');
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        $tables = [
            'events',
            'defenses',
            'theses',
            'committees',
            'committee_members',
            'registrations',
            'attachments',
            'event_moderation_logs',
        ];

        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    private function auditOrphanTotal(array $report, string $relation): int
    {
        foreach ($report['orphans'] ?? [] as $entry) {
            if ($entry['relation'] === $relation) {
                return (int) $entry['total'];
            }
        }

        $this->fail('Relação ausente no relatório de órfãos: '.$relation);
    }

    /**
     * @return array{relation:string, groups:int, rows:int}
     */
    private function auditDuplicate(array $report, string $relation): array
    {
        foreach ($report['duplicates'] ?? [] as $entry) {
            if ($entry['relation'] === $relation) {
                return $entry;
            }
        }

        $this->fail('Relação ausente no relatório de duplicatas: '.$relation);
    }

    /**
     * @return array{column:string, total:int, samples:array<int, string>}
     */
    private function auditTemporal(array $report, string $column): array
    {
        foreach ($report['invalid_temporal'] ?? [] as $entry) {
            if ($entry['column'] === $column) {
                return $entry;
            }
        }

        $this->fail('Coluna ausente no relatório temporal: '.$column);
    }

    private function dropForeignKeys(): void
    {
        foreach ([
            'events',
            'defenses',
            'theses',
            'committees',
            'committee_members',
            'registrations',
            'attachments',
            'event_moderation_logs',
        ] as $table) {
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                Schema::table($table, function (Blueprint $blueprint) use ($foreignKey): void {
                    $blueprint->dropForeign($foreignKey['name']);
                });
            }
        }
    }

    private function dropUniqueConstraints(): void
    {
        foreach ([
            ['table' => 'theses', 'column' => 'defesaID'],
            ['table' => 'committees', 'column' => 'defesaID'],
        ] as $constraint) {
            foreach (Schema::getIndexes($constraint['table']) as $index) {
                if ($index['unique'] && $index['columns'] === [$constraint['column']]) {
                    Schema::table($constraint['table'], function (Blueprint $blueprint) use ($index): void {
                        $blueprint->dropUnique($index['name']);
                    });
                }
            }
        }
    }

    private function revertReferenceColumnsToLegacyTypes(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->unsignedInteger('cadastradorID')->nullable()->change();
            $table->unsignedInteger('moderadorID')->nullable()->change();
            $table->unsignedInteger('localID')->change();
            $table->unsignedInteger('modalidadeID')->change();
            $table->unsignedInteger('tipoID')->change();
            $table->string('idiomaID', 191)->change();
        });

        Schema::table('defenses', function (Blueprint $table): void {
            $table->unsignedInteger('alunoID')->change();
            $table->unsignedInteger('localID')->nullable()->change();
        });

        Schema::table('theses', function (Blueprint $table): void {
            $table->unsignedInteger('defesaID')->change();
        });

        Schema::table('committees', function (Blueprint $table): void {
            $table->unsignedInteger('defesaID')->change();
        });

        Schema::table('committee_members', function (Blueprint $table): void {
            $table->unsignedInteger('bancaID')->change();
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->unsignedInteger('eventoID')->nullable()->change();
        });

        Schema::table('attachments', function (Blueprint $table): void {
            $table->unsignedInteger('eventoID')->change();
        });
    }

    private function revertTemporalColumnsToText(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('dataInicial', 191)->change();
            $table->string('dataFinal', 191)->nullable()->change();
            $table->string('dataAprovacao', 191)->nullable()->change();
            $table->string('dataInicioInscricoes', 191)->nullable()->change();
            $table->string('dataFimInscricoes', 191)->nullable()->change();
            $table->string('horarioInicial', 191)->change();
            $table->string('horarioFinal', 191)->nullable()->change();
        });

        Schema::table('defenses', function (Blueprint $table): void {
            $table->string('data', 191)->nullable()->change();
            $table->string('horario', 191)->nullable()->change();
        });
    }
}
