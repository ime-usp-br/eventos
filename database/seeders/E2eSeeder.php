<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Kind;
use App\Models\Language;
use App\Models\Location;
use App\Models\Modality;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Dados determinísticos para os testes E2E de navegador.
 *
 * Não use em produção: é aplicado apenas pela stack docker-compose.e2e.yml
 * (via `php artisan db:seed --class=Database\Seeders\E2eSeeder`).
 *
 * Usuários criados (senha "e2e-secret-123"):
 *   - e2e.admin@example.test      -> Administrador (permissão "admin")
 *   - e2e.moderador@example.test  -> Moderador
 *   - e2e.operador@example.test   -> Operador
 */
class E2eSeeder extends Seeder
{
    private const PASSWORD = 'e2e-secret-123';

    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $adminPermission = Permission::firstOrCreate(['name' => 'admin']);
        Role::findOrCreate('Administrador', 'web')->givePermissionTo($adminPermission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = $this->user('Admin E2E', 'e2e.admin@example.test', 100001);
        $admin->assignRole('Administrador');

        $moderator = $this->user('Moderador E2E', 'e2e.moderador@example.test', 100002);
        $moderator->assignRole('Moderador');

        $operator = $this->user('Operador E2E', 'e2e.operador@example.test', 100003);
        $operator->assignRole('Operador');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $language = Language::firstOrCreate(['nome' => 'Português']);
        $modality = Modality::firstOrCreate(['nome' => 'Presencial']);
        $location = Location::firstOrCreate(['nome' => 'Auditório Antonio Gilioli']);
        $kind = Kind::firstOrCreate(['nome' => 'Colóquio']);

        Event::firstOrCreate(
            ['slug' => 'evento-e2e-publico'],
            [
                'titulo' => 'Evento E2E Público',
                'cadastradorID' => $admin->id,
                'dataInicial' => now()->addDays(10)->format('d/m/Y'),
                'dataFinal' => null,
                'horarioInicial' => '10:00',
                'horarioFinal' => null,
                'localID' => $location->id,
                'exigeInscricao' => true,
                'gratuito' => true,
                'emiteCertificado' => true,
                'idiomaID' => $language->id,
                'nomeOrganizador' => 'Organizador E2E',
                'descricao' => 'Evento criado pelo seeder de testes E2E.',
                'aprovado' => true,
                'moderadorID' => $moderator->id,
                'dataAprovacao' => now()->format('d/m/Y'),
                'modalidadeID' => $modality->id,
                'tipoID' => $kind->id,
                'inscricaoPeloSistema' => true,
                'dataInicioInscricoes' => now()->subDay()->format('d/m/Y'),
                'dataFimInscricoes' => now()->addDays(5)->format('d/m/Y'),
            ]
        );
    }

    /**
     * Cria o usuário sem disparar o evento `created` (que consultaria o
     * Replicado) e sem depender de factories/dev-dependencies.
     */
    private function user(string $name, string $email, int $codpes): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user) {
            return $user;
        }

        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'codpes' => $codpes,
        ])->saveQuietly();

        return $user;
    }
}
