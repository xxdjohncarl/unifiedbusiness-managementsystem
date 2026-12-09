<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ubms:make-admin {name} {email}', function (): int {
    $name = trim((string) $this->argument('name'));
    $email = Str::lower(trim((string) $this->argument('email')));

    $validator = Validator::make(
        ['name' => $name, 'email' => $email],
        ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:254', 'unique:users,email']],
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return Command::FAILURE;
    }

    if ($this->call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]) !== Command::SUCCESS) {
        return Command::FAILURE;
    }

    $password = $this->secret('Password (at least 12 characters)');

    if (! is_string($password) || strlen($password) < 12) {
        $this->error('The password must contain at least 12 characters.');

        return Command::FAILURE;
    }

    if (! hash_equals($password, (string) $this->secret('Confirm password'))) {
        $this->error('The password confirmation does not match.');

        return Command::FAILURE;
    }

    $user = User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'is_active' => true,
    ]);

    $role = Role::query()->where('name', 'administrator')->firstOrFail();
    $user->roles()->sync([$role->id]);

    $this->info("Administrator account created for {$email}.");

    return Command::SUCCESS;
})->purpose('Create an administrator account without a hard-coded password');
