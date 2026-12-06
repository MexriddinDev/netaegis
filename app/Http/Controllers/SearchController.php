<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Finding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim($request->string('q')->value());
        if (mb_strlen($query) < 2) {
            return response()->json(['assets' => [], 'findings' => [], 'audits' => []]);
        }
        $like = '%'.$query.'%';

        return response()->json([
            'assets' => Asset::query()->where(fn ($builder) => $builder->where('name', 'like', $like)->orWhere('ip_address', 'like', $like)->orWhere('hostname', 'like', $like))->orderBy('name')->limit(5)->get(['id', 'name', 'ip_address'])->map(fn (Asset $asset): array => ['id' => $asset->id, 'title' => $asset->name, 'detail' => $asset->ip_address, 'url' => '/assets?search='.urlencode($asset->name)]),
            'findings' => Finding::query()->where(fn ($builder) => $builder->where('title', 'like', $like)->orWhere('code', 'like', $like))->orderByDesc('created_at')->limit(5)->get(['id', 'title', 'code'])->map(fn (Finding $finding): array => ['id' => $finding->id, 'title' => $finding->title, 'detail' => $finding->code, 'url' => '/findings/'.$finding->id]),
            'audits' => Audit::query()->where(fn ($builder) => $builder->where('title', 'like', $like)->orWhere('code', 'like', $like))->orderByDesc('created_at')->limit(5)->get(['id', 'title', 'code'])->map(fn (Audit $audit): array => ['id' => $audit->id, 'title' => $audit->title, 'detail' => $audit->code, 'url' => '/audits/'.$audit->id]),
        ]);
    }
}
