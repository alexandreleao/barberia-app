<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'app:make-super-admin {email : E-mail do usuário que será promovido}';

    protected $description = 'Promove um usuário existente a superadministrador da plataforma';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error('Nenhum usuário encontrado com esse e-mail.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Usuário localizado:');
        $this->table(
            ['ID', 'Nome', 'E-mail', 'Função operacional', 'Função na plataforma'],
            [[
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $user->platform_role,
            ]]
        );

        if ($user->platform_role === 'super_admin') {
            $this->info('Este usuário já é superadministrador.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Confirma a promoção deste usuário a superadministrador?')) {
            $this->warn('Operação cancelada. Nenhuma alteração foi realizada.');

            return self::SUCCESS;
        }

        $user->forceFill([
            'platform_role' => 'super_admin',
        ])->save();

        $this->newLine();
        $this->info('Usuário promovido a superadministrador com sucesso!');
        $this->line('Função operacional preservada: ' . $user->role);
        $this->line('Função na plataforma: ' . $user->platform_role);

        return self::SUCCESS;
    }
}
