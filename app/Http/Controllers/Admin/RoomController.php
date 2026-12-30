<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRoomRequest;
use App\Models\Room;
use App\Models\SeoPage;
use App\Services\Admin\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private readonly ImageUploadService $uploader) {}

    public function create(): View
    {
        $this->authorizeAdmin('create', Room::class);

        return view('admin.content.rooms.form', ['room' => new Room(['is_active' => true, 'max_guests' => 2, 'bed_type' => '1 King Bed'])]);
    }

    public function store(SaveRoomRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('create', Room::class);

        $room = Room::query()->create($this->buildPayload($request));
        $this->syncSeo($room);

        return $this->respondAction(
            $request,
            "เพิ่มห้องพัก \"{$room->name}\" เรียบร้อยแล้ว",
            ['id' => $room->id],
            'admin.content.index',
            ['tab' => 'rooms'],
        );
    }

    public function edit(Room $room): View
    {
        $this->authorizeAdmin('update', $room);

        return view('admin.content.rooms.form', compact('room'));
    }

    public function update(SaveRoomRequest $request, Room $room): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('update', $room);

        $room->update($this->buildPayload($request));
        $this->syncSeo($room);

        return $this->respondAction(
            $request,
            "อัปเดตห้องพัก \"{$room->name}\" เรียบร้อยแล้ว",
            ['id' => $room->id],
            'admin.content.index',
            ['tab' => 'rooms'],
        );
    }

    public function destroy(Request $request, Room $room): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('delete', $room);

        if ($room->bookings()->withTrashed()->exists()) {
            $err = "ไม่สามารถลบห้องพัก \"{$room->name}\" ได้เนื่องจากมีประวัติการจองผูกอยู่ (แนะนำให้ปิดการแสดงผลแทน)";

            if ($request->expectsJson()) {
                return response()->json(['message' => $err, 'errors' => ['room' => [$err]]], 422);
            }

            return redirect()->route('admin.content.index', ['tab' => 'rooms'])
                ->withErrors(['room' => $err]);
        }

        $room->units()->delete();

        $name = $room->name;
        $room->delete();

        return $this->respondAction(
            $request,
            "ลบห้องพัก \"{$name}\" เรียบร้อยแล้ว",
            [],
            'admin.content.index',
            ['tab' => 'rooms'],
        );
    }

    /**
     * @return array<int, string>
     */
    private function parseList(?string $raw): array
    {
        return collect(preg_split('/[\r\n,]+/', (string) $raw))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(SaveRoomRequest $request): array
    {
        $v = $request->validated();

        $photos = array_values(array_filter($v['existing_photos'] ?? []));
        foreach ($request->file('photos', []) as $file) {
            if (count($photos) >= Room::MAX_GALLERY_IMAGES) {
                break;
            }
            $photos[] = $this->uploader->store($file, 'rooms');
        }
        $photos = array_slice(array_values(array_unique($photos)), 0, Room::MAX_GALLERY_IMAGES);

        $amenities = $this->parseList($v['amenities_text'] ?? null);
        $amenitiesEn = $this->parseList($v['amenities_en_text'] ?? null);

        return [
            'name' => $v['name'],
            'name_en' => ($v['name_en'] ?? null) ?: null,
            'slug' => $v['slug'],
            'slug_en' => ($v['slug_en'] ?? null) ?: null,
            'subtitle' => ($v['subtitle'] ?? null) ?: null,
            'subtitle_en' => ($v['subtitle_en'] ?? null) ?: null,
            'description' => ($v['description'] ?? null) ?: null,
            'description_en' => ($v['description_en'] ?? null) ?: null,
            'price_per_night' => $v['price_per_night'],
            'compare_at_price' => ($v['compare_at_price'] ?? null) ?: null,
            'max_guests' => (int) $v['max_guests'],
            'bed_type' => $v['bed_type'],
            'bed_type_en' => ($v['bed_type_en'] ?? null) ?: null,
            'size_sqm' => ($v['size_sqm'] ?? null) ?: null,
            'image_url' => $photos[0] ?? null,
            'gallery_images' => $photos,
            'amenities' => $amenities,
            'amenities_en' => count($amenitiesEn) > 0 ? $amenitiesEn : null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($v['sort_order'] ?? 0),
        ];
    }

    private function syncSeo(Room $room): void
    {
        SeoPage::query()->updateOrCreate(
            ['path' => '/rooms/'.$room->slug],
            [
                'page_type' => 'rooms',
                'page_label' => 'รายละเอียดห้องพัก: '.$room->name,
                'meta_title' => $room->name.' | Aurelia Cove',
                'meta_description' => $room->subtitle ?: mb_substr(strip_tags((string) $room->description), 0, 155),
                'og_image' => $room->image_url,
                'is_indexable' => (bool) $room->is_active,
            ]
        );
    }
}
