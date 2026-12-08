<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('staff:create')]
#[Description('Create a staff account for the voucher dashboard')]
class CreateStaffUser extends Command
{
    public function handle(): int
    {
        $name = $this->ask('Nombre');
        $email = $this->ask('Correo electrónico');
        $password = $this->secret('Contraseña (mínimo 12 caracteres)');
        $passwordConfirmation = $this->secret('Confirma la contraseña');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (! is_string($passwordConfirmation) || ! hash_equals((string) $password, $passwordConfirmation)) {
            $this->components->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $this->components->info('Cuenta creada. Ya puedes iniciar sesión.');

        return self::SUCCESS;
    }
}
