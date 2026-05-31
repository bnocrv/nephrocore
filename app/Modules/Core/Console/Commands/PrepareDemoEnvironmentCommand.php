<?php

namespace App\Modules\Core\Console\Commands;

use Database\Seeders\PresentationDemoSeeder;
use Illuminate\Console\Command;

class PrepareDemoEnvironmentCommand extends Command
{
    protected $signature = 'nephrocore:demo-prepare';

    protected $description = 'Prepara um cenário institucional coerente para apresentação comercial';

    public function handle(): int
    {
        $this->components->info('Preparando o cenário de demonstração NephroCore...');
        $this->call('db:seed', ['--class' => PresentationDemoSeeder::class, '--force' => true]);
        $this->call('cache:clear');
        $this->call('view:clear');

        $this->newLine();
        $this->components->info('Demonstração preparada. Use a senha DemoNephroCore123! nos perfis abaixo.');
        $this->table(['Perfil', 'Usuário'], [
            ['Administrador', 'admin.demo@nephrocore.local'],
            ['Médico', 'medico.demo@nephrocore.local'],
            ['Enfermagem', 'enfermagem.demo@nephrocore.local'],
            ['Faturamento', 'faturamento.demo@nephrocore.local'],
            ['Auditoria', 'auditoria.demo@nephrocore.local'],
        ]);
        $this->components->warn('Ative NEPHROCORE_DEMO_MODE=true no ambiente usado para a reunião.');

        return self::SUCCESS;
    }
}
