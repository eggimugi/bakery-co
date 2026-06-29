<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        User::query()->each(function (User $user) {
            if ($user->role) {
                $user->assignRole($user->role);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        User::query()->each(function (User $user) {
            $user->syncRoles([]);
        });
    }
};
