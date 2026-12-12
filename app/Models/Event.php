<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Model;
use App\Models\Registration;
use App\Models\Attachment;
use App\Models\Modality;
use App\Models\Kind;
use App\Models\Language;
use App\Models\Location;
use Carbon\Carbon;

class Event extends Model
{
    use HasFactory;
    use Sluggable;

    protected $fillable = [
        'titulo',
        'cadastradorID',
        'dataInicial',
        'dataFinal',
        'horarioInicial',
        'horarioFinal',
        'localID',
        'exigeInscricao',
        'gratuito',
        'emiteCertificado',
        'idiomaID',
        'nomeOrganizador',
        'descricao',
        'aprovado',
        'moderadorID',
        'dataAprovacao',
        'modalidadeID',
        'tipoID',
        'inscricaoPeloSistema',
        'dataInicioInscricoes',
        'dataFimInscricoes',
        'slug',
        'linkInscricao',
    ];

    protected $casts = [
        'dataAprovacao' => 'date:d/m/Y',
        'dataInicial' => 'date:d/m/Y',
        'dataFinal' => 'date:d/m/Y',
        'horarioInicial' => 'datetime:H:i',
        'horarioFinal' => 'datetime:H:i',
        'dataInicioInscricoes' => 'datetime:d/m/Y',
        'dataFimInscricoes' => 'datetime:d/m/Y',
    ];

    protected $hidden = [
        "id",
        "cadastradorID",
        "idiomaID",
        "localID",
        "moderadorID",
        "modalidadeID",
        "tipoID",
        "created_at",
        "updated_at",
        "dataAprovacao",
        'aprovado',
        'slug',
        'capacidadeMaxima',
    ];

    /**
     * Normaliza os atributos antes do matching para que datas civis em formato
     * d/m/Y sejam comparadas como valores nativos DATE/DATETIME/TIME.
     */
    public static function firstOrCreate(array $attributes = [], \Closure|array $values = [])
    {
        $model = new static;
        $model->fill($attributes);

        $normalized = array_replace($attributes, $model->getAttributes());

        return static::query()->firstOrCreate($normalized, $values);
    }

    public function setDataFimInscricoesAttribute($value)
    {
        $this->attributes['dataFimInscricoes'] = $this->normalizeDateTime($value, true);
    }

    public function getDataFimInscricoesAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setDataInicioInscricoesAttribute($value)
    {
        $this->attributes['dataInicioInscricoes'] = $this->normalizeDateTime($value);
    }

    public function getDataInicioInscricoesAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setDataAprovacaoAttribute($value)
    {
        $this->attributes['dataAprovacao'] = $this->normalizeDate($value);
    }

    public function getDataAprovacaoAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setDataInicialAttribute($value)
    {
        $this->attributes['dataInicial'] = $this->normalizeDate($value);
    }

    public function getDataInicialAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setDataFinalAttribute($value)
    {
        $this->attributes['dataFinal'] = $this->normalizeDate($value);
    }

    public function getDataFinalAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    }

    public function setHorarioInicialAttribute($value)
    {
        $this->attributes['horarioInicial'] = $this->normalizeTime($value);
    }

    public function getHorarioInicialAttribute($value)
    {
        return $value ? Carbon::parse($value)->format('H:i') : null;
    }

    public function setHorarioFinalAttribute($value)
    {
        $this->attributes['horarioFinal'] = $this->normalizeTime($value);
    }

    public function getHorarioFinalAttribute($value)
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

    private function normalizeDateTime($value, bool $endOfDay = false): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        $value = trim((string) $value);

        foreach (['Y-m-d H:i:s', 'd/m/Y H:i:s', 'Y-m-d H:i', 'd/m/Y H:i'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        $date = Carbon::parse($this->normalizeDate($value));

        return ($endOfDay ? $date->endOfDay() : $date->startOfDay())->format('Y-m-d H:i:s');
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

    public function anexos()
    {
        return $this->hasMany(Attachment::class, "eventoID");
    }

    public function modalidade()
    {
        return $this->belongsTo(Modality::class, "modalidadeID");
    }

    public function tipo()
    {
        return $this->belongsTo(Kind::class, "tipoID");
    }

    public function idioma()
    {
        return $this->belongsTo(Language::class, "idiomaID");
    }

    public function local()
    {
        return $this->belongsTo(Location::class, "localID");
    }

    public function criador()
    {
        return $this->belongsTo(User::class, "cadastradorID");
    }

    public function moderador()
    {
        return $this->belongsTo(User::class, "moderadorID");
    }

    public function inscritos()
    {
        return $this->hasMany(Registration::class, "eventoID");
    }

    public function moderationLogs()
    {
        return $this->hasMany(EventModerationLog::class, "eventoID");
    }

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'titulo'
            ]
        ];
    }
}
