<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

// There is no public registration, so API users are created here.
Artisan::command('user:create {email} {--name=API user}', function () {
    $data = [
        'name' => $this->option('name'),
        'email' => $this->argument('email'),
        'password' => $this->secret('Password (at least 12 characters)'),
    ];

    $validator = Validator::make($data, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'unique:users'],
        'password' => ['required', 'string', 'min:12'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = User::create($validator->validated());
    $this->info("Created {$user->email}.");

    return 0;
})->purpose('Create a user who can request API tokens');

// BLS publishes at 8:30 or 10:00 Eastern.
Schedule::command('indicators:import')->timezone('America/New_York')->dailyAt('11:00');
