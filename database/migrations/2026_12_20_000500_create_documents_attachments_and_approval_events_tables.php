<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('title', 200);
            $table->string('doc_number', 60);
            $table->string('revision', 20);
            $table->string('document_type', 40)->default('GENERAL');
            $table->string('status', 32)->default('DRAFT');
            $table->string('approval_state', 32)->default('DRAFT');
            $table->string('access_level', 32)->default('internal');
            $table->string('classification', 32)->default('INTERNAL');
            $table->string('prepared_by', 120)->nullable();
            $table->string('reviewed_by', 120)->nullable();
            $table->string('approved_by', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('review_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('released_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('superseded_by')->nullable()->constrained('documents')->nullOnDelete();
            $table->date('issue_date')->nullable();
            $table->text('description')->nullable();
            $table->string('original_name', 160);
            $table->string('stored_name', 180)->unique();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->string('scan_status', 24)->default('PENDING');
            $table->timestamp('scan_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'doc_number', 'revision'], 'docs_org_num_rev_unique');
            $table->index(['organization_id', 'status', 'approval_state'], 'docs_org_status_state_idx');
            $table->index(['project_id', 'access_level'], 'docs_proj_access_idx');
        });

        Schema::create('document_approval_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 32);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('comments')->nullable();
            $table->string('previous_hash', 64);
            $table->string('event_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_id', 'id'], 'doc_approval_events_doc_id_idx');
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('owner_type', 24);
            $table->unsignedBigInteger('owner_id');
            $table->string('original_name', 160);
            $table->string('stored_name', 180)->unique();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->string('scan_status', 24)->default('PENDING');
            $table->timestamp('scan_checked_at')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id'], 'attachments_owner_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('document_approval_events');
        Schema::dropIfExists('documents');
    }
};
