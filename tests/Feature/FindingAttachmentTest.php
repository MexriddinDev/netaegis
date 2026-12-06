<?php

use App\Enums\Role;
use App\Models\Attachment;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

function findingForAttachment(User $reporter): Finding
{
    return Finding::create(['code' => 'VULN-2026-6101', 'title' => 'Fayl sinovi', 'description' => 'Dalil', 'recommendation' => 'Dalilni ko‘rib chiqing.', 'severity' => 'medium', 'status' => 'new', 'source' => 'manual', 'reporter_id' => $reporter->id]);
}

it('stores and downloads a supported private finding attachment', function (): void {
    Storage::fake('local');
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $finding = findingForAttachment($auditor);
    $file = UploadedFile::fake()->create('evidence.pdf', 80, 'application/pdf');

    $this->actingAs($auditor)->post("/findings/{$finding->id}/attachments", ['file' => $file])->assertRedirect()->assertSessionHasNoErrors();
    $attachment = Attachment::firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);
    $this->get("/attachments/{$attachment->id}/download")->assertForbidden();
    $signedDownload = URL::temporarySignedRoute('attachments.download', now()->addMinutes(10), ['attachment' => $attachment->id]);
    $this->get($signedDownload)->assertOk()->assertHeader('content-disposition');
    $this->delete("/attachments/{$attachment->id}")->assertRedirect();
    Storage::disk('local')->assertMissing($attachment->path);
});

it('rejects unsupported and oversized finding attachments', function (): void {
    Storage::fake('local');
    $auditor = User::factory()->create(['role' => Role::Auditor]);
    $finding = findingForAttachment($auditor);

    $this->actingAs($auditor)->post("/findings/{$finding->id}/attachments", ['file' => UploadedFile::fake()->create('payload.exe', 20, 'application/x-msdownload')])->assertSessionHasErrors('file');
    $this->post("/findings/{$finding->id}/attachments", ['file' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf')])->assertSessionHasErrors('file');
    expect(Attachment::count())->toBe(0);
});
