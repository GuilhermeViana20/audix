<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Supermercado extends Model
{
    protected $table = 'supermercados';

    protected $fillable = ['nome', 'nome_social', 'cnpj', 'slug', 'logo_caminho'];

    protected static function booted(): void
    {
        static::saving(function (Supermercado $supermercado) {
            if (blank($supermercado->slug)) {
                $supermercado->slug = Str::slug($supermercado->nome);
            }
        });
    }

    public function planilhas(): HasMany
    {
        return $this->hasMany(Planilha::class, 'supermercado_id')->orderBy('tipo');
    }

    public function endereco(): HasOne
    {
        return $this->hasOne(Endereco::class, 'supermercado_id');
    }

    public function manualBoasPraticas(): HasOne
    {
        return $this->hasOne(ManualBoasPraticas::class, 'supermercado_id');
    }

    /** Planilha do tipo informado; cria a planilha vazia se ainda não existir. */
    public function planilha(string $tipo): Planilha
    {
        abort_unless(array_key_exists($tipo, Planilha::TIPOS), 404);

        $planilha = $this->planilhas()->firstOrCreate(
            ['tipo' => $tipo],
            ['nome' => Planilha::TIPOS[$tipo]],
        );

        // Mantém o nome padronizado mesmo em planilhas criadas antes da mudança.
        if ($planilha->nome !== Planilha::TIPOS[$tipo]) {
            $planilha->update(['nome' => Planilha::TIPOS[$tipo]]);
        }

        return $planilha;
    }

    /** Logo: o link da imagem informado no cadastro. */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_caminho ?: null;
    }
}
