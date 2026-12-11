<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->string('actor_type', 20);
            $table->refId('actor_id')->nullable();
            $table->string('action', 80);
            $table->string('entity_type', 60);
            $table->refId('entity_id')->nullable();
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->string('reason', 255)->nullable();
            $table->refId('device_id')->nullable();
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_audit_logs_tenant');
            $table->index(['business_id', 'created_at']);
            $table->index(['business_id', 'entity_type', 'entity_id']);
            $table->foreign('business_id', 'fk_audit_logs_business')->references('id')->on('businesses');
            $table->foreign(['business_id', 'device_id'], 'fk_audit_logs_device')
                ->references(['business_id', 'id'])->on('authorized_devices');
        });

        Schema::create('config_versions', function (Blueprint $table) {
            $table->refId('id')->primary();
            $table->refId('business_id');
            $table->unsignedInteger('version');
            $table->dateTime('effective_at', 3);
            $table->refId('changed_by');
            $table->string('summary', 255);
            $table->stamps();

            $table->unique(['business_id', 'id'], 'uq_config_versions_tenant');
            $table->unique(['business_id', 'version']);
            $table->foreign('business_id', 'fk_config_versions_business')->references('id')->on('businesses');
            $table->foreign(['business_id', 'changed_by'], 'fk_config_versions_changed_by')
                ->references(['business_id', 'id'])->on('employee_profiles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_versions');
        Schema::dropIfExists('audit_logs');
    }
};
