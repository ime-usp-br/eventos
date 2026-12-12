<?php

namespace App\Services;

use App\Models\Advisor;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Defense;
use App\Models\Student;
use App\Models\Thesis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use Uspdev\Replicado\DB as ReplicadoDB;

class ReplicadoDefenseImporter
{
    public const TIMEOUT_EXIT_CODE = 124;

    private const TIPOS = [
        "ORI" => "Orientador",
        "COO" => "Coorientador",
    ];

    private const VINCULOS = [
        "PRE" => "Presidente",
        "TIT" => "Titular",
        "SUP" => "Suplente",
        "SUB" => "Substituto",
    ];

    /**
     * Importa as defesas do Replicado isolando falhas por aluno em uma fila de
     * rejeitados, sem interromper o restante do lote.
     *
     * @return array{processed:int,skipped:int,rejected:array<int,array<string,mixed>>}
     */
    public function import(): array
    {
        $levels = (array) config("import.defenses.levels", []);
        $courses = (array) config("import.defenses.courses", []);

        $alunos = array_unique(ReplicadoDB::fetchAll($this->studentsQuery()), SORT_REGULAR);

        $processed = 0;
        $skipped = 0;
        $rejected = [];

        foreach ($alunos as $aluno) {
            $invalidReason = $this->invalidStudentReason($aluno);

            if ($invalidReason !== null) {
                $rejected[] = [
                    "stage" => "validacao",
                    "reason" => $invalidReason,
                ];

                Log::channel("alerts")->warning(
                    "Importação de defesa rejeitada: registro de discente inválido.",
                    [
                        "stage" => "validacao",
                        "reason" => $invalidReason,
                    ]
                );

                continue;
            }

            $nivel = $levels[$aluno["nivpgm"]] ?? null;
            $sigla = $courses[$aluno["nomcur"]] ?? null;

            if ($nivel === null || $sigla === null) {
                $context = [
                    "stage" => "catalogo",
                    "nivpgm" => $aluno["nivpgm"],
                    "nomcur" => $aluno["nomcur"],
                ];

                $rejected[] = $context;

                Log::channel("alerts")->warning(
                    "Importação de defesa ignorada: curso ou nível fora do catálogo oficial.",
                    $context
                );

                $skipped++;
                continue;
            }

            try {
                $theses = $this->uniqueRows(ReplicadoDB::fetchAll($this->thesisQuery(), [
                    "codpes" => $aluno["codpes"],
                ]));

                $membros = $this->uniqueRows(ReplicadoDB::fetchAll($this->committeeQuery(), [
                    "codpes" => $aluno["codpes"],
                ]));

                $orientadores = $this->uniqueRows(ReplicadoDB::fetchAll($this->advisorQuery(), [
                    "codpespgm" => $aluno["codpes"],
                    "staort" => "AT",
                ]));

                DB::transaction(function () use ($aluno, $nivel, $sigla, $theses, $membros, $orientadores) {
                    $estudante = Student::updateOrCreate(
                        ["codpes" => $aluno["codpes"]],
                        ["nome" => $aluno["nompes"], "sexo" => $aluno["sexo"]]
                    );

                    $defesa = Defense::updateOrCreate(
                        [
                            "nivel" => $nivel,
                            "programa" => $aluno["nomcur"],
                            "alunoID" => $estudante->id,
                        ],
                        ["sigla" => $sigla]
                    );

                    if ($theses !== []) {
                        $thesis = $theses[0];
                        $thesis["alunoID"] = $estudante->id;
                        $thesis["defesaID"] = $defesa->id;

                        Thesis::updateOrCreate(["defesaID" => $defesa->id], $thesis);
                    }

                    $banca = Committee::firstOrCreate(["defesaID" => $defesa->id]);

                    foreach ($membros as $membro) {
                        $vinculo = self::VINCULOS[$membro["vinculo"] ?? null] ?? null;

                        if ($vinculo === null) {
                            Log::channel("alerts")->warning(
                                "Importação de membro de banca ignorada: vínculo desconhecido.",
                                [
                                    "vinculo" => $membro["vinculo"] ?? null,
                                ]
                            );
                            continue;
                        }

                        CommitteeMember::updateOrCreate(
                            [
                                "bancaID" => $banca->id,
                                "codpes" => $membro["codpes"],
                            ],
                            [
                                "nome" => $membro["nome"],
                                "sexo" => $membro["sexo"],
                                "vinculo" => $vinculo,
                                "staptp" => ($membro["staptp"] ?? null) === "S" ? 1 : 0,
                            ]
                        );
                    }

                    foreach ($orientadores as $orientador) {
                        $tipo = self::TIPOS[$orientador["tipo"] ?? null] ?? null;

                        if ($tipo === null) {
                            Log::channel("alerts")->warning(
                                "Importação de orientador ignorada: tipo desconhecido.",
                                [
                                    "tipo" => $orientador["tipo"] ?? null,
                                ]
                            );
                            continue;
                        }

                        $advisor = Advisor::updateOrCreate(
                            [
                                "codpes" => $orientador["codpes"],
                                "tipo" => $tipo,
                            ],
                            [
                                "nome" => $orientador["nome"],
                                "sexo" => $orientador["sexo"],
                            ]
                        );

                        $advisor->orientandos()->syncWithoutDetaching([$estudante->id]);
                    }
                });

                $processed++;
            } catch (Throwable $exception) {
                if ($exception instanceof RuntimeException && $exception->getCode() === self::TIMEOUT_EXIT_CODE) {
                    throw $exception;
                }

                $rejected[] = [
                    "stage" => "persistencia",
                    "nivpgm" => $aluno["nivpgm"],
                    "nomcur" => $aluno["nomcur"],
                    "reason" => "falha ao processar o discente",
                    "exception" => $exception::class,
                ];

                Log::channel("alerts")->warning(
                    "Importação de defesa rejeitada: falha ao processar discente.",
                    [
                        "stage" => "persistencia",
                        "nivpgm" => $aluno["nivpgm"],
                        "nomcur" => $aluno["nomcur"],
                        "exception" => $exception::class,
                    ]
                );
            }
        }

        return [
            "processed" => $processed,
            "skipped" => $skipped,
            "rejected" => $rejected,
        ];
    }

