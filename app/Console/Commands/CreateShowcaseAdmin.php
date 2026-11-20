<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateShowcaseAdmin extends Command
{
    protected $signature = 'showcase:create-admin';

    protected $description = 'Create a local showcase administrator.';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error(
                'This command is only available in the local environment.'
            );

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = strtolower(trim(
            (string) $this->ask('Administrator email')
        ));

        $password = (string) $this->secret(
            'Administrator password (minimum 12 characters)'
        );

        $confirmation = (string) $this->secret(
            'Confirm administrator password'
        );

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email'),
                ],
                'password' => [
                    'required',
                    'string',
                    'min:12',
                ],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $user = new User();

        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);

        $user->role = User::ROLE_SUPER_ADMIN;
        $user->is_active = true;
        $user->email_verified_at = now();

        $user->save();

        $this->info(
            'Local showcase administrator created successfully.'
        );

        return self::SUCCESS;
    }
}