<div align="center">

# Project-Line Showcase — LINE OA, LIFF Booking & Slip Verification System

A portfolio system built to demonstrate end-to-end **LINE Messaging API** and **LINE LIFF** workflows connected to a **Laravel 13** backoffice and a **Python FastAPI** slip verification service, using a mock boutique resort storefront (**Aurelia Cove**) to showcase real frontend-to-backend integration.

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-Blade_%2B_Alpine.js-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![LINE](https://img.shields.io/badge/LINE-OA_%26_LIFF-00C300?style=flat-square&logo=line&logoColor=white)
![Python](https://img.shields.io/badge/Python-FastAPI_%2B_OpenCV-3776AB?style=flat-square&logo=python&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-8E633A?style=flat-square)

**[English](README.md)** · **[ภาษาไทย](README.th.md)**

<br />

<img src="screenshots/demo-landing.gif" alt="Project-Line Mockup Storefront Demo" width="100%" />
<sub><i>Frontend mockup ("Aurelia Cove") synced with the Laravel backoffice and wired directly into the LINE OA & LIFF booking flow.</i></sub>

</div>

---

## Table of Contents

- [Overview & Architecture](#overview--architecture)
- [Project Walkthrough](#project-walkthrough)
- [Project Structure](#project-structure)
- [Local HTTPS Testing with ngrok](#local-https-testing-with-ngrok)
- [Scope Boundaries & Future Roadmap](#scope-boundaries--future-roadmap)
- [License](#license)

---

## Overview & Architecture

**Project-Line** demonstrates how a business website, LINE Official Account, and operations backoffice work together in one cohesive flow. The public storefront is mocked as a coastal resort (**Aurelia Cove**) so visitors can trace how room listings, pricing, visual content, and LINE booking triggers connect from the browser into `LINE LIFF`, database room locking, Python slip screening, and admin approval.

> **Showcase Repository Note:** This repository contains the application architecture, Laravel MVC + Service logic, Blade views, Python slip-verifier service, and real screenshots. Database files, test suites, `.env` secrets, and internal working notes are intentionally kept out of this public showcase.

### Tech Stack

- **Core Backend:** `PHP ^8.3`, `Laravel ^13.17`, `spatie/laravel-permission ^8.6`, `SQLite` / `MySQL`
- **Frontend:** `Blade`, `Tailwind CSS`, `Alpine.js`, `SweetAlert2`, `Vite 8`
- **LINE Integration:** LINE Messaging API Webhook (`X-Line-Signature` verification), Rich Menu, Flex Message Carousel, and a 3-step `LINE LIFF` booking flow with a 30-minute room hold
- **Slip Verification Service (`slip-verifier/`):** Separate `Python` + `FastAPI` + `OpenCV` + `Pillow` process for Mini-QR parsing, amount/receiver OCR, and duplicate detection via `SHA-256` and `pHash` with private slip storage
- **Verification (in working repo):** Verified with `PHPUnit ^12.5` feature tests, `Laravel Pint`, and `Playwright` E2E lifecycle checks

### Why This Architecture

- **Frontend (`resources/`):** Separated into three layouts — Public Storefront, Admin Backoffice, and `LINE LIFF` — backed by reusable Blade components so visual updates happen in one place without duplicating markup across pages.
- **Backend (`app/` + `routes/`):** Layered strictly as `Middleware -> FormRequest -> Controller -> Service -> Model` to keep request validation, access control, webhook verification, and booking transactions predictable and easy to extend.
- **Isolated Slip Guard (`slip-verifier/`):** Image processing, QR decoding, and OCR run in an independent Python FastAPI service over local HTTP so heavy CV libraries stay decoupled from PHP workers, with automatic fallback to manual admin review if the service is offline.

### Design System & Responsive Principles

- **Unified Design Tokens:** Synthesized visual references into shared CSS tokens (`tokens.css` using `#F5EDE2` cream, `#241D18` espresso, `#8E633A` bronze, and matched serif/sans font stacks) so the web mockup, `LINE OA` Rich Menu, Flex Messages, and `LINE LIFF` share one visual identity, while the Admin console uses a focused dark theme.
- **Multi-Context Responsive Layout:** Built mobile-first across three distinct form factors — desktop/mobile web (`375px`+), one-handed `LINE LIFF` inside the LINE app, and card/calendar views in the Admin workspace.
- **Reusable UI & Smooth Performance:** Modularized UI elements into Blade components (`landing/`, `admin/`, `ui/`) and kept CSS transitions GPU-composited (`transform` / `opacity`) with non-blocking font loading.

### Security & Concurrency Controls

- **Webhook & LIFF Auth:** Verifies `X-Line-Signature` with HMAC-SHA256 on incoming webhooks and validates `LINE LIFF` `id_token` server-side against LINE OAuth.
- **Anti Double-Booking:** Creates bookings and applies a 30-minute room-unit hold inside `DB::transaction()` with `lockForUpdate()`.
- **3-Layer Slip Guard:** Blocks duplicate slips by `image_sha256`, `image_phash`, and `trans_ref` alongside FastAPI Mini-QR and receiver account checks.
- **Private Slip Storage:** Stores slip images and damage evidence outside `public/` and serves previews only behind `auth:admin`.

<details>
<summary>Sample JSON Response from Slip Verifier (POST /verify-slip)</summary>

```json
{
  "status": "verified",
  "is_slip": true,
  "confidence": 95.0,
  "amount": 3600.0,
  "trans_ref": "DEMO-REF-0001A",
  "sender_name": "Demo Guest",
  "sender_bank": "KBANK",
  "receiver_name": "Aurelia Cove Resort",
  "receiver_account": "xxx-x-x1234-x",
  "transferred_at": "2026-12-30T07:15:00+07:00",
  "image_phash": "aabbccddeeff0011",
  "note": "Thai bank Mini-QR detected; slip amount matches due balance",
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

### System Flow

```mermaid
flowchart TD
    Guest["Guest (Web Mockup / LINE)"] --> LIFF["LINE LIFF Booking"]
    Guest --> OA["LINE OA Webhook"]
    LIFF --> Laravel["Laravel Core + DB Lock"]
    OA --> Laravel
    Laravel --> Python["Python FastAPI Slip Verifier"]
    Laravel --> LINE["LINE Push & Flex API"]
    Admin["Backoffice Admin"] --> Laravel
```

### Conceptual Data Model

High-level domain relationships only (internal table prefixes and raw column schemas are omitted).

```mermaid
erDiagram
    ROOM_TYPE ||--o{ ROOM_UNIT : "contains"
    ROOM_UNIT ||--o{ BOOKING : "assigned to"
    LINE_USER ||--o{ BOOKING : "places"
    BOOKING ||--o{ PAYMENT_SLIP : "verified by"
    BOOKING ||--o{ EXTRA_CHARGE : "billed with"
```

---

## Project Walkthrough

### 1. Public Website (Frontend Mockup — Aurelia Cove)

A bilingual (`TH` / `EN`) resort storefront mockup built to feed real content and booking traffic into the backoffice and LINE flow:

- **Storefront & Sub-pages:** Landing page, room catalog with 5-photo galleries and strike-through pricing, journal articles, atmosphere gallery, contact page, and dynamic `sitemap.xml`.
- **Backoffice-Driven Content:** Room details, prices, SEO meta tags, and landing copy/images are managed directly from the Admin Content CRUD and Visual Editor.
- **LINE Funnel Tracking:** Booking buttons route guests straight to `LINE OA` / `LINE LIFF` while logging click-through events into Admin SEO Analytics.

<img src="screenshots/01-landing-desktop.png" alt="Landing Page Desktop" width="100%" />

<details>
<summary>View Mobile Landing & Room Detail Screenshots (2 images)</summary>

<br />

<table>
  <tr>
    <td align="center" width="35%">
      <img src="screenshots/02-landing-mobile.png" alt="Landing Page Mobile" width="230" /><br />
      <sub><b>Mobile Responsive</b> — 375px layout tuned for mobile browsing</sub>
    </td>
    <td align="center" width="65%">
      <img src="screenshots/03-room-detail.png" alt="Room Detail Page" width="100%" /><br />
      <sub><b>Room Detail</b> — 5-photo gallery, amenities, and LINE booking CTA</sub>
    </td>
  </tr>
</table>

</details>

### 2. LINE OA & LINE LIFF Booking Flow

The core LINE integration connects Messaging API webhooks, dynamic Flex Messages, and a 3-step LIFF booking app directly to Laravel inventory and Python slip screening:

- **LINE OA Rich Menu & Flex Carousel:** Guests browse featured rooms directly inside LINE chat via dynamic Flex Message carousels synced from the backoffice database, plus keyword auto-replies with cooldown protection.
- **3-Step LINE LIFF Booking:** Verifies the user via server-side LINE `id_token`, checks real-time room-unit availability, adds optional add-ons, and holds the room unit for 30 minutes inside a `DB::transaction()`.
- **Slip Upload & Real-Time Alerts:** Guests upload transfer slips in LIFF; Laravel routes the file through `slip-verifier/`, updates booking status, notifies the Admin bell/badge, and sends status updates back via LINE Push.

<p align="center">
  <img src="screenshots/demo-liff-booking.gif" alt="LINE LIFF Booking Walkthrough" width="320" /><br />
  <sub><i>3-step LINE LIFF booking flow on mobile</i></sub>
</p>

<br />

<table>
  <tr>
    <td align="center">
      <img src="screenshots/04-line-oa-rich-menu.png" alt="LINE OA Rich Menu" width="230" /><br />
      <sub>LINE OA Rich Menu</sub>
    </td>
    <td align="center">
      <img src="screenshots/05-line-oa-room-carousel.png" alt="LINE OA Room Carousel" width="230" /><br />
      <sub>Flex Room Carousel</sub>
    </td>
    <td align="center">
      <img src="screenshots/08-liff-step1-select-room.png" alt="LIFF Step 1 Select Room" width="230" /><br />
      <sub>LIFF Step 1: Select Room</sub>
    </td>
    <td align="center">
      <img src="screenshots/11-liff-step3-invoice-preview.png" alt="LIFF Step 3 Invoice Preview" width="230" /><br />
      <sub>LIFF Step 3: Invoice Preview</sub>
    </td>
  </tr>
</table>

<details>
<summary>View All LINE OA & LINE LIFF Mobile Screens (8 more images)</summary>

<br />

<table>
  <tr>
    <td align="center">
      <img src="screenshots/06-line-oa-push-notifications.png" alt="LINE OA Push Notifications" width="230" /><br />
      <sub>Push Notifications</sub>
    </td>
    <td align="center">
      <img src="screenshots/07-line-oa-contact-reply.png" alt="LINE OA Contact Reply" width="230" /><br />
      <sub>Contact Auto-Reply</sub>
    </td>
    <td align="center">
      <img src="screenshots/09-liff-step2-room-and-guest.png" alt="LIFF Step 2 Room and Guest" width="230" /><br />
      <sub>LIFF Step 2: Room & Guest</sub>
    </td>
    <td align="center">
      <img src="screenshots/10-liff-step2-addons.png" alt="LIFF Step 2 Add-ons" width="230" /><br />
      <sub>LIFF Step 2: Optional Add-ons</sub>
    </td>
  </tr>
  <tr>
    <td align="center">
      <img src="screenshots/12-liff-booking-success-modal.png" alt="LIFF Booking Success Modal" width="230" /><br />
      <sub>30-Minute Hold Confirmation</sub>
    </td>
    <td align="center">
      <img src="screenshots/13-liff-my-bookings-active.png" alt="LIFF My Bookings Active" width="230" /><br />
      <sub>My Bookings — Active</sub>
    </td>
    <td align="center">
      <img src="screenshots/14-liff-my-bookings-history-rejected.png" alt="LIFF History Rejected Slip" width="230" /><br />
      <sub>History & Rejected Slip Notice</sub>
    </td>
    <td align="center">
      <img src="screenshots/15-liff-checkout-happy.png" alt="LIFF Checkout Completed" width="230" /><br />
      <sub>Checkout Completed</sub>
    </td>
  </tr>
</table>

</details>

### 3. Admin Backoffice

Dark-themed operations console designed for day-to-day hotel workflows without digging through raw database records:

- **Dashboard:** Summarizes occupancy rates, revenue KPIs, and unread booking/slip alerts on one screen.
- **Bookings & Slip Verification:** Switches between room-unit cards and calendar views, reviews Python pre-checked slips (QR, OCR, duplicate hash), adds damage or extra charges, moves room units, and completes check-out.
- **SEO Analytics:** Tracks daily traffic, referrers, and LINE booking click-throughs with date filters, CSV export, and per-page Meta SEO editing.
- **Visual Landing Editor:** Edits bilingual (`TH` / `EN`) landing copy and swaps resort images directly on a live preview without touching code.
- **Add-ons & Bank Accounts:** Manages stay add-ons and receiving bank accounts synced to both `LINE LIFF` and the Python slip receiver check.

<table>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/17-admin-dashboard.png" alt="Admin Dashboard" width="100%" /><br />
      <sub><b>Dashboard</b> — Daily KPIs, occupancy matrix, and alert queue</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/21-admin-slip-verification.png" alt="Admin Slip Verification" width="100%" /><br />
      <sub><b>Slip Verification</b> — Python QR/OCR pre-check before admin approval</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/27-admin-seo-analytics.png" alt="Admin SEO Analytics" width="100%" /><br />
      <sub><b>SEO Analytics</b> — Page traffic, LINE click tracking, Meta editor, and CSV export</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/28-admin-visual-editor.png" alt="Admin Visual Editor" width="100%" /><br />
      <sub><b>Visual Landing Editor</b> — Click-to-edit TH/EN text and images on live preview</sub>
    </td>
  </tr>
</table>

<details>
<summary>View More Admin Backoffice Screens (9 more images)</summary>

<br />

<table>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/16-admin-login.png" alt="Admin Login" width="100%" /><br />
      <sub><b>Admin Login</b> — Dedicated admin guard with rate-limited login</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/18-admin-bookings-cards.png" alt="Admin Bookings Cards" width="100%" /><br />
      <sub><b>Bookings (Cards)</b> — Real-time room-unit status across all floors</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/19-admin-bookings-calendar.png" alt="Admin Bookings Calendar" width="100%" /><br />
      <sub><b>Bookings (Calendar)</b> — Date timeline per room unit with maintenance blocks</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/20-admin-booking-modal-invoice.png" alt="Admin Booking Invoice Modal" width="100%" /><br />
      <sub><b>Booking Detail & Invoice</b> — Payment breakdown, status transitions, and history</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/22-admin-modal-damage-charges.png" alt="Admin Damage Charges Modal" width="100%" /><br />
      <sub><b>Add-ons & Damage Charges</b> — Record extra items or damage fees with evidence photos</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/23-admin-modal-move-room.png" alt="Admin Move Room Modal" width="100%" /><br />
      <sub><b>Move Room Unit</b> — Reassign guests to another available room unit safely</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="screenshots/24-admin-checkout-complete.png" alt="Admin Checkout Complete" width="100%" /><br />
      <sub><b>Checkout Completion</b> — Finalize stay and trigger thank-you LINE push</sub>
    </td>
    <td align="center" width="50%">
      <img src="screenshots/25-admin-addons.png" alt="Admin Add-ons Management" width="100%" /><br />
      <sub><b>Add-ons Catalog</b> — Manage extra services and toggle visibility in LINE LIFF</sub>
    </td>
  </tr>
  <tr>
    <td align="center" colspan="2">
      <img src="screenshots/26-admin-bank-accounts.png" alt="Admin Bank Accounts" width="50%" /><br />
      <sub><b>Bank Accounts</b> — Configure receiving accounts shown in LIFF and checked by Python</sub>
    </td>
  </tr>
</table>

</details>

---

## Project Structure

```text
project-line-showcase/
├── app/                 # Controllers (Admin, Auth, Liff, Line), Middleware, Requests, Models, Policies, Services
├── bootstrap/           # Application bootstrap & middleware registration
├── config/              # Laravel & third-party service configs (LINE, Slip Verifier, Auth, Permissions)
├── lang/                # Bilingual TH / EN landing translations
├── public/              # Public entry point, robots.txt, and mock resort imagery
├── resources/           # Blade layouts (landing, admin, guest), components, views, CSS, and JS
├── routes/              # Web, Auth, LINE Webhook, LIFF API, and Console schedules
├── screenshots/         # 28 walkthrough screenshots + 2 demo GIFs
└── slip-verifier/       # Standalone Python FastAPI slip verification service (QR, OCR, image guard)
```

<details>
<summary>View Full Directory Tree</summary>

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

## Local HTTPS Testing with ngrok

> **Note:** The commands below reflect the setup used in the **main working repository**. This showcase repository omits `database/` and `.env` so it focuses on application architecture and code structure.

LINE Messaging API Webhooks and `LINE LIFF` require an HTTPS endpoint. During local development, `ngrok` tunnels HTTPS traffic directly to `127.0.0.1:8000` so the full booking flow can be tested on a real mobile phone without renting a domain or cloud server.

```powershell
# 1. Build production assets (avoid running Vite dev server to prevent Mixed Content blocks in LIFF)
npm run build

# 2. Start Laravel locally
php artisan serve --host=127.0.0.1 --port=8000

# 3. Start the Python slip verifier (optional; Laravel falls back to manual review if stopped)
uvicorn app.main:app --host 127.0.0.1 --port 8001 --app-dir slip-verifier

# 4. Open an HTTPS tunnel
ngrok http 8000
```

Configure the generated HTTPS URL in LINE Developers:
- **Webhook URL:** `https://<your-ngrok-domain>/webhook/line`
- **LIFF Endpoint URL:** `https://<your-ngrok-domain>/liff`

---

## Scope Boundaries & Future Roadmap

This project was designed to stay low-cost, work end-to-end on localhost, and leave clear extension points for production:

- **LINE OA Notifications & Chat:** Uses LINE OA free-tier push notifications for booking and slip updates while staff reply to guests directly in LINE OA Manager. Two-way in-app live chat CRM and Email/SMS notifications are left for future expansion.
- **Slip Verification & Payments:** Uses a free local Python service to pre-screen QR, OCR, duplicate hashes, and receiving account details before admin approval. Paid bank APIs, EasySlip/SlipOK, or automated card payment gateways can be plugged in later.
- **Admin Authentication:** Scoped to single-admin login and logout without public registration, password reset, or password-change screens. Multi-role staff accounts (housekeeping, front desk, cashier) can be added via `spatie/laravel-permission`.
- **Reports & Documents:** CSV export is implemented for SEO Analytics, while the Dashboard focuses on visual KPI and occupancy charts without CSV export or printable PDF receipts/tax invoices.
- **Pricing, Promotions & Guest Self-Service:** Guests book via `LINE LIFF` without creating a website account and contact the hotel for date or room changes. Coupon codes, seasonal rate rules, and post-stay reviews are outside the current scope.
- **Background Workers & Hosting:** The `bookings:expire-holds` command for releasing 30-minute holds is implemented, but live hosting setup (24/7 Cron, Queue Workers, WebSockets replacing polling, SSL, and production caching) is deferred to deployment.

---

## License

Released under the [MIT License](LICENSE).

---

## Author

Built by **Apisit Boonyakait** · GitHub: [@apisitboonyakait-commits](https://github.com/apisitboonyakait-commits)
