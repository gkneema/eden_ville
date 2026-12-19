<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('ref', 32)->unique();
            $table->string('source', 32)->default('website');
            $table->string('category', 80);
            $table->string('name', 120);
            $table->string('company', 160)->nullable();
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('location', 160)->nullable();
            $table->string('project_type', 60)->nullable();
            $table->string('stage', 60)->nullable();
            $table->string('budget', 80)->nullable();
            $table->text('services_json')->nullable();
            $table->text('items_json')->nullable();
            $table->text('description');
            $table->string('status', 32)->default('NEW');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamp('consent_at');
            $table->string('consent_version', 64)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('referrer', 300)->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'created_at'], 'leads_org_status_ts_idx');
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('ref', 32)->unique();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('area', 80);
            $table->text('cover_note')->nullable();
            $table->string('status', 32)->default('NEW');
            $table->text('notes')->nullable();
            $table->timestamp('consent_at');
            $table->string('consent_version', 64)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status'], 'apps_org_status_idx');
        });

        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('url', 500)->unique();
            $table->string('default_region', 32)->default('global');
            $table->boolean('enabled')->default(false);
            $table->boolean('auto_approve')->default(false);
            $table->boolean('relevance_filter')->default(true);
            $table->timestamp('last_fetched_at')->nullable();
            $table->string('last_status', 450)->nullable();
            $table->timestamps();
        });

        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->nullable()->constrained('news_sources')->nullOnDelete();
            $table->string('source_name', 120);
            $table->string('source_url', 500)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('url_hash', 64)->unique();
            $table->string('title_hash', 64);
            $table->string('title', 300);
            $table->text('excerpt')->nullable();
            $table->text('summary')->nullable();
            $table->string('region', 32)->default('global');
            $table->string('topics', 250)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('date_label', 40)->nullable();
            $table->timestamp('fetched_at');
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('origin', 20)->default('feed');
            $table->timestamps();

            $table->index(['status', 'published_at'], 'news_items_status_pub_idx');
            $table->index(['title_hash'], 'news_items_title_hash_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_items');
        Schema::dropIfExists('news_sources');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('leads');
    }
};
