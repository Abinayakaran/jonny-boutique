<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/** php artisan admin:create — the only way to create the first owner (there is no public sign-up). */
class CreateAdminUser extends Command
{
    protected $signature = 'admin:create
        {--name= : Full name}
        {--email= : Sign-in email}
        {--role=owner : owner|manager|editor|analyst}
        {--password= : Password (omit to be prompted securely)}';

    protected $description = 'Create an admin-portal user';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?: text('Full name', required: true),
            'email' => strtolower($this->option('email') ?: text('Email', required: true)),
            'role' => $this->option('role') ?: select('Role', Role::options(), 'owner'),
            'password' => $this->option('password') ?: password('Password (min 12 chars, mixed case + numbers)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'max:100'],
            'email' => ['required', 'email:rfc', 'unique:users,email'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($data + ['is_active' => true]);

        $this->info("Created {$data['role']} account for {$data['email']}. Sign in at ".url('/admin/login'));

        return self::SUCCESS;
    }
}
