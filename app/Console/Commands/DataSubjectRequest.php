<?php

namespace App\Console\Commands;

use App\Services\DataSubjectRequestService;
use Illuminate\Console\Command;
use RuntimeException;

class DataSubjectRequest extends Command
{
    protected $signature = 'privacy:dsar
        {--type= : access, correction, export, deletion|delete ou anonymization}
        {--subject= : Identificador do titular}
        {--subject-type=auto : registration, user, student ou auto}
        {--dry-run : Relata o escopo e o resultado sem persistir trilha nem alterar dados}
        {--operator=system : Operador responsável pelo atendimento}
        {--notes= : Observações registradas na trilha}
        {--evidence= : Caminho relativo de evidência (padrão: privacy/dsar/...)}
        {--complete= : ID do pedido de correção a encerrar formalmente com evidência}';

    protected $description = 'Atende pedido de titular (DSAR) com escopo completo, SLA e trilha de auditoria';

    public function handle(DataSubjectRequestService $dsar): int
    {
        $type = (string) $this->option('type');
        $subject = (string) $this->option('subject');
        $subjectType = (string) $this->option('subject-type');
        $complete = $this->option('complete');

        if ($complete !== null && $complete !== '') {
            if (! ctype_digit((string) $complete)) {
                $this->error('--complete deve ser o identificador numérico de um pedido de correção.');

                return self::FAILURE;
            }

            try {
                $result = $dsar->handle(
                    'correction',
                    'auto',
                    0,
                    false,
                    (string) $this->option('operator'),
                    $this->option('notes') !== null ? (string) $this->option('notes') : null,
                    $this->option('evidence') !== null ? (string) $this->option('evidence') : null,
                    (int) $complete,
                );
            } catch (RuntimeException $exception) {
                $this->error($exception->getMessage());

                return self::FAILURE;
            }

            $this->info(sprintf(
                'Pedido de correção #%s concluído; evidência em %s.',
                $result['request']?->id ?? $complete,
                $result['evidence_path'] ?? '-'
            ));

            return self::SUCCESS;
        }

        if ($type === '' || $subject === '') {
            $this->error('Informe --type e --subject.');

            return self::FAILURE;
        }

        if (! ctype_digit($subject)) {
            $this->error('--subject deve ser um identificador numérico.');

            return self::FAILURE;
        }

        $destructive = in_array(strtolower(trim($type)), ['delete', 'deletion', 'anonymization'], true);

        if ($destructive && $subjectType === 'auto') {
            $this->error(
                'Pedidos destrutivos exigem --subject-type explícito (registration, user ou student): '
                .'"auto" pode selecionar o titular errado quando os identificadores colidem.'
            );

            return self::FAILURE;
        }

        try {
            $result = $dsar->handle(
                $type,
                $subjectType,
                (int) $subject,
                (bool) $this->option('dry-run'),
                (string) $this->option('operator'),
                $this->option('notes') !== null ? (string) $this->option('notes') : null,
                $this->option('evidence') !== null ? (string) $this->option('evidence') : null,
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line(sprintf(
            'Titular: %s#%s | tipo: %s | SLA: %d dia(s)',
            $result['subject']['type'],
            $result['subject']['id'],
            $result['request_type'],
            $result['sla_days']
        ));
        $this->line('Escopo: '.implode(', ', $result['scope']));

        if ($result['dry_run']) {
            $this->info('Dry-run: nenhuma trilha foi persistida e nenhum dado foi alterado.');

            if (is_array($result['result'])) {
                $this->line('Resultado previsto: '.json_encode($result['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            return self::SUCCESS;
        }

        $request = $result['request'];

        $this->info(sprintf(
            'Pedido #%s concluído; vencimento em %s; evidência em %s.',
            $request?->id ?? '-',
            $result['due_at']->toDateTimeString(),
            $result['evidence_path'] ?? '-'
        ));

        return self::SUCCESS;
    }
}
