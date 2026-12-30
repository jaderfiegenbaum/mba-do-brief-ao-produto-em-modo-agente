<?php

namespace App\Models;

use App\Support\Dinheiro;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['nome', 'inicio', 'local', 'lotacao', 'preco_centavos'])]
class Evento extends Model
{
    /** @use HasFactory<EventoFactory> */
    use HasFactory, HasUniqueStringIds;

    public const RASCUNHO = 'rascunho';

    public const PUBLICADO = 'publicado';

    public const CANCELADO = 'cancelado';

    protected $attributes = ['situacao' => self::RASCUNHO];

    public function organizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizador_id');
    }

    /** Única definição do que está à venda. Vitrine, compra e API partem daqui. */
    public function scopeAVenda(Builder $query): void
    {
        $query->where('situacao', self::PUBLICADO);
    }

    public function cancelado(): bool
    {
        return $this->situacao === self::CANCELADO;
    }

    public function precoFormatado(): string
    {
        return Dinheiro::formatar($this->preco_centavos);
    }

    public function newUniqueId(): string
    {
        return 'evt_'.Str::lower(Str::random(12));
    }

    protected function isValidUniqueId($value): bool
    {
        return is_string($value) && preg_match('/^evt_[a-z0-9]{12}$/D', $value) === 1;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'lotacao' => 'integer',
            'preco_centavos' => 'integer',
        ];
    }
}
