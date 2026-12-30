<?php

namespace App\Models;

use App\Enums\StatusIngresso;
use App\Support\Dinheiro;
use Database\Factories\IngressoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['comprador_id', 'comprador_email', 'preco_centavos'])]
class Ingresso extends Model
{
    /** @use HasFactory<IngressoFactory> */
    use HasFactory, HasUniqueStringIds;

    /** Sem 0, O, 1, I e L, que se confundem na leitura. */
    private const LETRAS_DO_CODIGO = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected $attributes = ['status' => StatusIngresso::Pendente->value];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected static function booted(): void
    {
        static::creating(function (Ingresso $ingresso) {
            $ingresso->codigo ??= self::novoCodigo();
        });
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function comprador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'comprador_id');
    }

    public function precoFormatado(): string
    {
        return Dinheiro::formatar($this->preco_centavos);
    }

    public function newUniqueId(): string
    {
        return 'tkt_'.Str::lower(Str::random(12));
    }

    protected function isValidUniqueId($value): bool
    {
        return is_string($value) && preg_match('/^tkt_[a-z0-9]{12}$/D', $value) === 1;
    }

    private static function novoCodigo(): string
    {
        $codigo = '';

        for ($i = 0; $i < 8; $i++) {
            $codigo .= self::LETRAS_DO_CODIGO[random_int(0, strlen(self::LETRAS_DO_CODIGO) - 1)];
        }

        return $codigo;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusIngresso::class,
            'preco_centavos' => 'integer',
            'utilizado_em' => 'datetime',
        ];
    }
}
