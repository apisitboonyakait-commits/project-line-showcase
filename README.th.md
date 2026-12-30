<div align="center">

# Project-Line Showcase — ระบบจองผ่าน LINE OA, LIFF และตรวจสลิปอัตโนมัติ

โปรเจกต์โชว์การทำงานของระบบ **LINE Messaging API** และ **LINE LIFF** ที่เชื่อมกับหลังบ้าน **Laravel 13** และบริการตรวจสลิป **Python FastAPI** โดยจำลองฝั่งหน้าบ้านเป็นเว็บไซต์โรงแรมสมมติชื่อ **Aurelia Cove** เพื่อสาธิตการเชื่อมต่อข้อมูลตั้งแต่หน้าเว็บไปจนถึงหลังบ้านครบทั้ง Flow

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-Blade_%2B_Alpine.js-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![LINE](https://img.shields.io/badge/LINE-OA_%26_LIFF-00C300?style=flat-square&logo=line&logoColor=white)
![Python](https://img.shields.io/badge/Python-FastAPI_%2B_OpenCV-3776AB?style=flat-square&logo=python&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-8E633A?style=flat-square)

**[English](README.md)** · **[ภาษาไทย](README.th.md)**

<br />

<img src="screenshots/demo-landing.gif" alt="สาธิตหน้าเว็บไซต์ Mockup ของ Project-Line" width="100%" />
<sub><i>หน้าบ้าน Mockup ("Aurelia Cove") ที่เชื่อมข้อมูลกับหลังบ้าน Laravel และส่งต่อเข้า Flow จองผ่าน LINE OA & LIFF</i></sub>

</div>

---

## สารบัญ

- [ภาพรวมและโครงสร้างระบบ](#ภาพรวมและโครงสร้างระบบ)
- [ตัวอย่างหน้าจอและการทำงาน](#ตัวอย่างหน้าจอและการทำงาน)
- [โครงสร้างไฟล์ในโปรเจกต์](#โครงสร้างไฟล์ในโปรเจกต์)
- [การทดสอบ HTTPS บนเครื่องด้วย ngrok](#การทดสอบ-https-บนเครื่องด้วย-ngrok)
- [ขอบเขตระบบและแนวทางต่อยอด](#ขอบเขตระบบและแนวทางต่อยอด)
- [ลิขสิทธิ์](#ลิขสิทธิ์)

---

## ภาพรวมและโครงสร้างระบบ

**Project-Line** พัฒนาขึ้นเพื่อแสดงโครงสร้างการทำงานร่วมกันระหว่างหน้าเว็บไซต์, LINE Official Account และระบบหลังบ้าน โดยจำลองหน้าบ้านเป็นธุรกิจโรงแรมชื่อ **Aurelia Cove** เพื่อให้เห็นภาพจริงว่าข้อมูลห้องพัก ราคา เนื้อหา และการกดจองจากหน้าเว็บ เชื่อมต่อเข้า `LINE LIFF`, การล็อกเลขห้องกันจองซ้อน, การคัดกรองสลิปด้วย Python และการอนุมัติฝั่งแอดมินอย่างไร

> **หมายเหตุของ Repo โชว์งาน:** Repo นี้เปิดเฉพาะโครงสร้างโค้ด ตรรกะฝั่ง Laravel, Blade Views, บริการตรวจสลิป Python และภาพหน้าจอการทำงานจริง โดยตัดไฟล์ฐานข้อมูล ชุดทดสอบ ไฟล์ `.env` และเอกสารภายในออกทั้งหมด

### เทคโนโลยีที่ใช้

- **Backend หลัก:** `PHP ^8.3`, `Laravel ^13.17`, `spatie/laravel-permission ^8.6`, `SQLite` / `MySQL`
- **Frontend:** `Blade`, `Tailwind CSS`, `Alpine.js`, `SweetAlert2`, `Vite 8`
- **การเชื่อมต่อ LINE:** LINE Messaging API Webhook ตรวจลายเซ็น `X-Line-Signature`, Rich Menu, Flex Message Carousel และ `LINE LIFF` จองห้อง 3 ขั้นตอนพร้อมล็อกห้อง 30 นาที
- **บริการตรวจสลิปแยก Process (`slip-verifier/`):** `Python` + `FastAPI` + `OpenCV` + `Pillow` ตรวจ Mini-QR, OCR ยอดและชื่อบัญชี, กันสลิปซ้ำด้วย `SHA-256` และ `pHash` พร้อมเก็บไฟล์สลิปในพื้นที่ปิด
- **ชุดทดสอบ (ใน Repo ทำงานหลัก):** ตรวจความถูกต้องด้วย `PHPUnit ^12.5`, `Laravel Pint` และ `Playwright` E2E

### เหตุผลที่วางโครงสร้างแบบนี้

- **ฝั่งหน้าบ้าน (`resources/`):** แยก Layout 3 โหมด คือ หน้าเว็บหลัก หลังบ้าน และ `LINE LIFF` คู่กับ Blade Components ย่อย ทำให้แก้ไขหน้าตาได้จากจุดเดียวโดยไม่ต้องก๊อปปี้โค้ดซ้ำหลายหน้า
- **ฝั่งหลังบ้าน (`app/` + `routes/`):** แยกชั้น `Middleware -> FormRequest -> Controller -> Service -> Model` ชัดเจน เพื่อรับส่งข้อมูลเป็นระเบียบ คุมสิทธิ์และตรวจความปลอดภัยแต่ละชั้นง่าย และขยายโมดูลเพิ่มในอนาคตได้โดยไม่พันกัน
- **แยกบริการตรวจสลิป (`slip-verifier/`):** แยกงานอ่าน QR และ OCR ไปรันบน Python FastAPI เพื่อไม่ให้ไลบรารีประมวลผลภาพหนักฝั่ง PHP และหากปิดบริการ Python ระบบจะส่งสลิปเข้าคิวรอแอดมินตรวจมือให้อัตโนมัติ

### หลักการออกแบบและ Responsive

- **คุม Design System จาก Reference ให้เป็นหนึ่งเดียว:** นำ Reference ด้าน UI มาสังเคราะห์เป็นตัวแปรกลางใน `tokens.css` (โทนครีม `#F5EDE2`, เอสเพรสโซ `#241D18`, บรอนซ์ `#8E633A` พร้อมชุดฟอนต์ไทย-อังกฤษ) เพื่อให้หน้าเว็บ Mockup, Rich Menu, Flex Message และ `LINE LIFF` คุมโทนเดียวกันทั้งระบบ ส่วนหลังบ้านแยกใช้โทนมืดเพื่อความสบายตาในการทำงาน
- **Responsive แยกตามบริบทการใช้งาน:** ออกแบบหน้าเว็บแบบ Mobile-First รองรับตั้งแต่มือถือ (`375px`) จนถึง Desktop, ออกแบบหน้า `LINE LIFF` ให้กดใช้งานมือเดียวในแอป LINE ได้ถนัด และออกแบบหลังบ้านให้สลับดูการ์ดและปฏิทินได้สะดวก
- **แยก Component และปรับจูน Performance:** แยกองค์ประกอบหน้าจอเป็น Blade Components (`landing/`, `admin/`, `ui/`) และใช้แอนิเมชันระดับ GPU (`transform` / `opacity`) คู่กับการโหลดฟอนต์แบบไม่บล็อกหน้าเว็บ

### การควบคุมความปลอดภัยและป้องกันการจองซ้อน

- **ตรวจลายเซ็น Webhook และตัวตน LIFF:** ตรวจ `X-Line-Signature` ด้วย HMAC-SHA256 ก่อนรับ Webhook และตรวจ `id_token` ของ `LINE LIFF` ฝั่งเซิร์ฟเวอร์กับ LINE OAuth ทุกครั้ง
- **กันจองห้องซ้ำ:** สร้างใบจองและล็อกเลขห้อง 30 นาทีภายใน `DB::transaction()` พร้อม `lockForUpdate()`
- **กันสลิปซ้ำ 3 ชั้น:** เช็กซ้ำด้วย `image_sha256`, `image_phash` และ `trans_ref` คู่กับการตรวจ Mini-QR และบัญชีปลายทางผ่าน FastAPI
- **เก็บสลิปในพื้นที่ปิด:** แยกไฟล์สลิปและรูปหลักฐานค่าเสียหายไว้นอก `public/` และเปิดดูผ่าน Route ที่ตรวจสิทธิ์ `auth:admin` เท่านั้น

<details>
<summary>ตัวอย่าง JSON Response จากบริการตรวจสลิป (POST /verify-slip)</summary>

```json
{
  "status": "verified",
  "is_slip": true,
  "confidence": 95.0,
  "amount": 3600.0,
  "trans_ref": "DEMO-REF-0001A",
  "sender_name": "นาย ตัวอย่าง ผู้เข้าพัก",
  "sender_bank": "KBANK",
  "receiver_name": "Aurelia Cove Resort",
  "receiver_account": "xxx-x-x1234-x",
  "transferred_at": "2026-12-30T07:15:00+07:00",
  "image_phash": "aabbccddeeff0011",
  "note": "พบ Mini-QR มาตรฐานธนาคารไทย, ยอดในสลิปตรงกับยอดค้าง (฿3,600.00)",
  "signals": {
    "mime": "image/jpeg",
    "dimensions": [1080, 1920],
    "qr_found": true,
    "is_thai_bank_qr": true,
    "keyword_hits": 4,
    "receiver_match": "matched"
  }
}
```

</details>

### ภาพรวมการไหลของระบบ

```mermaid
flowchart TD
    Guest["ลูกค้า (หน้าเว็บ Mockup / LINE)"] --> LIFF["LINE LIFF Booking"]
    Guest --> OA["LINE OA Webhook"]
    LIFF --> Laravel["Laravel Core + ล็อกห้องใน DB"]
    OA --> Laravel
    Laravel --> Python["Python FastAPI ตรวจสลิป"]
    Laravel --> LINE["ส่ง Push & Flex API ผ่าน LINE"]
    Admin["ผู้ดูแลระบบหลังบ้าน"] --> Laravel
```

### โครงสร้างข้อมูลระดับแนวคิด

แสดงความสัมพันธ์หลักของข้อมูลโดยไม่เปิดเผยชื่อตารางหรือคอลัมน์จริงภายในระบบ

```mermaid
erDiagram
    ROOM_TYPE ||--o{ ROOM_UNIT : "มีเลขห้อง"
    ROOM_UNIT ||--o{ BOOKING : "ถูกจองในใบจอง"
    LINE_USER ||--o{ BOOKING : "เป็นผู้จอง"
    BOOKING ||--o{ PAYMENT_SLIP : "แนบสลิปชำระเงิน"
    BOOKING ||--o{ EXTRA_CHARGE : "มีค่าบริการเสริม"
```

---

## ตัวอย่างหน้าจอและการทำงาน

### 1. เว็บไซต์หน้าบ้าน (Mockup — Aurelia Cove)

หน้าเว็บสองภาษาไทย-อังกฤษที่จำลองหน้าร้านของโรงแรมเพื่อเชื่อมเนื้อหาและทราฟฟิกเข้าสู่ระบบหลังบ้านและ LINE:

- **หน้าเว็บและหน้าย่อยครบชุด:** หน้าแรก รายการห้องพักพร้อมแกลเลอรี 5 รูปและราคาส่วนลด บทความ แกลเลอรีบรรยากาศ หน้าติดต่อ และ `sitemap.xml` อัตโนมัติ
- **ดึงข้อมูลจากหลังบ้านจริง:** ข้อความ รูปภาพ ราคาห้อง และ Meta SEO บนหน้าเว็บถูกควบคุมผ่านระบบจัดการเนื้อหาและ Visual Editor ในหลังบ้าน
- **ติดตามยอดคลิกเข้า LINE:** ปุ่มจองบนหน้าเว็บส่งต่อลูกค้าเข้า `LINE OA` / `LINE LIFF` พร้อมเก็บสถิติการคลิกลงหน้า SEO Analytics ของหลังบ้าน

<img src="screenshots/01-landing-desktop.png" alt="หน้าแรกบนคอมพิวเตอร์" width="100%" />

<details>
<summary>ดูภาพหน้าจอมือถือและหน้ารายละเอียดห้องพักเพิ่มเติม (2 ภาพ)</summary>

<br />

<table>
  <tr>
    <td align="center" width="35%">
      <img src="screenshots/02-landing-mobile.png" alt="หน้าแรกบนมือถือ" width="230" /><br />
      <sub><b>หน้าจอมือถือ (375px)</b> — ปรับเลย์เอาต์ให้อ่านและกดปุ่มจองสะดวก</sub>
    </td>
    <td align="center" width="65%">
      <img src="screenshots/03-room-detail.png" alt="หน้ารายละเอียดห้องพัก" width="100%" /><br />
      <sub><b>หน้ารายละเอียดห้องพัก</b> — แสดงแกลเลอรี 5 รูป ราคาส่วนลด และปุ่มจองผ่าน LINE</sub>
    </td>
  </tr>
</table>

</details>

### 2. LINE OA และ LINE LIFF บนมือถือจริง

หัวใจหลักของระบบที่เชื่อม LINE Messaging API Webhook, การ์ด Flex Message และแอปจอง 3 ขั้นตอนใน `LINE LIFF` เข้ากับสต็อกห้องและบริการตรวจสลิปหลังบ้าน:

- **Rich Menu และ Flex Carousel:** ลูกค้ากดดูห้องพักแนะนำในแชท LINE ผ่าน Flex Message ที่ดึงข้อมูลห้องล่าสุดจากหลังบ้าน พร้อมระบบตอบกลับคำถามและข้อความติดต่ออัตโนมัติ
- **จอง 3 ขั้นตอนใน LINE LIFF:** ยืนยันตัวตนผ่าน LINE `id_token` ฝั่งเซิร์ฟเวอร์ เช็กเลขห้องว่างแบบเรียลไทม์ เลือกบริการเสริม และล็อกห้องนาน 30 นาทีใน `DB::transaction()`
- **อัปโหลดสลิปและแจ้งเตือนทันที:** เมื่อลูกค้าส่งสลิปใน LIFF ระบบจะส่งเข้า `slip-verifier/` คัดกรองเบื้องต้น แจ้งเตือนบนกระดิ่งฝั่งแอดมิน และยิง Push แจ้งสถานะกลับเข้าแชทลูกค้า

<p align="center">
  <img src="screenshots/demo-liff-booking.gif" alt="สาธิตการจองห้องผ่าน LINE LIFF" width="320" /><br />
  <sub><i>ตัวอย่าง Flow จองห้อง 3 ขั้นตอนผ่าน LINE LIFF บนมือถือ</i></sub>
</p>

<br />

<table>
  <tr>
    <td align="center">
      <img src="screenshots/04-line-oa-rich-menu.png" alt="Rich Menu บน LINE OA" width="230" /><br />
      <sub>Rich Menu หลัก</sub>
    </td>
    <td align="center">
      <img src="screenshots/05-line-oa-room-carousel.png" alt="Flex Carousel ห้องพัก" width="230" /><br />
      <sub>Flex Carousel ห้องพัก</sub>
    </td>
    <td align="center">
      <img src="screenshots/08-liff-step1-select-room.png" alt="LIFF ขั้นตอนที่ 1 เลือกห้อง" width="230" /><br />
      <sub>LIFF ขั้นที่ 1 เลือกห้องและวันพัก</sub>
    </td>
    <td align="center">
      <img src="screenshots/11-liff-step3-invoice-preview.png" alt="LIFF ขั้นตอนที่ 3 สรุปยอด" width="230" /><br />
      <sub>LIFF ขั้นที่ 3 สรุปใบแจ้งยอด</sub>
    </td>
  </tr>
</table>

<details>
<summary>ดูภาพหน้าจอ LINE OA และ LINE LIFF ทั้งหมด (เพิ่มเติมอีก 8 ภาพ)</summary>

<br />

<table>
  <tr>
    <td align="center">
      <img src="screenshots/06-line-oa-push-notifications.png" alt="ข้อความ Push แจ้งเตือนสถานะ" width="230" /><br />
      <sub>Push แจ้งเตือนสถานะจอง</sub>
    </td>
    <td align="center">
      <img src="screenshots/07-line-oa-contact-reply.png" alt="ตอบกลับข้อมูลติดต่ออัตโนมัติ" width="230" /><br />
      <sub>ตอบกลับข้อมูลติดต่อ</sub>
    </td>
    <td align="center">
      <img src="screenshots/09-liff-step2-room-and-guest.png" alt="LIFF ขั้นตอนที่ 2 ข้อมูลผู้เข้าพัก" width="230" /><br />
      <sub>LIFF ขั้นที่ 2 ข้อมูลผู้เข้าพัก</sub>
    </td>
    <td align="center">
      <img src="screenshots/10-liff-step2-addons.png" alt="LIFF ขั้นตอนที่ 2 บริการเสริม" width="230" /><br />
      <sub>LIFF ขั้นที่ 2 เลือกบริการเสริม</sub>
    </td>
  </tr>
  <tr>
    <td align="center">
      <img src="screenshots/12-liff-booking-success-modal.png" alt="ป๊อปอัปยืนยันล็อกห้อง 30 นาที" width="230" /><br />
      <sub>ป๊อปอัปนับเวลาล็อกห้อง 30 นาที</sub>
    </td>
    <td align="center">
      <img src="screenshots/13-liff-my-bookings-active.png" alt="แท็บการจองที่กำลังดำเนินการ" width="230" /><br />
      <sub>แท็บกำลังดำเนินการ</sub>
    </td>
    <td align="center">
      <img src="screenshots/14-liff-my-bookings-history-rejected.png" alt="แท็บประวัติเก่าและแจ้งปฏิเสธสลิป" width="230" /><br />
      <sub>ประวัติและแจ้งปฏิเสธสลิป</sub>
    </td>
    <td align="center">
      <img src="screenshots/15-liff-checkout-happy.png" alt="สถานะเช็กเอาต์เรียบร้อย" width="230" /><br />
      <sub>สถานะเช็กเอาต์สำเร็จ</sub>
    </td>
  </tr>
</table>

</details>

### 3. ระบบหลังบ้านผู้ดูแลระบบ

หน้าจัดการโทนมืดสำหรับดูแลงานประจำวันของโรงแรมแบบครบจบในที่เดียว โดยแบ่งหน้าที่แต่ละหน้าชัดเจน:

- **แดชบอร์ดภาพรวม:** สรุปยอดจอง อัตราเข้าพัก รายได้ และแจ้งเตือนสลิปรอตรวจในหน้าเดียว
- **จัดการการจองและตรวจสลิป:** สลับดูแบบการ์ดเลขห้องหรือปฏิทิน ตรวจผลคัดกรองสลิปจาก Python (QR, OCR, กันสลิปซ้ำ) เพิ่มค่าบริการเสริมหรือค่าเสียหาย ย้ายเลขห้อง และกดเช็กเอาต์
- **วิเคราะห์ SEO และทราฟฟิก:** ดูยอดเข้าชมรายวัน แหล่งที่มา และยอดคลิกปุ่มจองผ่าน LINE พร้อมกรองช่วงวัน ส่งออก CSV และแก้ Meta SEO รายหน้าได้ทันที
- **แก้ไขหน้าแรกแบบ Visual:** คลิกแก้ข้อความไทย-อังกฤษและเปลี่ยนรูปภาพบนหน้าเว็บตัวอย่างได้โดยตรงโดยไม่ต้องแก้โค้ด
- **บริการเสริมและบัญชีรับโอน:** ตั้งค่ารายการเสริมที่เปิดขายใน `LINE LIFF` และบัญชีธนาคารปลายทางที่ระบบ Python ใช้ตรวจสลิป

<table>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/17-admin-dashboard.png" alt="หน้าแดชบอร์ดหลังบ้าน" width="100%" /><br />
      <sub><b>แดชบอร์ดภาพรวม</b> — ดู KPI รายได้ อัตราเข้าพัก และรายการรอตรวจ</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/21-admin-slip-verification.png" alt="หน้าตรวจสอบสลิปโอนเงิน" width="100%" /><br />
      <sub><b>ตรวจสลิปโอนเงิน</b> — แสดงผลคัดกรอง QR/OCR จาก Python ก่อนแอดมินอนุมัติ</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/27-admin-seo-analytics.png" alt="สถิติ SEO และการส่งออก CSV" width="100%" /><br />
      <sub><b>สถิติ SEO</b> — ติดตามยอดเข้าชม คลิก LINE แก้ Meta รายหน้า และส่งออก CSV</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/28-admin-visual-editor.png" alt="ตัวแก้ไขหน้าแรกแบบ Visual" width="100%" /><br />
      <sub><b>แก้ไขหน้าแรกแบบ Visual</b> — คลิกแก้ข้อความไทย-อังกฤษและรูปภาพบนหน้าตัวอย่างทันที</sub>
    </td>
  </tr>
</table>

<details>
<summary>ดูภาพหน้าจอหลังบ้านเพิ่มเติม (อีก 9 ภาพ)</summary>

<br />

<table>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/16-admin-login.png" alt="หน้าเข้าสู่ระบบหลังบ้าน" width="100%" /><br />
      <sub><b>หน้าเข้าสู่ระบบ</b> — แยก Guard ผู้ดูแลพร้อมจำกัดจำนวนครั้งการล็อกอิน</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/18-admin-bookings-cards.png" alt="มุมมองการ์ดเลขห้อง" width="100%" /><br />
      <sub><b>รายการจองแบบการ์ด</b> — เช็กสถานะว่าง/เข้าพักของแต่ละเลขห้องได้ทันที</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/19-admin-bookings-calendar.png" alt="มุมมองปฏิทินรายห้อง" width="100%" /><br />
      <sub><b>รายการจองแบบปฏิทิน</b> — ดูตารางวันเข้าพักรายห้องพร้อมบล็อกวันปิดซ่อม</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/20-admin-booking-modal-invoice.png" alt="หน้าต่างรายละเอียดใบจองและใบแจ้งยอด" width="100%" /><br />
      <sub><b>รายละเอียดใบจองและใบแจ้งยอด</b> — ดูยอดชำระ สถานะ และประวัติการแก้ไข</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/22-admin-modal-damage-charges.png" alt="บันทึกบริการเสริมและค่าเสียหาย" width="100%" /><br />
      <sub><b>บริการเสริมและค่าเสียหาย</b> — เพิ่มรายการค่าใช้จ่ายพร้อมแนบรูปหลักฐาน</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/23-admin-modal-move-room.png" alt="หน้าต่างย้ายเลขห้อง" width="100%" /><br />
      <sub><b>ย้ายเลขห้องพัก</b> — สลับเลขห้องให้ผู้เข้าพักพร้อมเช็กห้องว่างอัตโนมัติ</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/24-admin-checkout-complete.png" alt="บันทึกเช็กเอาต์เสร็จสิ้น" width="100%" /><br />
      <sub><b>บันทึกเช็กเอาต์</b> — ปิดใบจอง คืนห้องว่าง และส่งข้อความขอบคุณเข้า LINE</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/25-admin-addons.png" alt="จัดการแค็ตตาล็อกบริการเสริม" width="100%" /><br />
      <sub><b>จัดการบริการเสริม</b> — เพิ่ม แก้ไข และเปิดปิดการแสดงผลบน LINE LIFF</sub>
    </td>
  </tr>
  <tr>
    <td align="center" colspan="2">
      <img src="screenshots/26-admin-bank-accounts.png" alt="จัดการบัญชีรับโอน" width="50%" /><br />
      <sub><b>บัญชีธนาคารรับโอน</b> — ตั้งค่าบัญชีปลายทางสำหรับแสดงใน LIFF และตรวจสลิป</sub>
    </td>
  </tr>
</table>

</details>

---

## โครงสร้างไฟล์ในโปรเจกต์

```text
project-line-showcase/
├── app/                 # Controllers (Admin, Auth, Liff, Line), Middleware, Requests, Models, Policies, Services
├── bootstrap/           # ตั้งค่าบูตระบบและการลงทะเบียน Middleware
├── config/              # ไฟล์ตั้งค่า Laravel และบริการภายนอก (LINE, Slip Verifier, Auth, Permissions)
├── lang/                # ไฟล์ภาษาไทย-อังกฤษสำหรับหน้าเว็บ
├── public/              # Entry point, robots.txt และภาพตัวอย่างของโรงแรม
├── resources/           # Blade Layouts (landing, admin, guest), Components, Views, CSS และ JS
├── routes/              # เส้นทาง Web, Auth, LINE Webhook, LIFF API และคำสั่งตั้งเวลา
├── screenshots/         # ภาพหน้าจอ 28 ภาพ และ GIF สาธิต 2 ไฟล์
└── slip-verifier/       # บริการ Python FastAPI แยกสำหรับตรวจสลิป (QR, OCR, ตรวจภาพ)
```

<details>
<summary>ดูโครงสร้างไฟล์ทั้งหมดแบบละเอียด</summary>

```text
project-line-showcase/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── AddonController.php
│   │   │   │   ├── ArticleController.php
│   │   │   │   ├── BookingChargeController.php
│   │   │   │   ├── BookingController.php
│   │   │   │   ├── BookingPaymentController.php
│   │   │   │   ├── ContentController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── GalleryController.php
│   │   │   │   ├── LineBankAccountController.php
│   │   │   │   ├── NotificationController.php
│   │   │   │   ├── RoomController.php
│   │   │   │   ├── RoomUnitController.php
│   │   │   │   ├── SeoController.php
│   │   │   │   └── SettingController.php
│   │   │   ├── Auth/
│   │   │   │   └── LoginController.php
│   │   │   ├── Liff/
│   │   │   │   └── LiffBookingController.php
│   │   │   ├── Line/
│   │   │   │   └── WebhookController.php
│   │   │   ├── Controller.php
│   │   │   ├── LandingController.php
│   │   │   └── SeoClickController.php
│   │   ├── Middleware/
│   │   │   ├── SecurityHeaders.php
│   │   │   ├── SetLocale.php
│   │   │   ├── TrackSeoTraffic.php
│   │   │   └── VerifyLineSignature.php
│   │   └── Requests/
│   │       ├── Admin/
│   │       │   ├── ApprovePaymentRequest.php
│   │       │   ├── BaseBankAccountRequest.php
│   │       │   ├── ConfirmAdminPasswordRequest.php
│   │       │   ├── SaveAddonRequest.php
│   │       │   ├── SaveArticleRequest.php
│   │       │   ├── SaveGalleryRequest.php
│   │       │   ├── SaveRoomRequest.php
│   │       │   ├── StoreBankAccountRequest.php
│   │       │   ├── StoreBookingChargeRequest.php
│   │       │   ├── StoreBookingRequest.php
│   │       │   ├── StoreRoomBlockRequest.php
│   │       │   ├── StoreRoomUnitRequest.php
│   │       │   ├── StoreSlipRequest.php
│   │       │   ├── UpdateBankAccountRequest.php
│   │       │   ├── UpdateGeneralSettingsRequest.php
│   │       │   └── UpdateVisualSettingRequest.php
│   │       ├── Auth/
│   │       │   └── LoginRequest.php
│   │       └── Liff/
│   │           ├── StoreLiffBookingRequest.php
│   │           └── SubmitLiffSlipRequest.php
│   ├── Models/
│   │   ├── Concerns/
│   │   │   └── HasLocalizedAttributes.php
│   │   ├── Addon.php
│   │   ├── Admin.php
│   │   ├── AdminNotification.php
│   │   ├── Article.php
│   │   ├── BankAccount.php
│   │   ├── Booking.php
│   │   ├── BookingCharge.php
│   │   ├── BookingLog.php
│   │   ├── BookingPayment.php
│   │   ├── GalleryCategory.php
│   │   ├── GalleryImage.php
│   │   ├── LineNotificationLog.php
│   │   ├── LineUser.php
│   │   ├── LineWebhookEvent.php
│   │   ├── Room.php
│   │   ├── RoomBlock.php
│   │   ├── RoomUnit.php
│   │   ├── SeoDailyStat.php
│   │   ├── SeoPage.php
│   │   └── Setting.php
│   ├── Policies/
│   │   ├── BookingPaymentPolicy.php
│   │   ├── BookingPolicy.php
│   │   └── RoomPolicy.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   ├── Services/
│   │   ├── Admin/
│   │   │   ├── BankAccountService.php
│   │   │   ├── ImageUploadService.php
│   │   │   └── SettingService.php
│   │   ├── Booking/
│   │   │   ├── BookingAvailabilityService.php
│   │   │   ├── BookingPaymentService.php
│   │   │   ├── BookingReportService.php
│   │   │   ├── BookingService.php
│   │   │   ├── PrivateSlipStorageService.php
│   │   │   ├── SlipVerificationResult.php
│   │   │   └── SlipVerifierClient.php
│   │   ├── Line/
│   │   │   ├── LineBookingNotifier.php
│   │   │   ├── LineClientService.php
│   │   │   ├── LineFlexBuilder.php
│   │   │   └── LineWebhookService.php
│   │   └── Seo/
│   │       ├── SeoReport.php
│   │       └── SeoTracker.php
│   ├── Support/
│   │   ├── AssetUrl.php
│   │   └── SchemaCheck.php
│   └── View/
│       └── Components/
│           └── GuestLayout.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── permission.php
│   ├── queue.php
│   ├── services.php
│   └── session.php
├── lang/
│   ├── en/landing.php
│   └── th/landing.php
├── public/
│   ├── images/ (articles, auth, banks, banners, dining, hero, line, rooms)
│   ├── favicon.ico
│   ├── favicon.svg
│   ├── index.php
│   └── robots.txt
├── resources/
│   ├── css/
│   │   ├── animations.css
│   │   ├── app.css
│   │   ├── landing.css
│   │   └── tokens.css
│   ├── js/
│   │   ├── admin/booking-workspace.js
│   │   ├── utils/admin-ui.js
│   │   ├── utils/format.js
│   │   ├── app.js
│   │   ├── landing.js
│   │   └── liff.js
│   └── views/
│       ├── admin/ (addons, bookings, content, line, seo, settings, dashboard)
│       ├── auth/login.blade.php
│       ├── components/ (admin, landing, ui, footer, header, icon, navbar, sidebar)
│       ├── errors/404.blade.php
│       ├── landing/ (articles, rooms, contact, gallery, home, sitemap)
│       ├── layouts/ (admin, guest, landing)
│       └── liff/index.blade.php
├── routes/
│   ├── auth.php
│   ├── console.php
│   └── web.php
├── screenshots/
│   ├── 01-landing-desktop.png ... 28-admin-visual-editor.png
│   ├── demo-landing.gif
│   └── demo-liff-booking.gif
├── slip-verifier/
│   ├── app/
│   │   ├── services/
│   │   │   ├── __init__.py
│   │   │   ├── contracts.py
│   │   │   ├── image_guard.py
│   │   │   ├── ocr_parser.py
│   │   │   ├── qr_reader.py
│   │   │   ├── receiver_matcher.py
│   │   │   └── slip_verifier.py
│   │   ├── __init__.py
│   │   ├── config.py
│   │   ├── main.py
│   │   └── schemas.py
│   ├── .env.example
│   └── requirements.txt
├── .env.example
├── composer.json
├── package.json
├── tailwind.config.js
└── vite.config.js
```

</details>

---

## การทดสอบ HTTPS บนเครื่องด้วย ngrok

> **หมายเหตุ:** คำสั่งด้านล่างเป็นตัวอย่างขั้นตอนที่ใช้รันทดสอบบน **Repo พัฒนาหลัก** (Repo โชว์งานนี้เปิดเฉพาะโครงสร้างโค้ดและภาพประกอบ โดยตัดไฟล์ `database/` และ `.env` ออก)

LINE Messaging API Webhook และ `LINE LIFF` บังคับให้ปลายทางต้องเป็น HTTPS ระหว่างพัฒนาจึงใช้ `ngrok` สร้าง URL แบบ HTTPS ชี้เข้ามาที่ `127.0.0.1:8000` เพื่อทดสอบการจองและแนบสลิปบนมือถือจริงโดยไม่ต้องเช่าโฮสต์หรือโดเมนจริง

```powershell
# 1. บิลด์ไฟล์ CSS/JS ก่อนเปิดผ่าน ngrok (ไม่ควรเปิด Vite dev server ทิ้งไว้เพื่อกันปัญหา Mixed Content บน LIFF)
npm run build

# 2. รันเซิร์ฟเวอร์ Laravel บนเครื่อง
php artisan serve --host=127.0.0.1 --port=8000

# 3. รันบริการตรวจสลิป Python (ไม่บังคับ หากไม่รันระบบจะส่งเข้าคิวรอแอดมินตรวจมืออัตโนมัติ)
uvicorn app.main:app --host 127.0.0.1 --port 8001 --app-dir slip-verifier

# 4. เปิดอุโมงค์ HTTPS ด้วย ngrok
ngrok http 8000
```

นำ URL ที่ได้ไปกรอกใน LINE Developers:
- **Webhook URL:** `https://<your-ngrok-domain>/webhook/line`
- **LIFF Endpoint URL:** `https://<your-ngrok-domain>/liff`

---

## ขอบเขตระบบและแนวทางต่อยอด

ระบบนี้ออกแบบให้ประหยัดต้นทุน ใช้งานได้จริงบนเครื่องพัฒนา และวางโครงสร้างพร้อมต่อยอดขึ้น Production:

- **LINE OA แจ้งเตือนและตอบแชท:** ใช้ LINE OA ส่งแจ้งเตือนสถานะจองและสลิปแบบฟรีตามโควตา LINE และตอบแชทลูกค้าผ่าน LINE OA Manager โดยตรง ยังไม่ทำระบบแชท 2 ทางในหลังบ้าน สามารถต่อยอดเป็น Live Chat CRM หรือแจ้งเตือน Email/SMS เพิ่มได้
- **ตรวจสลิปโอนเงิน:** ใช้บริการ Python คัดกรองเบื้องต้นฟรีทั้ง QR, OCR, กันสลิปซ้ำ และเช็กบัญชีปลายทาง แล้วให้แอดมินกดอนุมัติขั้นสุดท้าย ยังไม่ต่อ API ธนาคาร, EasySlip/SlipOK หรือ Payment Gateway หักบัตรอัตโนมัติ ซึ่งเชื่อมเพิ่มได้ในอนาคต
- **สิทธิ์ผู้ใช้งานและบัญชี Admin:** มีเฉพาะเข้าและออกจากระบบสำหรับผู้ดูแลคนเดียว ตัดหน้าสมัครสมาชิก รีเซ็ตรหัสผ่าน และหน้าเปลี่ยนรหัสผ่านออก สามารถต่อยอดเป็นหลายบทบาทอย่างแม่บ้านหรือแคชเชียร์ผ่าน `spatie/laravel-permission` ได้
- **รายงานและการเงิน:** มีส่งออก CSV เฉพาะหน้าสถิติเข้าชมเว็บไซต์ SEO ส่วนหน้า Dashboard เน้นดูกราฟภาพรวม ยังไม่มีส่งออก CSV หรือปุ่มพิมพ์ใบเสร็จและใบกำกับภาษี PDF
- **ราคา โปรโมชัน และฝั่งลูกค้าหน้าเว็บ:** ลูกค้าจองผ่าน `LINE LIFF` โดยไม่ต้องสมัครบัญชีเว็บ และติดต่อโรงแรมหากต้องการย้ายวันหรือเปลี่ยนห้อง ยังไม่มีโค้ดคูปองส่วนลด ราคาแบบฤดูกาล หรือระบบรีวิวหลังเข้าพัก
- **การทำงานเบื้องหลังและการขึ้นโฮสต์จริง:** คำสั่งปลดล็อกใบจองหมดเวลา 30 นาที (`bookings:expire-holds`) เขียนเตรียมไว้แล้ว แต่ระบบทดสอบผ่าน Localhost และ `ngrok` ยังไม่ได้ตั้งโฮสต์จริง, Cron รันอัตโนมัติ 24 ชม., Queue Worker, WebSocket แทน Polling หรือ SSL และ Cache ฝั่ง Production

---

## ลิขสิทธิ์

เผยแพร่ภายใต้สัญญาอนุญาต [MIT License](LICENSE)

---

## ผู้พัฒนา

พัฒนาโดย **Apisit Boonyakait** · GitHub: [@apisitboonyakait-commits](https://github.com/apisitboonyakait-commits)
