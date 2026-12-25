<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('studio:staff {email}', function () {
    $email = strtolower(trim($this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereRaw('lower(email) = ?', [$email])->exists()) {
        $this->error('Enter an unused valid email.');

        return 1;
    }
    $password = $this->secret('Choose a password (at least 12 characters)');
    if (strlen($password ?? '') < 12) {
        $this->error('Password too short.');

        return 1;
    }
    $user = new User(['name' => 'Dataphyte editor', 'email' => $email, 'password' => $password]);
    $user->is_staff = true;
    $user->save();
    $this->info('Staff account created.');
})->purpose('Create a Dataphyte Studio staff account');