    /**
     * @param array<string,mixed> $aluno
     */
    private function invalidStudentReason(array $aluno): ?string
    {
        $codpes = $aluno["codpes"] ?? null;

        if (! is_numeric($codpes) || (int) $codpes <= 0) {
            return "codpes_ausente_ou_invalido";
        }

        foreach (["nompes", "nivpgm", "nomcur", "sexo"] as $field) {
            $value = $aluno[$field] ?? null;

            if (! is_string($value) || trim($value) === "") {
                return "campo_invalido:" . $field;
            }
        }

        return null;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private function uniqueRows(array $rows): array
    {
        return array_values(array_unique($rows, SORT_REGULAR));
    }

    private function studentsQuery(): string
    {
        $query = " SELECT VP.codpes, VP.nompes, AGP.nivpgm, NC.nomcur, P.sexpes as sexo";
        $query .= " FROM CURSO as C, NOMECURSO as NC, AREA as A, AGPROGRAMA as AGP, VINCULOPESSOAUSP as VP, PESSOA as P";
        $query .= " WHERE C.sglclg = 'CPG'";
        $query .= " AND C.codclg IN (45,95)";
        $query .= " AND NC.codcur = C.codcur";
        $query .= " AND A.codcur = C.codcur";
        $query .= " AND AGP.codare = A.codare";
        $query .= " AND AGP.dtadfapgm IS NULL ";
        $query .= " AND AGP.dtaaprbantrb IS NOT NULL";
        $query .= " AND NC.dtafimcur IS NULL";
        $query .= " AND VP.codpes = AGP.codpes";
        $query .= " AND VP.sitatl = 'A'";
        $query .= " AND P.codpes = VP.codpes";

        return $query;
    }

    private function thesisQuery(): string
    {
        $query = " SELECT DET.tittrb as titulo, DET.rsutrb as resumo, DET.palcha as palavrasChave, DET.tittrbigl as title, DET.rsutrbigl as abstract, DET.palchaigl as keyWords";
        $query .= " FROM AGPROGRAMA as AGP, DDTDEPOSITOTRABALHO as DDT, DDTENTREGATRABALHO as DET";
        $query .= " WHERE AGP.codpes = :codpes";
        $query .= " AND AGP.dtadfapgm IS NULL ";
        $query .= " AND AGP.dtaaprbantrb IS NOT NULL";
        $query .= " AND DDT.codare = AGP.codare";
        $query .= " AND DDT.codpes = AGP.codpes";
        $query .= " AND DDT.numseqpgm = AGP.numseqpgm";
        $query .= " AND DET.coddpodgttrb = DDT.coddpodgttrb";

        return $query;
    }

    private function committeeQuery(): string
    {
        $query = " SELECT P.nompes as nome, P.codpes, R.vinptpbantrb as vinculo, P.sexpes as sexo, R.staptp";
        $query .= " FROM AGPROGRAMA as AGP, PESSOA as P, R48PGMTRBDOC as R";
        $query .= " WHERE AGP.codpes = :codpes";
        $query .= " AND AGP.dtadfapgm IS NULL ";
        $query .= " AND AGP.dtaaprbantrb IS NOT NULL";
        $query .= " AND R.codare = AGP.codare";
        $query .= " AND R.codpes = :codpes";
        $query .= " AND R.numseqpgm = AGP.numseqpgm";
        $query .= " AND P.codpes = R.codpesdct";

        return $query;
    }

    private function advisorQuery(): string
    {
        $query = " SELECT VP.nompes as nome, VP.codpes, R.tiport as tipo, P.sexpes as sexo";
        $query .= " FROM AGPROGRAMA as AGP, VINCULOPESSOAUSP as VP, PESSOA as P, R39PGMORIDOC as R";
        $query .= " WHERE AGP.codpes = :codpespgm";
        $query .= " AND AGP.dtadfapgm IS NULL ";
        $query .= " AND AGP.dtaaprbantrb IS NOT NULL";
        $query .= " AND R.codare = AGP.codare";
        $query .= " AND R.codpespgm = :codpespgm";
        $query .= " AND R.numseqpgm = AGP.numseqpgm";
        $query .= " AND R.staort = :staort";
        $query .= " AND R.dtafimort IS NULL";
        $query .= " AND VP.codpes = R.codpes";
        $query .= " AND P.codpes = VP.codpes";

        return $query;
    }
}
