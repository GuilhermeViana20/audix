<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualBoasPraticas extends Model
{
    protected $table = 'manuais_boas_praticas';

    protected $fillable = ['supermercado_id', 'codigo', 'revisao', 'conteudo', 'rodape', 'atualizado_em', 'onedrive_em'];

    /** Datas das marcações "atualizado" e "OneDrive" (nulo = não marcado); ver Planilha::MARCACOES. */
    protected $casts = ['rodape' => 'array', 'atualizado_em' => 'datetime', 'onedrive_em' => 'datetime'];

    /** Colunas do rodapé quando o manual ainda não foi salvo. */
    /** altura: altura da assinatura na folha (px); registro: CRMV/CRN (vazio não aparece na folha). */
    public const RODAPE_PADRAO = [
        ['titulo' => 'Elaborado por:', 'nome' => '', 'cargo' => '', 'registro' => '', 'assinatura' => null, 'altura' => 40],
        ['titulo' => 'Verificado por:', 'nome' => '', 'cargo' => '', 'registro' => '', 'assinatura' => null, 'altura' => 40],
        ['titulo' => 'Aprovado por:', 'nome' => '', 'cargo' => '', 'registro' => '', 'assinatura' => null, 'altura' => 40],
    ];

    /** Tags aceitas no texto do manual (sem atributos). */
    private const TAGS_PERMITIDAS = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'b', 'strong', 'i', 'em', 'u', 'br'];

    public function supermercado(): BelongsTo
    {
        return $this->belongsTo(Supermercado::class, 'supermercado_id');
    }

    /** Texto do manual: o salvo ou, se ainda não houver, o texto padrão. */
    public function conteudoOuPadrao(): string
    {
        return filled($this->conteudo) ? $this->conteudo : self::conteudoPadrao();
    }

    public static function conteudoPadrao(): string
    {
        return view('manual.conteudo-padrao')->render();
    }

    /**
     * Mantém só as tags de texto permitidas e remove os atributos (evita scripts e estilos colados).
     * Exceção: class="sem-recuo" em parágrafos e listas (tira o recuo de 2 cm da primeira linha).
     */
    public static function limparHtml(string $html): string
    {
        $permitidas = '<'.implode('><', self::TAGS_PERMITIDAS).'>';
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, $permitidas);

        $html = preg_replace_callback('#<(/?)([a-z0-9]+)\b([^>]*)>#i', function (array $m) {
            $tag = strtolower($m[2]);
            $semRecuo = $m[1] === '' && in_array($tag, ['p', 'ul', 'ol'], true)
                && preg_match('#\bclass\s*=\s*["\'][^"\']*\bsem-recuo\b#i', $m[3]);

            return '<'.$m[1].$tag.($semRecuo ? ' class="sem-recuo"' : '').'>';
        }, $html);

        return trim($html);
    }
}
