<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Crea (o promuove) un account amministratore di piattaforma.
 *
 * Il primo admin si crea SOLO da riga di comando: non esiste alcuna interfaccia
 * pubblica per registrare un admin.
 *
 *   php artisan agenda:make-admin admin@dominio.it "Nome Cognome"
 *   php artisan agenda:make-admin admin@dominio.it "Nome Cognome" --password=...
 */
class MakeAdmin extends Command
{
    protected $signature = 'agenda:make-admin
                            {email : Email dell\'amministratore}
                            {name : Nome e cognome}
                            {--password= : Password (se omessa viene chiesta in modo sicuro)}';

    protected $description = 'Crea o promuove un account amministratore di piattaforma';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $name = trim($this->argument('name'));
        $password = $this->option('password') ?: $this->secret('Password (min 8 caratteri)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            [
                'email' => ['required', 'email'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        );

        $this->info(sprintf(
            'Admin %s: %s <%s> (id %d).',
            $user->wasRecentlyCreated ? 'creato' : 'aggiornato',
            $user->name,
            $user->email,
            $user->id,
        ));

        return self::SUCCESS;
    }
}
