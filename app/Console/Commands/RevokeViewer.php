<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class RevokeViewer extends Command
{
    protected $signature = 'viewer:revoke {email}';

    protected $description = 'Delete a viewer account, its API tokens and its shares';

    /**
     * Deletes the viewer matching the email (case-insensitive). Owners are refused: deleting one
     * would cascade to all their activities.
     */
    public function handle(): int
    {
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower($this->argument('email'))])->first();

        if ($user === null || $user->isOwner()) {
            $this->error('No viewer account with this email.');

            return self::FAILURE;
        }

        $user->tokens()->delete();
        $user->delete();
        $this->info("Viewer {$user->email} revoked.");

        return self::SUCCESS;
    }
}
