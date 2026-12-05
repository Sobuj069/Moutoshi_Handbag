<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $adminEmail = 'johirulsobuj03@gmail.com';
        $passwordHash = '$2y$12$Lo8EGiRSoq2M9LYvfhv8i.DUWM1Cog/1qqjgyG7b4jA0uLvJ1Ue4e';
        $now = now();

        $existing = DB::table('users')->where('email', $adminEmail)->first();

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update([
                'name' => $existing->name ?: 'Moutoshi Admin',
                'password' => $passwordHash,
                'is_admin' => true,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('users')->insert([
                'name' => 'Moutoshi Admin',
                'email' => $adminEmail,
                'password' => $passwordHash,
                'is_admin' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Remove insecure default seeded demo admin accounts
        DB::table('users')
            ->whereIn('email', ['admin@thepatchee.com', 'admin@moutoshihandbag.shop'])
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Do not revert admin credential security updates
    }
};
