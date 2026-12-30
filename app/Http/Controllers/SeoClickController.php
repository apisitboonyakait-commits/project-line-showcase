<?php

namespace App\Http\Controllers;

use App\Services\Seo\SeoTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeoClickController extends Controller
{
    public function __construct(private readonly SeoTracker $tracker) {}

    /**
     * บันทึกเหตุการณ์คลิกปุ่มจอง/ติดต่อผ่าน LINE จากหน้าสาธารณะ
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'max:191'],
        ]);

        $this->tracker->recordLineClick($validated['path'], $request);

        return response()->json(['ok' => true]);
    }
}
