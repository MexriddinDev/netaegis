<?php

use App\Enums\Role;
use App\Models\Finding;
use App\Models\User;

it('defaults engineers to findings assigned to them and lets them view all findings', function (): void {
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $other = User::factory()->create(['role' => Role::Engineer]);
    Finding::create(['code' => 'VULN-2026-8101', 'title' => 'Mening zaifligim', 'description' => 'Tavsif', 'recommendation' => 'Tuzatish', 'severity' => 'high', 'source' => 'manual', 'reporter_id' => $other->id, 'assignee_id' => $engineer->id]);
    Finding::create(['code' => 'VULN-2026-8102', 'title' => 'Boshqa zaiflik', 'description' => 'Tavsif', 'recommendation' => 'Tuzatish', 'severity' => 'medium', 'source' => 'manual', 'reporter_id' => $other->id, 'assignee_id' => $other->id]);

    $this->actingAs($engineer)->get('/findings')->assertOk()->assertInertia(fn ($page) => $page->where('filters.mine', true)->has('findings.data', 1)->where('findings.data.0.title', 'Mening zaifligim'));
    $this->actingAs($engineer)->get('/findings?mine=0')->assertOk()->assertInertia(fn ($page) => $page->where('filters.mine', false)->has('findings.data', 2));
});
