<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->conta('Organizador A', 'organizador.a@catraca.test', User::ORGANIZADOR);
        $this->conta('Organizador B', 'organizador.b@catraca.test', User::ORGANIZADOR);
        $this->conta('Participante', 'participante@catraca.test', User::PARTICIPANTE);
    }

    private function conta(string $nome, string $email, string $perfil): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $nome;
        $user->password = 'catraca123';
        $user->perfil = $perfil;
        $user->save();
    }
}
