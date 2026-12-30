<?php

namespace App\Models;

use App\Enums\StatusIngresso;
use App\Support\Dinheiro;
use Database\Factories\EventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function ingressos(): HasMany
    {
        return $this->hasMany(Ingresso::class);
    }

    /** Única definição do que está à venda. Vitrine, compra e API partem daqui. */
    public function scopeAVenda(Builder $query): void
    {
        $query->where('situacao', self::PUBLICADO);
    }

    /** Traz a contagem de vagas junto com os eventos, para não consultar um por um. */
    public function scopeComVagas(Builder $query): void
    {
        $query->withCount(['ingressos as vagas_ocupadas' => $this->ocupandoVaga(...)]);
    }

    public function vagasOcupadas(): int
    {
        return $this->vagas_ocupadas ?? $this->ingressos()->tap($this->ocupandoVaga(...))->count();
    }

    public function vagasDisponiveis(): int
    {
        return $this->cancelado() ? 0 : $this->lotacao - $this->vagasOcupadas();
    }

    public function esgotado(): bool
    {
        return $this->vagasDisponiveis() < 1;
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

    private function ocupandoVaga(Builder|HasMany $ingressos): void
    {
        $ingressos->whereIn('status', StatusIngresso::OCUPAM_VAGA);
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
