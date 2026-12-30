<?php

namespace App\Services\Line;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Room;
use App\Models\Setting;
use App\Support\AssetUrl;
use Illuminate\Support\Collection;

class LineFlexBuilder
{
    private const RECEPTION_HOURS = 'จันทร์–ศุกร์ 08:00–21:00 น. | เสาร์–อาทิตย์ 09:00–22:00 น.';

    /**
     * ชุดปุ่มลัด Quick Reply ด้านล่างแชทสำหรับลูกค้ากดเลือกถาม/จองทันที
     *
     * @return array<string, mixed>
     */
    public function quickReply(): array
    {
        $items = [
            ['label' => '🏨 ห้องพักแนะนำ', 'text' => 'ห้องพักแนะนำ'],
            ['label' => '📅 จองห้องพัก', 'text' => 'จองห้องพัก'],
            ['label' => '🧾 เช็กการจอง', 'text' => 'เช็กการจอง'],
            ['label' => '📍 พิกัด & ติดต่อ', 'text' => 'พิกัด & ติดต่อ'],
        ];

        return [
            'items' => array_map(fn (array $item) => [
                'type' => 'action',
                'action' => [
                    'type' => 'message',
                    'label' => $item['label'],
                    'text' => $item['text'],
                ],
            ], $items),
        ];
    }

