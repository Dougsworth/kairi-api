<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class ManageApiTokens extends Command
{
    protected $signature = 'kairi:token
        {name? : The client this token is for, e.g. "mobile app"}
        {--list : Show every issued token}
        {--revoke= : Revoke a token by its id}';

    protected $description = 'Issue, list, and revoke the API tokens the clients authenticate with';

    public function handle(): int
    {
        if ($this->option('list')) {
            return $this->list();
        }

        if ($id = $this->option('revoke')) {
            return $this->revoke($id);
        }

        return $this->issue();
    }

    private function issue(): int
    {
        $name = $this->argument('name') ?: $this->ask('Which client is this token for?');

        if (! $name) {
            $this->error('A client name is required.');

            return self::FAILURE;
        }

        $client = User::firstOrCreate(
            ['email' => Str::slug($name).'@clients.kairi.app'],
            ['name' => $name, 'password' => Str::random(40)]
        );

        $token = $client->createToken($name);

        $this->newLine();
        $this->info("Token issued for {$name}.");
        $this->newLine();
        $this->line('  '.$token->plainTextToken);
        $this->newLine();
        $this->comment('This is the only time it is shown. Store it now.');
        $this->comment('Clients send it as:  Authorization: Bearer <token>');
        $this->newLine();

        return self::SUCCESS;
    }

    private function list(): int
    {
        $tokens = PersonalAccessToken::query()->with('tokenable')->get();

        if ($tokens->isEmpty()) {
            $this->warn('No tokens issued yet. Run: php artisan kairi:token "mobile app"');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Client', 'Issued', 'Last used'],
            $tokens->map(fn (PersonalAccessToken $t) => [
                $t->id,
                $t->name,
                $t->created_at->diffForHumans(),
                $t->last_used_at?->diffForHumans() ?? 'never',
            ])
        );

        return self::SUCCESS;
    }

    private function revoke(string $id): int
    {
        $token = PersonalAccessToken::find($id);

        if (! $token) {
            $this->error("No token with id {$id}. Run --list to see them.");

            return self::FAILURE;
        }

        $name = $token->name;
        $token->delete();

        $this->info("Revoked the token for {$name}. It stops working immediately.");

        return self::SUCCESS;
    }
}
