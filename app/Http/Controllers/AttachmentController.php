<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\AuditControl;
use App\Models\Finding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttachmentController extends Controller
{
    public function store(Request $request, Finding $finding): RedirectResponse
    {
        $this->authorize('comment', $finding);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,txt,csv,docx,xlsx,log']]);
        $file = $data['file'];
        $path = $file->store('findings/'.$finding->id, 'local');
        $finding->attachments()->create(['disk' => 'local', 'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize(), 'uploaded_by' => $request->user()->id]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Fayl biriktirildi.']);
    }

    public function storeEvidence(Request $request, AuditControl $auditControl): RedirectResponse
    {
        $this->authorize('update', $auditControl->audit);
        $data = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,txt,csv,docx,xlsx,log']]);
        $file = $data['file'];
        $path = $file->store('audits/'.$auditControl->audit_id.'/controls/'.$auditControl->id, 'local');
        $auditControl->attachments()->create(['disk' => 'local', 'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => $file->getMimeType() ?: 'application/octet-stream', 'size' => $file->getSize(), 'uploaded_by' => $request->user()->id]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Dalil fayli biriktirildi.']);
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        abort_unless(in_array($attachment->attachable_type, [Finding::class, AuditControl::class], true), 404);
        $attachable = $attachment->attachable;
        abort_unless($attachable instanceof Finding || $attachable instanceof AuditControl, 404);
        $this->authorize($attachable instanceof Finding ? 'view' : 'view', $attachable instanceof Finding ? $attachable : $attachable->audit);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse
    {
        abort_unless(in_array($attachment->attachable_type, [Finding::class, AuditControl::class], true), 404);
        $attachable = $attachment->attachable;
        abort_unless($attachable instanceof Finding || $attachable instanceof AuditControl, 404);
        $this->authorize($attachable instanceof Finding ? 'comment' : 'update', $attachable instanceof Finding ? $attachable : $attachable->audit);
        abort_unless($attachment->uploaded_by === $request->user()->id || $request->user()->role->value === 'admin', 403);
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Fayl olib tashlandi.']);
    }
}
