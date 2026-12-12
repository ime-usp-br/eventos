<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\BufferedOutput;

return new class extends Migration
{
    private const ANONYMIZED_NAME = 'Anonimizado';

    private const EMAIL_COLUMN = 'email_normalizado';

    private const UNIQUE_INDEX = 'registrations_evento_email_normalizado_unique';

    public function up(): void
    {
        $this->reportIntegrityAudit();
        $this->addCapacityColumn();
        $this->addNormalizedEmailColumn();
        $this->normalizeExistingEmails();
        $this->deduplicateRegistrations();
        $this->addUniqueRegistrationIndex();
    }

    /**
     * Rollback não destrutivo: reverte apenas o índice único, preservando as
     * colunas e os dados de negócio já persistidos (email_normalizado e
     * capacidadeMaxima). A remoção de colunas em produção exigiria uma janela
     * de manutenção deliberada e não é segura em rollout zero-downtime.
     */
    public function down(): void
    {
        if (! Schema::hasTable('registrations')) {
            return;
        }

        $index = $this->uniqueRegistrationIndex();

        if ($index === null) {
            return;
        }

        $this->detachEventForeignBeforeDroppingUnique();

        Schema::table('registrations', function (Blueprint $table) use ($index): void {
            $table->dropUnique($index);
        });

        $this->attachEventForeignKey();
    }

    /**
     * Executa o relatório somente de leitura do AuditDataIntegrity antes de
     * qualquer alteração, preservando a fotografia do legado para auditoria.
     */
    private function reportIntegrityAudit(): void
    {
        $output = new BufferedOutput();

        try {
            Artisan::call('data:audit-integrity', ['--json' => true], $output);
        } catch (\Throwable) {
            return;
        }

        $directory = storage_path('logs');

        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        @file_put_contents(
            $directory.'/data-integrity-audit.log',
            '['.now()->toIso8601String().'] '.$output->fetch().PHP_EOL,
            FILE_APPEND
        );
    }

    private function addCapacityColumn(): void
    {
        if (! Schema::hasTable('events') || Schema::hasColumn('events', 'capacidadeMaxima')) {
            return;
        }

        Schema::table('events', function (Blueprint $table): void {
            $table->unsignedInteger('capacidadeMaxima')->nullable()->after('inscricaoPeloSistema');
        });
    }

    private function addNormalizedEmailColumn(): void
    {
        if (! Schema::hasTable('registrations') || Schema::hasColumn('registrations', self::EMAIL_COLUMN)) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $table->string(self::EMAIL_COLUMN, 255)->nullable()->after('email');
        });
    }

    private function normalizeExistingEmails(): void
    {
        if (! Schema::hasTable('registrations') || ! Schema::hasColumn('registrations', self::EMAIL_COLUMN)) {
            return;
        }

        DB::table('registrations')->select('id', 'email')->orderBy('id')->chunkById(500, function ($rows): void {
            foreach ($rows as $row) {
                $normalized = $this->normalizeEmail((string) $row->email);

                DB::table('registrations')->where('id', $row->id)->update([
                    self::EMAIL_COLUMN => $normalized !== '' ? $normalized : null,
                ]);
            }
        });
    }

    /**
     * Preserva como ativa a linha de menor id por (eventoID, email normalizado)
     * e anonimiza as demais conforme a política de retenção, mantendo-as para a
     * contagem estatística sem colidir com o índice único.
     */
    private function deduplicateRegistrations(): void
    {
        if (! Schema::hasTable('registrations') || ! Schema::hasColumn('registrations', self::EMAIL_COLUMN)) {
            return;
        }

        $groups = DB::table('registrations')
            ->select('eventoID', self::EMAIL_COLUMN, DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->whereNotNull('eventoID')
            ->whereNotNull(self::EMAIL_COLUMN)
            ->where(self::EMAIL_COLUMN, '<>', '')
            ->groupBy('eventoID', self::EMAIL_COLUMN)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($groups as $group) {
            $duplicatedIds = DB::table('registrations')
                ->where('eventoID', $group->eventoID)
                ->where(self::EMAIL_COLUMN, $group->{self::EMAIL_COLUMN})
                ->where('id', '<>', $group->keep_id)
                ->pluck('id');

            foreach ($duplicatedIds as $id) {
                $anonymizedEmail = 'anonimizado+'.$id.'@anonimizado.local';

                DB::table('registrations')->where('id', $id)->update([
                    'fullName' => self::ANONYMIZED_NAME,
                    'nickname' => self::ANONYMIZED_NAME,
                    'email' => $anonymizedEmail,
                    self::EMAIL_COLUMN => $anonymizedEmail,
                    'passport' => null,
                    'rg' => null,
                    'phone' => '0000000000',
                    'affiliation' => self::ANONYMIZED_NAME,
                    'position' => self::ANONYMIZED_NAME,
                    'department' => self::ANONYMIZED_NAME,
                    'cep' => '00000000',
                    'address' => self::ANONYMIZED_NAME,
                    'city' => self::ANONYMIZED_NAME,
                    'state' => 'NI',
                    'country' => 'NI',
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function addUniqueRegistrationIndex(): void
    {
        if (! Schema::hasTable('registrations') || ! Schema::hasColumn('registrations', self::EMAIL_COLUMN)) {
            return;
        }

        if ($this->uniqueRegistrationIndex() !== null) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $table->unique(['eventoID', self::EMAIL_COLUMN], self::UNIQUE_INDEX);
        });
    }

    private function uniqueRegistrationIndex(): ?string
    {
        foreach (Schema::getIndexes('registrations') as $index) {
            if ($index['unique'] && $index['columns'] === ['eventoID', self::EMAIL_COLUMN]) {
                return $index['name'];
            }
        }

        return null;
    }

    /**
     * A chave estrangeira de eventoID precisa de um índice de suporte. Como o
     * MySQL vincula a FK ao índice existente ao criá-la, o rollback desvincula
     * a chave, garante um índice dedicado, remove o índice único e restaura a FK.
     */
    private function detachEventForeignBeforeDroppingUnique(): void
    {
        if ($this->hasEventForeign()) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->dropForeign(['eventoID']);
            });
        }

        foreach (Schema::getIndexes('registrations') as $index) {
            if (($index['columns'][0] ?? null) === 'eventoID'
                && $index['name'] !== self::UNIQUE_INDEX) {
                return;
            }
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $table->index('eventoID', 'registrations_eventoID_support_index');
        });
    }

    private function attachEventForeignKey(): void
    {
        if ($this->hasEventForeign() || ! Schema::hasTable('events')) {
            return;
        }

        Schema::table('registrations', function (Blueprint $table): void {
            $table->foreign('eventoID')->references('id')->on('events')->nullOnDelete();
        });
    }

    private function hasEventForeign(): bool
    {
        foreach (Schema::getForeignKeys('registrations') as $foreignKey) {
            if (in_array('eventoID', $foreignKey['columns'], true)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
};
