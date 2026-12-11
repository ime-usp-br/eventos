<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\Committee;
use App\Models\Location;
use Carbon\Carbon;

class Defense extends Model
{
    use HasFactory;

    protected $fillable = [
        'nivel',
        'programa',
        'sigla',
        'data',
        'horario',
        'link',
        'localID',
        'alunoID',
    ];

    protected $hidden = [
        'id',
        'alunoID',
        'localID',
        "created_at",
        "updated_at",
    ];

    protected $casts = [
        'data' => 'date:d/m/Y',
        'horario' => 'datetime:H:i',
    ];

    public function setDataAttribute($value)
    {
        $this->attributes['data'] = $this->normalizeDate($value);
    }

    public function getDataAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setHorarioAttribute($value)
    {
        $this->attributes['horario'] = $this->normalizeTime($value);
    }

    public function getHorarioAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('H:i') : null;
    }

    private function normalizeDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $value = trim((string) $value);

        foreach (['Y-m-d', 'd/m/Y', 'Y-m-d H:i:s', 'd/m/Y H:i:s', 'Y-m-d H:i', 'd/m/Y H:i'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return Carbon::parse($value)->toDateString();
    }

    private function normalizeTime($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i:s');
        }

        $value = trim((string) $value);

        foreach (['H:i:s', 'H:i'] as $format) {
            $time = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($time !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $time->format($format) === $value) {
                return $time->format('H:i:s');
            }
        }

        return Carbon::parse($value)->format('H:i:s');
    }

    public function aluno()
    {
        return $this->belongsTo(Student::class, "alunoID");
    }

    public function trabalho()
    {
        return $this->hasOne(Thesis::class, "defesaID");
    }

    public function banca()
    {
        return $this->hasOne(Committee::class, "defesaID");
    }

    public function local()
    {
        return $this->belongsTo(Location::class, "localID");
    }
}