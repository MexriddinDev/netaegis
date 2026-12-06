<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Segment;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SegmentController extends Controller
{
    public function store(Request $request, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canManageAssessments(), 403);
        $data = $request->validate($this->rules());
        $segment = Segment::create($data);
        $activity->record($request, $request->user(), 'segment.created', $segment);

        return back()->with('createdSegment', ['id' => $segment->id, 'name' => $segment->name]);
    }

    public function update(Request $request, Segment $segment, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canManageAssessments(), 403);
        $segment->update($request->validate($this->rules($segment)));
        $activity->record($request, $request->user(), 'segment.updated', $segment);

        return back()->with('toast', ['type' => 'success', 'message' => 'Segment yangilandi.']);
    }

    public function destroy(Request $request, Segment $segment, ActivityLogger $activity): RedirectResponse
    {
        abort_unless($request->user()->role->canManageAssessments(), 403);
        abort_if($segment->assets()->exists(), 422, 'Avval segmentdagi aktivlarni boshqa joyga o‘tkazing.');
        $segment->delete();
        $activity->record($request, $request->user(), 'segment.deleted', $segment);

        return back()->with('toast', ['type' => 'success', 'message' => 'Segment o‘chirildi.']);
    }

    private function rules(?Segment $segment = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('segments', 'name')->ignore($segment?->id)],
            'zone' => ['required', Rule::in(['internet', 'dmz', 'lan', 'server', 'management', 'guest', 'wifi', 'ot'])],
            'cidr' => ['nullable', 'string', 'max:43'],
            'vlan_id' => ['nullable', 'integer', 'between:1,4094'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
