<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PARTICIPANTE = 'participante';

    public const ORGANIZADOR = 'organizador';

    protected $attributes = ['perfil' => self::PARTICIPANTE];

    public function ehOrganizador(): bool
    {
        return $this->perfil === self::ORGANIZADOR;
    }

    /** Eventos que a pessoa organiza. */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'organizador_id');
    }

    /** Ingressos que a pessoa comprou. */
    public function ingressos(): HasMany
    {
        return $this->hasMany(Ingresso::class, 'comprador_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
