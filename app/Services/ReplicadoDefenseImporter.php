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
use Uspdev\Replicado\DB as ReplicadoDB;

class ReplicadoDefenseImporter
{
    private const NIVEIS = [
        "ME" => "Mestrado",
        "DO" => "Doutorado",
        "DD" => "Doutorado Direto",
    ];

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

    private const SIGLAS = [
        "Matemática Aplicada" => "MAP",
        "Estatística" => "MAE",
        "Probabilidade e Estatística" => "MAE",
        "Ciência da Computação" => "MAC",
        "Mestrado Profissional em Ensino de Matemática" => "MPEM",
        "Ensino de Matemática" => "MPEM",
        "Bioinformática" => "BIOINFO",
        "Matemática" => "MAT",
    ];

    /**
     * Importa as defesas do Replicado mantendo uma transação local por aluno.
     *
     * @return array{processed:int,skipped:int}
     */
    public function import(): array
    {
        $alunos = array_unique(ReplicadoDB::fetchAll($this->studentsQuery()), SORT_REGULAR);

        $processed = 0;
        $skipped = 0;

        foreach ($alunos as $aluno) {
            $nivel = self::NIVEIS[$aluno["nivpgm"]] ?? null;
            $sigla = self::SIGLAS[$aluno["nomcur"]] ?? null;

            if ($nivel === null || $sigla === null) {
                Log::warning("Importação de defesa ignorada: nível ou curso desconhecido.", [
                    "codpes" => $aluno["codpes"] ?? null,
                    "nivpgm" => $aluno["nivpgm"] ?? null,
                    "nomcur" => $aluno["nomcur"] ?? null,
                ]);
                $skipped++;
                continue;
            }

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
                    $vinculo = self::VINCULOS[$membro["vinculo"]] ?? null;

                    if ($vinculo === null) {
                        Log::warning("Importação de membro de banca ignorada: vínculo desconhecido.", [
                            "codpes" => $membro["codpes"] ?? null,
                            "vinculo" => $membro["vinculo"] ?? null,
                        ]);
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
                            "staptp" => $membro["staptp"] === "S" ? 1 : 0,
                        ]
                    );
                }

                foreach ($orientadores as $orientador) {
                    $tipo = self::TIPOS[$orientador["tipo"]] ?? null;

                    if ($tipo === null) {
                        Log::warning("Importação de orientador ignorada: tipo desconhecido.", [
                            "codpes" => $orientador["codpes"] ?? null,
                            "tipo" => $orientador["tipo"] ?? null,
                        ]);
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
        }

        return [
            "processed" => $processed,
            "skipped" => $skipped,
        ];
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
