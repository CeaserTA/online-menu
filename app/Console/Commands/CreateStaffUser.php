<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateStaffUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'staff:create
                            {--name= : Full name of the staff user}
                            {--email= : Email address of the staff user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an authorised staff account for the admin panel';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Staff name')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Staff email'))));
        $password = (string) $this->secret('Password (minimum 8 characters)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_staff' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Staff account created for {$user->email}.");

        return self::SUCCESS;
    }
}
