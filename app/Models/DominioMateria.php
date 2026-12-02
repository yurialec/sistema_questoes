<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DominioMateria extends Model
{
    protected $fillable = [
        'user_id',
        'materia_id',
        'qtd_erros',
        'qtd_acertos',
        'total_questoes_materia',
    ];

    protected $casts = [
        'qtd_erros' => 'integer',
        'qtd_acertos' => 'integer',
        'total_questoes_materia' => 'integer',
    ];

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function porcentagemDominio(): int
    {
        if ($this->total_questoes_materia < 1) {
            return 0;
        }

        $saldo = $this->qtd_acertos - $this->qtd_erros;

        return max(0, min(100, (int) round($saldo / $this->total_questoes_materia * 100)));
    }
}
