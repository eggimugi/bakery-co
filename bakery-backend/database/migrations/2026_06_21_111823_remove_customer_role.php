<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Role::where('name', 'customer')->delete();
    }

    public function down(): void
    {
        Role::create(['name' => 'customer', 'guard_name' => 'web']);
    }
};
