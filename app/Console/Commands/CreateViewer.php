<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateViewer extends Command
{
    protected $signature = 'viewer:create {name} {email}';

    protected $description = 'Create a read-only viewer account (the password is prompted, hidden)';

    /**
     * Validates the input, then creates the viewer. The email is stored lowercased so the
     * case-sensitive unique index cannot hold two spellings of one address.
     */
    public function handle(): int
    {
        $input = [
            'name' => $this->argument('name'),
            'email' => mb_strtolower($this->argument('email')),
            'password' => (string) $this->secret('Password'),
        ];

        $validator = Validator::make($input, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:12|max:255',
        ]);
        $validator->after(function ($validator) use ($input) {
            if (User::whereRaw('lower(email) = ?', [$input['email']])->exists()) {
                $validator->errors()->add('email', 'This email is already used.');
            }
        });

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        (new User($input))->forceFill(['role' => 'viewer'])->save();
        $this->info("Viewer {$input['email']} created.");

        return self::SUCCESS;
    }
}
