<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        "nome",
        "codpes",
        "sexo",
    ];

    protected $hidden = [
        'id',
        'codpes',
        'pivot',
        "created_at",
        "updated_at",
    ];

    public function orientadores()
    {
        return $this->belongsToMany(Advisor::class)->withPivot('anonymized_at');
    }

    public function orientadoresAtivos()
    {
        return $this->orientadores()->wherePivotNull('anonymized_at');
    }

    /**
     * Anonimiza apenas os vínculos de orientação deste discente, preservando
     * os demais vínculos do orientador com discentes ativos.
     */
    public function markAdvisorLinksAnonymized(): int
    {
        return DB::table('advisor_student')
            ->where('student_id', $this->getKey())
            ->whereNull('anonymized_at')
            ->update(['anonymized_at' => now()]);
    }

    public function defesas()
    {
        return $this->hasMany(Defense::class, "alunoID");
    }

    public function trabalhos()
    {
        return $this->hasMany(Thesis::class, "alunoID");
    }

    public function getOrientador()
    {
        return $this->orientadores()->where("tipo", "Orientador")->first();
    }
}
