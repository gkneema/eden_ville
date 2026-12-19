<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity_type', 64);
            $table->string('entity_id', 64)->nullable();
            $table->text('detail_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('prev_hash', 64)->nullable();
            $table->string('event_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'id'], 'audit_logs_org_id_idx');
            $table->index(['action', 'created_at'], 'audit_logs_action_ts_idx');
        });

        Schema::create('email_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->text('recipient_json');
            $table->string('subject', 250);
            $table->longText('body');
            $table->string('reply_to', 190)->nullable();
            $table->string('status', 24)->default('PENDING');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('locked_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'email_outbox_status_ts_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_outbox');
        Schema::dropIfExists('audit_logs');
    }
};
