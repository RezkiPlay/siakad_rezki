<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: create_users_table
 *
 * Tabel users adalah titik pusat autentikasi.
 * Kolom kunci: `username` (NIM/NIDN/admin-username) sebagai login identifier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();

            $table->string('name', 150);

            // ── Login identifier (NIM / NIDN / username) ─────────────────
            $table->string('username', 50)->unique()
                ->comment('NIM untuk mahasiswa, NIDN untuk dosen, bebas untuk admin');

            $table->string('email', 255)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            $table->enum('role', ['superadmin', 'admin', 'dosen', 'mahasiswa'])
                ->default('mahasiswa');

            $table->string('avatar', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();                           // untuk "remember me"

            // ── Login tracking ───────────────────────────────────────────
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();   // supports IPv6

            $table->timestamps();
            $table->softDeletes();

            // ── Indexes ──────────────────────────────────────────────────
            $table->index('role');
            $table->index('is_active');
        });

        // Tabel bawaan Laravel untuk password reset
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Tabel bawaan Laravel untuk remember-me tokens
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
