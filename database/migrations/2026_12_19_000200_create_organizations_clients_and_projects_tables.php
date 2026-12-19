<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 120)->unique();
            $table->foreignId('parent_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('status', 24)->default('ACTIVE');
            $table->boolean('is_public_default')->default(false);
            $table->timestamps();

            $table->index(['status', 'slug'], 'orgs_status_slug_idx');
        });

        Schema::create('organization_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('organization_role', 32);
            $table->boolean('is_active')->default(true);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id'], 'org_memberships_org_user_unique');
            $table->index(['user_id', 'is_active'], 'org_memberships_user_active_idx');
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('slug', 160);
            $table->string('contact_email', 190)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('country_code', 2)->default('KE');
            $table->string('status', 24)->default('ACTIVE');
            $table->timestamps();

            $table->unique(['organization_id', 'slug'], 'clients_org_slug_unique');
            $table->index(['organization_id', 'status'], 'clients_org_status_idx');
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('code', 64);
            $table->string('name', 180);
            $table->string('status', 32)->default('ACTIVE');
            $table->string('country_code', 2)->default('KE');
            $table->string('location', 160)->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'code'], 'projects_org_code_unique');
            $table->index(['organization_id', 'status'], 'projects_org_status_idx');
        });

        Schema::create('project_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('project_role', 32);
            $table->boolean('is_active')->default(true);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'user_id'], 'project_memberships_proj_user_unique');
            $table->index(['user_id', 'is_active'], 'project_memberships_user_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_memberships');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('organization_memberships');
        Schema::dropIfExists('organizations');
    }
};
