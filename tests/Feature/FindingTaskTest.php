<?php

use App\Enums\Role;
use App\Models\Finding;
use App\Models\FindingTask;
use App\Models\User;

it('lets only the assigned engineer or assessment managers update remediation tasks', function (): void {
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $engineer = User::factory()->create(['role' => Role::Engineer]);
    $otherEngineer = User::factory()->create(['role' => Role::Engineer]);
    $finding = Finding::create(['code' => 'VULN-2026-6102', 'title' => 'Vazifa sinovi', 'description' => 'Tavsif', 'recommendation' => 'Tuzatish', 'severity' => 'high', 'status' => 'in_progress', 'source' => 'manual', 'reporter_id' => $auditor->id, 'assignee_id' => $engineer->id]);

    $this->actingAs($engineer)->post("/findings/{$finding->id}/tasks", ['title' => 'Firewall qoidasini qayta ko‘rib chiqish'])->assertRedirect()->assertSessionHasNoErrors();
    $task = FindingTask::firstOrFail();
    $this->actingAs($otherEngineer)->patch("/finding-tasks/{$task->id}")->assertForbidden();
    $this->actingAs($engineer)->patch("/finding-tasks/{$task->id}")->assertRedirect();
    expect($task->fresh()->is_done)->toBeTrue();
});
