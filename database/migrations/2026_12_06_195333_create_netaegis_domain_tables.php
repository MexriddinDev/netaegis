<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segments', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('zone')->index();
            $table->string('cidr')->nullable();
            $table->unsignedInteger('vlan_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type')->index();
            $table->string('ip_address', 45)->nullable()->unique();
            $table->string('mac_address')->nullable();
            $table->string('hostname')->nullable();
            $table->string('os')->nullable();
            $table->string('vendor')->nullable();
            $table->string('model')->nullable();
            $table->string('firmware_version')->nullable();
            $table->foreignId('segment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('criticality')->default(3)->index();
            $table->string('environment')->default('production');
            $table->string('status')->default('active')->index();
            $table->json('tags')->nullable();
            $table->boolean('scan_authorized')->default(false);
            $table->text('authorization_note')->nullable();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('last_scanned_at')->nullable();
            $table->float('map_x')->nullable();
            $table->float('map_y')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('audits', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('scope_description')->nullable();
            $table->string('standard')->default('custom');
            $table->string('status')->default('planned')->index();
            $table->foreignId('lead_id')->constrained('users');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('final_score')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('audit_asset', function (Blueprint $table): void {
            $table->foreignId('audit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->primary(['audit_id', 'asset_id']);
        });
        Schema::create('audit_user', function (Blueprint $table): void {
            $table->foreignId('audit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['audit_id', 'user_id']);
        });
        Schema::create('controls', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('category')->index();
            $table->string('title');
            $table->text('description');
            $table->text('guidance');
            $table->string('severity_if_failed');
            $table->json('standards')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('audit_controls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('control_id')->constrained();
            $table->string('status')->default('not_checked')->index();
            $table->text('note')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->unsignedBigInteger('finding_id')->nullable();
            $table->timestamps();
            $table->unique(['audit_id', 'control_id']);
        });
        Schema::create('scans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('driver')->default('simulated');
            $table->string('status')->default('queued')->index();
            $table->json('options')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('total_targets')->default(0);
            $table->unsignedInteger('done_targets')->default(0);
            $table->foreignId('started_by')->constrained('users');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('summary')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
        Schema::create('scan_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending')->index();
            $table->string('skip_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('result')->nullable();
            $table->timestamps();
            $table->unique(['scan_id', 'asset_id']);
        });
        Schema::create('scan_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scan_id')->constrained()->cascadeOnDelete();
            $table->string('level');
            $table->text('message');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['scan_id', 'id']);
        });
        Schema::create('findings', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('description');
            $table->text('impact')->nullable();
            $table->text('recommendation');
            $table->text('remediation_plan')->nullable();
            $table->string('severity')->index();
            $table->string('cvss_vector')->nullable();
            $table->decimal('cvss_score', 3, 1)->nullable();
            $table->json('cve_ids')->nullable();
            $table->string('cwe')->nullable();
            $table->string('status')->default('new')->index();
            $table->string('source');
            $table->string('rule_id')->nullable();
            $table->string('fingerprint', 64)->nullable()->index();
            $table->foreignId('audit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('audit_control_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('scan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reporter_id')->constrained('users');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('finding_asset', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('port')->nullable();
            $table->text('evidence')->nullable();
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unique(['finding_id', 'asset_id', 'port']);
        });
        Schema::create('finding_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('comment');
            $table->text('body');
            $table->json('meta')->nullable();
            $table->timestamps();
        });
        Schema::create('finding_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->morphs('attachable');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });
        Schema::create('risk_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $table->text('justification');
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending')->index();
            $table->date('expires_at');
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('format');
            $table->string('title');
            $table->json('options')->nullable();
            $table->string('path')->nullable();
            $table->string('status')->default('queued');
            $table->foreignId('generated_by')->constrained('users');
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'activity_logs', 'reports', 'risk_acceptances', 'attachments', 'finding_tasks', 'finding_comments', 'finding_asset', 'findings', 'scan_logs', 'scan_targets', 'scans', 'audit_controls', 'controls', 'audit_user', 'audit_asset', 'audits', 'assets', 'segments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