    /**
     * การ์ดเมนูด่วนแบบ 2x2 เต็มกรอบ (แก้ปัญหา Quick Reply ตกขอบบนมือถือ กดดูพิกัด/จอง/เช็กสถานะได้ครบ)
     *
     * @return array<string, mixed>
     */
    public function quickMenuCard(): array
    {
        $btn = fn (string $label, string $text, string $bg, string $style = 'primary') => [
            'type' => 'button',
            'style' => $style,
            'color' => $bg,
            'height' => 'sm',
            'flex' => 1,
            'action' => [
                'type' => 'message',
                'label' => $label,
                'text' => $text,
            ],
        ];

        return [
            'type' => 'flex',
            'altText' => 'เมนูด่วน Aurelia Cove Hotel & Pool Villa',
            'contents' => [
                'type' => 'bubble',
                'size' => 'mega',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#241D18',
                    'paddingAll' => '12px',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => 'เมนูด่วน · AURELIA COVE',
                            'color' => '#C89D5C',
                            'size' => 'xs',
                            'weight' => 'bold',
                        ],
                    ],
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#FBF8F3',
                    'spacing' => 'sm',
                    'paddingAll' => '12px',
                    'contents' => [
                        [
                            'type' => 'box',
                            'layout' => 'horizontal',
                            'spacing' => 'sm',
                            'contents' => [
                                $btn('🏨 ห้องพักแนะนำ', 'ห้องพักแนะนำ', '#241D18'),
                                $btn('📅 จองห้องพัก', 'จองห้องพัก', '#8E633A'),
                            ],
                        ],
                        [
                            'type' => 'box',
                            'layout' => 'horizontal',
                            'spacing' => 'sm',
                            'contents' => [
                                $btn('🧾 เช็กการจอง', 'เช็กการจอง', '#E4D9CA', 'secondary'),
                                $btn('📍 พิกัด & ติดต่อ', 'พิกัด & ติดต่อ', '#E4D9CA', 'secondary'),
                            ],
                        ],
                    ],
                ],
            ],
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * ข้อความต้อนรับตอนลูกค้าแอดเพื่อน (Follow Event) พร้อมเวลาทำการและสิ่งที่สอบถามได้
     *
     * @return array<string, mixed>
     */
    public function welcomeMessage(): array
    {
        $text = "🌴 ยินดีต้อนรับสู่ Aurelia Cove Hotel & Pool Villa\n\n"
            ."✨ พูลวิลล่าส่วนตัวริมทะเล พร้อมบริการจองห้องพักและเช็กสถานะได้ตลอด 24 ชั่วโมง\n\n"
            ."💬 คุณสามารถสอบถามหรือแจ้งเรื่องกับทางโรงแรมได้ เช่น:\n"
            ."• เช็กห้องว่าง โปรโมชัน และราคาห้องพักแต่ละประเภท\n"
            ."• แนบสลิปโอนเงิน หรือตรวจสอบสถานะการจอง\n"
            ."• สอบถามเวลา Check-in / Check-out, อาหารเช้า และสิ่งอำนวยความสะดวก\n\n"
            ."🕒 เวลาทำการฝ่ายต้อนรับ (Admin ตอบกลับ):\n"
            ."• จันทร์ – ศุกร์: 08:00 – 21:00 น.\n"
            ."• เสาร์ – อาทิตย์ และวันหยุดนักขัตฤกษ์: 09:00 – 22:00 น.\n\n"
            .'👇 กดเมนูด้านล่างเพื่อชมห้องพักแนะนำ หรือจองห้องพักได้ทันทีค่ะ';

        return [
            'type' => 'text',
            'text' => $text,
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * ข้อความ Fallback เมื่อลูกค้าถามนอกเหนือจาก Keyword อัตโนมัติ
     *
     * @return array<string, mixed>
     */
    public function fallbackMessage(): array
    {
        $text = "✨ ขอบคุณที่ติดต่อ Aurelia Cove Hotel & Pool Villa\n\n"
            ."⏳ รอสักครู่นะคะ ทางเจ้าหน้าที่กำลังตรวจสอบข้อมูลและจะติดต่อกลับโดยเร็วที่สุด\n"
            ."💬 สามารถพิมพ์รายละเอียด วันเข้าพัก หรือเรื่องที่ต้องการสอบถามทิ้งไว้ได้เลย\n\n"
            ."📌 ข้อมูลการให้บริการ:\n"
            ."• ปกติเจ้าหน้าที่จะตอบกลับภายในไม่เกิน 1 ชั่วโมง\n"
            .'• 🕒 เวลาทำการฝ่ายต้อนรับ: '.self::RECEPTION_HOURS."\n\n"
            .'👇 หรือกดเมนูด้านล่างเพื่อดูห้องพักและจองได้ทันทีค่ะ';

        return [
            'type' => 'text',
            'text' => $text,
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * การ์ดสไลด์ Flex Message Carousel แสดงห้องพักแนะนำพร้อมสถานะห้องว่างจริง
     *
     * @param  Collection<int, Room>  $rooms
     * @param  array<int, array{total_units: int, active_units: int, available_units: int, state: string}>  $availabilityByRoom
     * @return array<string, mixed>
     */
    public function recommendedRoomsCarousel(Collection $rooms, string $baseUrl, string $liffUrl, array $availabilityByRoom = []): array
    {
        if ($rooms->isEmpty()) {
            return [
                'type' => 'text',
                'text' => 'ขออภัย ขณะนี้ยังไม่มีรายการห้องพักที่เปิดให้จอง กรุณาติดต่อเจ้าหน้าที่ค่ะ',
                'quickReply' => $this->quickReply(),
            ];
        }

        $base = rtrim($baseUrl, '/');
        $bubbles = [];

        foreach ($rooms->take(9) as $room) {
            $imgPath = $room->image_url ?: '/images/rooms/serenity-ocean-suite/SOS1.jpg';
            $heroUrl = AssetUrl::resolve($imgPath, 'images/rooms/serenity-ocean-suite/SOS1.jpg', true);
            $bookUri = $liffUrl !== ''
                ? $liffUrl.'?room='.urlencode($room->slug)
                : $base.'/rooms/'.$room->slug;

            $statusInfo = $availabilityByRoom[$room->id] ?? ['state' => 'unconfigured', 'available_units' => 0];
            $roomState = (string) ($statusInfo['state'] ?? 'unconfigured');
            $availCount = (int) ($statusInfo['available_units'] ?? 0);

            $statusLine = match ($roomState) {
                'maintenance' => ['text' => '🔴 ปิดปรับปรุงชั่วคราว (งดรับจอง)', 'color' => '#B91C1C'],
                'full' => ['text' => '🟠 คืนนี้เต็มทุกห้องแล้ว (เช็กวันอื่นได้)', 'color' => '#B45309'],
                'available' => ['text' => "🟢 วันนี้ว่าง {$availCount} ห้อง พร้อมเข้าพัก", 'color' => '#15803D'],
                default => null,
            };

            $bodyContents = [
                [
                    'type' => 'text',
                    'text' => $room->name,
                    'weight' => 'bold',
                    'size' => 'md',
                    'color' => '#241D18',
                    'wrap' => true,
                ],
                [
                    'type' => 'text',
                    'text' => '฿'.number_format((float) $room->price_per_night).' / คืน',
                    'weight' => 'bold',
                    'size' => 'sm',
                    'color' => '#8E633A',
                ],
                [
                    'type' => 'text',
                    'text' => implode(' · ', array_filter(["สูงสุด {$room->max_guests} ท่าน", $room->bed_type])),
                    'size' => 'xs',
                    'color' => '#6E6257',
                    'wrap' => true,
                ],
            ];

            if ($statusLine !== null) {
                $bodyContents[] = [
                    'type' => 'text',
                    'text' => $statusLine['text'],
                    'size' => 'xs',
                    'weight' => 'bold',
                    'color' => $statusLine['color'],
                    'wrap' => true,
                ];
            }

            $footerAction = $roomState === 'maintenance'
                ? [
                    'type' => 'message',
                    'label' => 'ปิดปรับปรุง (สอบถามเพิ่ม)',
                    'text' => 'ติดต่อสอบถามห้องพัก',
                ]
                : [
                    'type' => 'uri',
                    'label' => $roomState === 'full' ? 'เช็กวันว่างอื่น' : 'จองห้องนี้',
                    'uri' => $bookUri,
                ];

            $bubbles[] = [
                'type' => 'bubble',
                'size' => 'kilo',
                'hero' => [
                    'type' => 'image',
                    'url' => $heroUrl,
                    'size' => 'full',
                    'aspectRatio' => '4:3',
                    'aspectMode' => 'cover',
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#FBF8F3',
                    'spacing' => 'sm',
                    'contents' => $bodyContents,
                ],
                'footer' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#FBF8F3',
                    'contents' => [
                        [
                            'type' => 'button',
                            'style' => $roomState === 'maintenance' ? 'secondary' : 'primary',
                            'color' => $roomState === 'maintenance' ? '#E4D9CA' : ($roomState === 'full' ? '#8E633A' : '#241D18'),
                            'height' => 'sm',
                            'action' => $footerAction,
                        ],
                    ],
                ],
            ];
        }

        // การ์ดปิดท้าย Carousel ให้เลื่อนขวาแล้วกดดูพิกัด/เช็กการจองได้ทันที
        $bubbles[] = [
            'type' => 'bubble',
            'size' => 'kilo',
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'backgroundColor' => '#241D18',
                'justifyContent' => 'center',
                'spacing' => 'md',
                'contents' => [
                    [
                        'type' => 'text',
                        'text' => 'AURELIA COVE',
                        'size' => 'xs',
                        'weight' => 'bold',
                        'color' => '#C89D5C',
                    ],
                    [
                        'type' => 'text',
                        'text' => 'บริการอื่นๆ & ติดต่อ',
                        'size' => 'md',
                        'weight' => 'bold',
                        'color' => '#FBF8F3',
                    ],
                    [
                        'type' => 'text',
                        'text' => 'เช็กสถานะใบจอง หรือดูแผนที่และเบอร์โทรติดต่อโรงแรม',
                        'size' => 'xs',
                        'color' => '#E4D9CA',
                        'wrap' => true,
                    ],
                ],
            ],
            'footer' => [
                'type' => 'box',
                'layout' => 'vertical',
                'backgroundColor' => '#241D18',
                'spacing' => 'sm',
                'contents' => [
                    [
                        'type' => 'button',
                        'style' => 'primary',
                        'color' => '#8E633A',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'message',
                            'label' => '🧾 เช็กการจองของฉัน',
                            'text' => 'เช็กการจอง',
                        ],
                    ],
                    [
                        'type' => 'button',
                        'style' => 'secondary',
                        'color' => '#E4D9CA',
                        'height' => 'sm',
                        'action' => [
                            'type' => 'message',
                            'label' => '📍 พิกัด & ติดต่อ',
                            'text' => 'พิกัด & ติดต่อ',
                        ],
                    ],
                ],
            ],
        ];

        return [
            'type' => 'flex',
            'altText' => 'ห้องพักแนะนำ Aurelia Cove Hotel & Pool Villa',
            'contents' => [
                'type' => 'carousel',
                'contents' => $bubbles,
            ],
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * การ์ดชวนเปิดหน้า LINE LIFF เพื่อจองห้องพักหรือเช็กสถานะ
     *
     * @return array<string, mixed>
     */
    public function bookingEntryMessage(string $liffUrl, string $fallbackUrl): array
    {
        $uri = $liffUrl !== '' ? $liffUrl : $fallbackUrl;

        return [
            'type' => 'flex',
            'altText' => 'จองห้องพัก / เช็กการจอง Aurelia Cove',
            'contents' => [
                'type' => 'bubble',
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#241D18',
                    'spacing' => 'md',
                    'contents' => [
                        [
                            'type' => 'text',
                            'text' => 'AURELIA COVE',
                            'size' => 'xs',
                            'weight' => 'bold',
                            'color' => '#C89D5C',
                        ],
                        [
                            'type' => 'text',
                            'text' => 'จองห้องพัก & เช็กสถานะ',
                            'size' => 'lg',
                            'weight' => 'bold',
                            'color' => '#FBF8F3',
                            'wrap' => true,
                        ],
                        [
                            'type' => 'text',
                            'text' => 'เลือกห้องพัก วันเข้าพัก หรืออัปโหลดสลิปโอนเงินผ่านหน้าจองได้ทันทีค่ะ',
                            'size' => 'xs',
                            'color' => '#E4D9CA',
                            'wrap' => true,
                        ],
                    ],
                ],
                'footer' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#241D18',
                    'contents' => [
                        [
                            'type' => 'button',
                            'style' => 'primary',
                            'color' => '#8E633A',
                            'action' => [
                                'type' => 'uri',
                                'label' => 'เปิดหน้าจองห้องพัก',
                                'uri' => $uri,
                            ],
                        ],
                    ],
                ],
            ],
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * สรุปรายการจองล่าสุดของลูกค้าจาก line_user_id
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, mixed>
     */
    public function userBookingsSummary(Collection $bookings, string $liffUrl, string $fallbackUrl): array
    {
        if ($bookings->isEmpty()) {
            return [
                'type' => 'text',
                'text' => "🧾 ยังไม่พบรายการจองในบัญชี LINE นี้ค่ะ\nกดปุ่ม \"📅 จองห้องพัก\" ด้านล่างเพื่อเลือกวันเข้าพักได้เลย",
                'quickReply' => $this->quickReply(),
            ];
        }

        $lines = ["🧾 รายการจองล่าสุดของคุณ:\n"];
        foreach ($bookings->take(5) as $b) {
            $unit = $b->roomUnit?->room_number ?? '-';
            $lines[] = "• {$b->booking_code} | {$b->room_name_snapshot} (ห้อง {$unit})\n"
                ."  เข้าพัก {$b->check_in_date->format('d/m/Y')} – {$b->check_out_date->format('d/m/Y')}\n"
                ."  สถานะ: {$b->bookingStatusLabel()} · การเงิน: {$b->paymentStatusLabel()}";
        }

        $uri = $liffUrl !== '' ? $liffUrl.'?tab=my-bookings' : $fallbackUrl;
        $lines[] = "\n🔗 ดูรายละเอียด / แนบสลิป: {$uri}";

        return [
            'type' => 'text',
            'text' => implode("\n", $lines),
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * ข้อมูลติดต่อและพิกัดโรงแรมจาก settings
     *
     * @param  array<string, string|null>  $settings
     * @return array<string, mixed>
     */
    public function contactInfoMessage(array $settings, string $contactUrl): array
    {
        $phone = filled($settings['contact_phone'] ?? null)
            ? trim((string) $settings['contact_phone'])
            : Setting::contactPhone();
        $email = ($settings['contact_email'] ?? '') ?: 'stay@aureliacove.example';
        $address = ($settings['contact_address'] ?? '') ?: 'xx/xxx ถนน xxx ตำบล xxx อำเภอ xxx จังหวัด xxx xxxxx';

        $text = "📍 ข้อมูลติดต่อ Aurelia Cove Hotel & Pool Villa\n\n"
            ."• ที่อยู่: {$address}\n"
            ."• โทรศัพท์: {$phone}\n"
            ."• อีเมล: {$email}\n"
            .'• 🕒 ฝ่ายต้อนรับ: '.self::RECEPTION_HOURS."\n"
            ."• ดูแผนที่และรายละเอียด: {$contactUrl}";

        return [
            'type' => 'text',
            'text' => $text,
            'quickReply' => $this->quickReply(),
        ];
    }

    /**
     * ข้อความแจ้งผลหลังลูกค้าส่งรูปสลิปเข้ามาในแชท LINE OA
     *
     * @return array<string, mixed>
     */
    public function slipReceivedMessage(Booking $booking, BookingPayment $payment): array
    {
        $statusText = $payment->status === BookingPayment::STATUS_FAILED_PRECHECK
            ? "⚠️ สลิปไม่ผ่านการคัดกรองเบื้องต้น\nเหตุผล: ".($payment->reject_reason ?: 'กรุณาตรวจสอบรูปภาพและส่งใหม่อีกครั้ง')
            : "✅ ได้รับสลิปสำหรับใบจอง {$booking->booking_code} แล้ว (฿".number_format((float) $payment->amount, 2).")\n⏳ อยู่ระหว่างรอเจ้าหน้าที่ตรวจสอบและอนุมัติค่ะ";

        return [
            'type' => 'text',
            'text' => $statusText,
            'quickReply' => $this->quickReply(),
        ];
    }
}
