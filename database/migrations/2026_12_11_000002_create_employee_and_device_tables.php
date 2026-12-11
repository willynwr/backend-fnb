<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->string('display_name', 100);
            $table->string('employee_code', 30);
            $table->refId('role_id');
            // PIN di server: hash bcrypt/argon. Verifier offline: PBKDF2 supaya HP bisa
            // memeriksa PIN tanpa internet; dikirim ke perangkat terdaftar saja.
            $table->string('pin_hash', 255)->nullable();
            $table->string('offline_salt', 64)->nullable();
            $table->string('offline_hash', 128)->nullable();
            $table->unsignedInteger('offline_iterations')->nullable();
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until', 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_login_at', 3)->nullable();
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_employee_profiles_tenant');
            $table->unique(['business_id', 'employee_code']);
            $table->foreign('business_id', 'fk_employee_profiles_business')->references('id')->on('businesses');
            $table->foreign(['business_id', 'role_id'], 'fk_employee_profiles_role')
                ->references(['business_id', 'id'])->on('roles');
        });

        Schema::create('settings_credentials', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->string('pin_hash', 255);
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->dateTime('locked_until', 3)->nullable();
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_settings_credentials_tenant');
            $table->unique('business_id');
            $table->foreign('business_id', 'fk_settings_credentials_business')->references('id')->on('businesses');
        });

        Schema::create('authorized_devices', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->string('device_code', 8);
            $table->string('device_name', 100);
            $table->string('device_fingerprint', 190);
            $table->boolean('is_authorized')->default(true);
            $table->dateTime('revoked_at', 3)->nullable();
            $table->dateTime('last_seen_at', 3)->nullable();
            $table->dateTime('last_sync_at', 3)->nullable();
            $table->unsignedInteger('config_version')->default(0);
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_authorized_devices_tenant');
            $table->unique(['business_id', 'device_code']);
            $table->index(['business_id', 'device_fingerprint']);
            $table->foreign('business_id', 'fk_authorized_devices_business')->references('id')->on('businesses');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authorized_devices');
        Schema::dropIfExists('settings_credentials');
        Schema::dropIfExists('employee_profiles');
    }
};
