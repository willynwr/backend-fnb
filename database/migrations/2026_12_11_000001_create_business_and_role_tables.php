<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->string('name', 150);
            $table->string('business_timezone', 64);
            $table->string('currency_code', 3)->default('IDR');
            $table->string('owner_google_sub', 64)->unique();
            $table->unsignedInteger('config_version')->default(1);
            $table->stamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->string('permission_key', 80)->unique();
            $table->string('description', 190)->nullable();
            $table->stamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->string('name', 60);
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_roles_tenant');
            $table->unique(['business_id', 'name']);
            $table->foreign('business_id', 'fk_roles_business')->references('id')->on('businesses');
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->refId('business_id');
            $table->refId('role_id');
            $table->refId('permission_id');
            $table->stamps();

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('business_id', 'fk_role_permissions_business')->references('id')->on('businesses');
            $table->foreign(['business_id', 'role_id'], 'fk_role_permissions_role')
                ->references(['business_id', 'id'])->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id', 'fk_role_permissions_perm')->references('id')->on('permissions');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('businesses');
    }
};
