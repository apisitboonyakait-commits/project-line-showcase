import { adminSwal, adminToast } from '../utils/admin-ui';
import { addDaysToIso, extractErrorMessage, getCsrfToken } from '../utils/format';

export default function bookingWorkspace(config) {
    return {
        rooms: config.rooms || [],
        addons: config.addons || [],
        detailBaseUrl: config.detailBaseUrl,
        contactPhone: config.contactPhone || 'xxx-xxx-xxxx',
        contactAddress: config.contactAddress || 'xx/xxx ถ.xxx ต.xxx อ.xxx จ.xxx',
        todayDate: config.todayDate || new Date().toISOString().slice(0, 10),
        viewMode: config.viewMode || 'table',
        boardUrl: window.location.href,
        boardLoading: false,
        boardController: null,
        detailController: null,
        createModal: false,
        createMode: 'booking',
        createError: '',
        createAddonQuantities: {},
        unitsModal: false,
        unitsError: '',
        newUnitNumber: '',
        detailModal: false,
        detailLoading: false,
        ajaxBusy: false,
        detailTab: 'invoice',
        detail: null,
        statusDraft: '0',
        manualPaymentType: 'full',
        chargeCatalogAddonId: '',
        chargeCatalogPrice: '',
        chargeCatalogQty: 1,
        damageTitle: '',
        moveDestinationUnitId: '',
        moveAllowCrossRoom: false,
        moveRecalculatePrice: false,
        slipLightboxUrl: null,
        slipPreviewUrl: null,
        slipUploadError: '',
        unitCalendarModal: false,
        unitCalendarLoading: false,
        unitCalendarError: '',
        unitCalendarData: null,
        unitCalendarPickIn: '',
        unitCalendarPickOut: '',
        unitCalendarBaseUrl: '/admin/room-units',
        createForm: {
            room_id: (config.rooms && config.rooms[0]) ? String(config.rooms[0].id) : '',
            room_unit_id: '',
            check_in_date: config.defaultCheckIn,
            check_out_date: config.defaultCheckOut,
            guests_count: 2,
            discount_amount: 0,
        },

        init() {
            if (config.openBookingId) {
                this.openBookingDetail(config.openBookingId);
            }
        },

        closeAllModals() {
            if (this.slipLightboxUrl) {
                this.slipLightboxUrl = null;
                return;
            }
            if (this.unitCalendarModal) {
                this.unitCalendarModal = false;
                return;
            }
            this.createModal = false;
            this.unitsModal = false;
            this.detailModal = false;
        },

        csrfToken() {
            return getCsrfToken();
        },

        extractErrorMessage(data, fallback = 'ดำเนินการไม่สำเร็จ') {
            return extractErrorMessage(data, fallback);
        },

        clearSlipPreview() {
            if (this.slipPreviewUrl && this.slipPreviewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.slipPreviewUrl);
            }
            this.slipPreviewUrl = null;
        },

        selectedRoom() {
            return this.rooms.find((r) => String(r.id) === String(this.createForm.room_id)) || null;
        },

        selectedRoomUnits() {
            return this.selectedRoom()?.units || [];
        },

        selectedRoomMaxGuests() {
            return Number(this.selectedRoom()?.max_guests || 2);
        },

        isDetailLocked() {
            const st = this.detail?.booking?.booking_status;
            return st === 4 || st === 3;
        },

        invoicePendingBadge() {
            const b = this.detail?.booking;
            if (!b) return 0;
            if (b.needs_refund) return 1;
            if (b.booking_status !== 4 && Number(b.remaining_amount || 0) > 0) return 1;
            return 0;
        },

        paymentsPendingBadge() {
            const b = this.detail?.booking;
            if (!b) return 0;
            const pendingSlips = (this.detail?.payments || []).filter((p) => Number(p.status) === 1).length;
            if (pendingSlips > 0) return pendingSlips;
            if (b.needs_refund) return 1;
            return 0;
        },

        chargesPendingBadge() {
            const b = this.detail?.booking;
            if (!b) return 0;
            const hasDamage = (this.detail?.charges || []).some((c) => c.category === 'damage');
            if (hasDamage && Number(b.remaining_amount || 0) > 0) return 1;
            return 0;
        },

        managePendingBadge() {
            const st = this.detail?.booking?.booking_status;
            return st === 0 ? 1 : 0;
        },

        invoiceAddonsSubtotal() {
            return (this.detail?.charges || [])
                .filter((c) => c.category === 'addon')
                .reduce((sum, c) => sum + Number(c.total_price || 0), 0);
        },

        invoiceDamagesSubtotal() {
            return (this.detail?.charges || [])
                .filter((c) => c.category !== 'addon')
                .reduce((sum, c) => sum + Number(c.total_price || 0), 0);
        },

        sourceLabel(source) {
            return {
                line: 'LINE LIFF',
                walk_in: 'Walk-in (หน้าร้าน)',
                phone: 'โทรศัพท์',
                admin: 'แอดมินคีย์เอง',
            }[source] || (source || '-');
        },

        escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        printBookingInvoice() {
            if (!this.detail?.booking) return;
            const b = this.detail.booking;
            const charges = this.detail.charges || [];
            const esc = (s) => this.escapeHtml(s);
            const fmt = (n) => Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const chargeRowsHtml = charges.map((c) => {
                const qtyText = c.nights_multiplier > 1 ? `${c.quantity} × ${c.nights_multiplier} คืน` : String(c.quantity);
                const noteHtml = c.note ? `<div class="sub">${esc(c.note)}</div>` : '';
                return `
                    <tr>
                        <td><strong>${esc(c.title)}</strong>${noteHtml}</td>
                        <td>${esc(c.category_label)}</td>
                        <td class="center">${esc(qtyText)}</td>
                        <td class="right">฿${fmt(c.unit_price)}</td>
                        <td class="right"><strong>฿${fmt(c.total_price)}</strong></td>
                    </tr>
                `;
            }).join('');

            const w = window.open('', '_blank', 'width=880,height=920');
            if (!w) {
                this.showToast('เบราว์เซอร์บล็อกหน้าต่างพิมพ์ กรุณาอนุญาต Pop-up', 'warning');
                return;
            }

            w.document.write(`<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>Invoice ${esc(b.booking_code)}</title>
<style>
    body { font-family: 'Noto Sans Thai', 'Segoe UI', sans-serif; color: #1f1b18; margin: 0; padding: 36px; background: #fff; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1.5px solid #e5e0d8; padding-bottom: 20px; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 14px; margin-bottom: 8px; }
    .logo { width: 28px; height: 28px; border-radius: 6px; background: #5b4b8a; color: #fff; display: inline-flex; align-items: center; justify-content: center; }
    h1 { margin: 0; font-size: 32px; letter-spacing: -0.02em; }
    .meta { text-align: right; font-size: 12px; color: #555; line-height: 1.7; }
    .cols { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; padding: 20px 0; border-bottom: 1px solid #e5e0d8; font-size: 12px; line-height: 1.6; }
    .lbl { font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #5b4b8a; margin-bottom: 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 12px; }
    th { background: #f4f2fb; color: #3f3466; text-align: left; padding: 10px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; }
    td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: top; }
    .sub { font-size: 11px; color: #666; margin-top: 2px; }
    .center { text-align: center; }
    .right { text-align: right; font-variant-numeric: tabular-nums; }
    .footer { display: grid; grid-template-columns: 1fr 300px; gap: 24px; margin-top: 24px; font-size: 12px; }
    .sum-row { display: flex; justify-content: space-between; padding: 5px 0; color: #444; }
    .due-box { margin-top: 10px; padding: 12px 16px; border-radius: 10px; background: #5b4b8a; color: #fff; display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: 15px; }
    @media print { body { padding: 16px; } }
</style>
</head>
<body>
    <div class="head">
        <div>
            <div class="brand"><span class="logo">A</span> Aurelia Cove Resort</div>
            <h1>Invoice</h1>
        </div>
        <div class="meta">
            <div><strong>เลขที่บิล:</strong> ${esc(b.booking_code)}</div>
            <div><strong>วันที่ออก:</strong> ${esc(b.created_at || '-')}</div>
            <div><strong>ช่องทาง:</strong> ${esc(this.sourceLabel(b.source))}</div>
        </div>
    </div>

    <div class="cols">
        <div><div class="lbl">FROM</div><strong>Aurelia Cove Resort</strong><br>${esc(this.contactAddress)}<br>โทร. ${esc(this.contactPhone)}</div>
        <div><div class="lbl">BILL TO</div><strong>${esc(b.customer_name)}</strong><br>โทร. ${esc(b.customer_phone || '-')}${b.line_user_name ? '<br>LINE: ' + esc(b.line_user_name) : ''}</div>
        <div><div class="lbl">STAY DETAILS</div><strong>ห้อง ${esc(b.room_number)} · ${esc(b.room_name)}</strong><br>${esc(b.check_in_date)} – ${esc(b.check_out_date)}<br>${esc(b.nights)} คืน · ${esc(b.guests_count)} ท่าน</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>หมวดหมู่</th>
                <th class="center">จำนวน / คืน</th>
                <th class="right">ราคา/หน่วย</th>
                <th class="right">จำนวนเงิน</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>ค่าห้องพัก: ${esc(b.room_name)}</strong><div class="sub">ห้อง ${esc(b.room_number)} · ${esc(b.check_in_date)} – ${esc(b.check_out_date)}</div></td>
                <td>ห้องพัก</td>
                <td class="center">${esc(b.nights)} คืน</td>
                <td class="right">฿${fmt(b.price_per_night_snapshot)}</td>
                <td class="right"><strong>฿${fmt(b.subtotal)}</strong></td>
            </tr>
            ${chargeRowsHtml}
        </tbody>
    </table>

    <div class="footer">
        <div>
            <div class="lbl">PAYMENT &amp; NOTES</div>
            <div>สถานะการจอง: <strong>${esc(b.booking_status_label)}</strong></div>
            <div>สถานะชำระเงิน: <strong>${esc(b.payment_status_label)}</strong></div>
            ${b.note ? `<div style="margin-top:6px;color:#555;">หมายเหตุ: ${esc(b.note)}</div>` : ''}
        </div>
        <div>
            <div class="sum-row"><span>ค่าห้องพัก (Subtotal)</span><span>฿${fmt(b.subtotal)}</span></div>
            ${this.invoiceAddonsSubtotal() > 0 ? `<div class="sum-row"><span>บริการเสริม (Add-ons)</span><span>+฿${fmt(this.invoiceAddonsSubtotal())}</span></div>` : ''}
            ${this.invoiceDamagesSubtotal() > 0 ? `<div class="sum-row"><span>ค่าเสียหาย / อื่นๆ</span><span>+฿${fmt(this.invoiceDamagesSubtotal())}</span></div>` : ''}
            ${Number(b.discount_amount || 0) > 0 ? `<div class="sum-row"><span>ส่วนลดพิเศษ</span><span>-฿${fmt(b.discount_amount)}</span></div>` : ''}
            <div class="sum-row" style="border-top:1px solid #ddd;margin-top:6px;padding-top:8px;font-weight:700;color:#111;"><span>ยอดรวมสุทธิ</span><span>฿${fmt(b.total_amount)}</span></div>
            <div class="sum-row"><span>ชำระแล้ว</span><span>-฿${fmt(b.paid_amount)}</span></div>
            <div class="due-box">
                <span>${Number(b.remaining_amount || 0) > 0 ? 'ยอดคงเหลือ' : 'ชำระครบแล้ว'}</span>
                <span>฿${fmt(b.remaining_amount)}</span>
            </div>
        </div>
    </div>
</body>
</html>`);
            w.document.close();
            w.focus();
            setTimeout(() => w.print(), 250);
        },

        isCrossRoomMove() {
            if (!this.detail?.booking || !this.moveDestinationUnitId) return false;
            const unit = (this.detail.movable_units || []).find(
                (u) => String(u.id) === String(this.moveDestinationUnitId)
            );
            return Boolean(unit && String(unit.room_id) !== String(this.detail.booking.room_id));
        },

        estimateNights() {
            if (!this.createForm.check_in_date || !this.createForm.check_out_date) return 1;
            const d1 = new Date(this.createForm.check_in_date);
            const d2 = new Date(this.createForm.check_out_date);
            const diff = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            return diff > 0 ? diff : 1;
        },

        createAddonQty(addonId) {
            return Number(this.createAddonQuantities[addonId] || 0);
        },

        adjustCreateAddon(addon, delta) {
            const cur = this.createAddonQty(addon.id);
            const max = Number(addon.max_quantity || 10);
            const next = Math.max(0, Math.min(max, cur + delta));
            this.createAddonQuantities = {
                ...this.createAddonQuantities,
                [addon.id]: next,
            };
        },

        selectedCreateAddonRows() {
            return this.addons
                .map((addon) => ({
                    addon_id: addon.id,
                    quantity: this.createAddonQty(addon.id),
                }))
                .filter((r) => r.quantity > 0);
        },

        estimateAddonsTotal() {
            const nights = this.estimateNights();
            return this.addons.reduce((sum, addon) => {
                const qty = this.createAddonQty(addon.id);
                if (qty <= 0) return sum;
                const mult = addon.charge_type === 'per_night' ? nights : 1;
                return sum + (Number(addon.price || 0) * qty * mult);
            }, 0);
        },

        estimateTotal() {
            const room = this.selectedRoom();
            const rate = room ? Number(room.price_per_night) : 0;
            const sub = rate * this.estimateNights();
            const extras = this.estimateAddonsTotal();
            return Math.max(0, sub + extras - Number(this.createForm.discount_amount || 0));
        },

        formatBaht(val) {
            return '฿' + Number(val || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        openCreateModal() {
            this.createMode = 'booking';
            this.createError = '';
            const availUnit = this.selectedRoomUnits().find((u) => Number(u.status) === 1);
            this.createForm.room_unit_id = availUnit ? String(availUnit.id) : '';
            this.createModal = true;
        },

        onCreateRoomChange() {
            const availUnit = this.selectedRoomUnits().find((u) => Number(u.status) === 1);
            this.createForm.room_unit_id = availUnit ? String(availUnit.id) : '';
            const maxG = this.selectedRoomMaxGuests();
            if (Number(this.createForm.guests_count || 1) > maxG) {
                this.createForm.guests_count = maxG;
            }
        },

        syncCreateCheckOutMin() {
            if (!this.createForm.check_in_date) return;
            if (!this.createForm.check_out_date || this.createForm.check_out_date <= this.createForm.check_in_date) {
                this.createForm.check_out_date = addDaysToIso(this.createForm.check_in_date, 1);
            }
        },

        showSwalWarning(title, text) {
            if (!window.Swal) return;
            adminSwal({
                icon: 'warning',
                title,
                text,
                confirmButtonText: 'รับทราบ',
                iconColor: '#FBBF24',
                confirmButtonColor: '#A78BFA',
                customClass: {
                    confirmButton: 'rounded-xl px-5 py-2 text-xs font-semibold text-[#0B0B0F]',
                },
            });
        },

        prefillCreate(roomId, unitId, checkInDate, checkOutDate = null) {
            this.createMode = 'booking';
            this.createError = '';
            this.createForm.room_id = String(roomId);
            this.createForm.room_unit_id = String(unitId);
            this.createForm.check_in_date = checkInDate;
            this.createForm.check_out_date = checkOutDate && checkOutDate > checkInDate
                ? checkOutDate
                : addDaysToIso(checkInDate, 1);
            this.createModal = true;
        },

        showToast(message, icon = 'success') {
            if (!window.Swal) return;
            adminToast(message, icon);
        },

        switchView(mode, url) {
            this.viewMode = mode;
            this.fetchBoardUrl(url);
        },

        fetchBoard(form) {
            const params = new URLSearchParams(new FormData(form));
            this.fetchBoardUrl(`${form.action}?${params.toString()}`);
        },

        handleBoardPagination(event) {
            const link = event.target.closest('[data-ajax-pagination] a');
            if (!link) return;
            event.preventDefault();
            this.fetchBoardUrl(link.href);
        },

        async fetchBoardUrl(url = null) {
            const targetUrl = url || this.boardUrl;
            if (this.boardController) this.boardController.abort();
            this.boardController = new AbortController();
            this.boardLoading = true;

            try {
                const res = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    signal: this.boardController.signal,
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                this.$refs.boardContainer.innerHTML = data.html;
                if (data.viewMode) this.viewMode = data.viewMode;
                this.boardUrl = targetUrl;
                window.history.replaceState({}, '', targetUrl);
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.showToast('ไม่สามารถโหลดข้อมูลบอร์ดได้ กรุณาลองใหม่อีกครั้ง', 'error');
                }
            } finally {
                this.boardLoading = false;
            }
        },

        async openBookingDetail(bookingId, silent = false) {
            if (this.detailController) this.detailController.abort();
            this.detailController = new AbortController();

            this.detailModal = true;
            if (!silent) {
                this.detailLoading = true;
                this.detailTab = 'invoice';
            }
            this.slipUploadError = '';

            try {
                const res = await fetch(`${this.detailBaseUrl}/${bookingId}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.detailController.signal,
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                this.detail = data;
                this.statusDraft = String(data.booking.booking_status);
                this.manualPaymentType = (data.booking.is_locked && data.booking.paid_amount > 0) ? 'refund' : 'full';
                this.moveDestinationUnitId = String(data.booking.room_unit_id || '');
                this.moveAllowCrossRoom = false;
                this.moveRecalculatePrice = false;
                this.chargeCatalogAddonId = '';
                this.chargeCatalogPrice = '';
                this.chargeCatalogQty = 1;
                this.damageTitle = '';
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.showToast('ไม่สามารถโหลดรายละเอียดใบจองได้', 'error');
                    if (!silent) this.detailModal = false;
                }
            } finally {
                this.detailLoading = false;
            }
        },

        async sendModalAjax(form, extraBody = null) {
            if (this.ajaxBusy || !form) return null;
            this.ajaxBusy = true;

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: extraBody || new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(this.extractErrorMessage(data), 'error');
                    return null;
                }

                this.showToast(data.message || 'บันทึกข้อมูลเรียบร้อยแล้ว', data.warning ? 'warning' : 'success');

                const bookingId = this.detail?.booking?.id;
                if (bookingId) {
                    await Promise.all([
                        this.openBookingDetail(bookingId, true),
                        this.fetchBoardUrl(this.boardUrl),
                    ]);
                }

                return data;
            } catch (e) {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
                return null;
            } finally {
                this.ajaxBusy = false;
            }
        },

        async submitAjaxForm(event) {
            const form = event.target;
            const action = String(form?.action || '');
            const res = await this.sendModalAjax(form);
            if (res) {
                form.reset();
                if (action.includes('/payments/')) {
                    this.clearSlipPreview();
                }
                if (action.includes('/charges')) {
                    this.chargeCatalogAddonId = '';
                    this.chargeCatalogPrice = '';
                    this.chargeCatalogQty = 1;
                    this.damageTitle = '';
                }
                this.$nextTick(() => {
                    if (this.detail?.booking) {
                        this.statusDraft = String(this.detail.booking.booking_status);
                        this.manualPaymentType = (this.detail.booking.is_locked && this.detail.booking.paid_amount > 0) ? 'refund' : 'full';
                        this.moveDestinationUnitId = String(this.detail.booking.room_unit_id || '');
                        this.moveAllowCrossRoom = false;
                        this.moveRecalculatePrice = false;
                    }
                });
            }
        },

        onSelectCatalogAddon() {
            const addon = (this.detail?.addons_catalog || []).find(
                (a) => String(a.id) === String(this.chargeCatalogAddonId)
            );
            this.chargeCatalogPrice = addon ? String(Number(addon.price)) : '';
        },

        async submitStatusForm(event) {
            const form = event.target;
            const remaining = Number(this.detail?.booking?.remaining_amount || 0);
            if (String(this.statusDraft) === '3' && remaining > 0) {
                const resConfirm = await window.Swal.fire({
                    title: `ยังมียอดค้างชำระ ${this.formatBaht(remaining)}`,
                    text: 'ยืนยันเช็กเอาต์ทั้งที่ยังมียอดค้างชำระ หรือกลับไปรับเงิน / ลงค่าเสียหายก่อน?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ยืนยันเช็กเอาต์เลย',
                    cancelButtonText: 'กลับไปตรวจสอบบิล',
                    reverseButtons: true,
                    background: '#13131A',
                    color: '#F4F4F6',
                    iconColor: '#FBBF24',
                    confirmButtonColor: '#7C3AED',
                    cancelButtonColor: '#252534',
                    customClass: {
                        popup: 'border border-white/10 rounded-2xl shadow-2xl',
                        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                        cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                    },
                });
                if (!resConfirm.isConfirmed) return;
            }
            await this.submitAjaxForm(event);
        },

        async removeChargeAjax(charge) {
            const resConfirm = await window.Swal.fire({
                title: `ลบรายการ "${charge.title}"?`,
                text: `ระบบจะหักยอด ${this.formatBaht(charge.total_price)} ออกจากใบแจ้งยอดและคำนวณยอดคงเหลือใหม่ทันที`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันลบ',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                background: '#13131A',
                color: '#F4F4F6',
                iconColor: '#FB7185',
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#252534',
                customClass: {
                    popup: 'border border-white/10 rounded-2xl shadow-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                },
            });
            if (!resConfirm.isConfirmed || this.ajaxBusy) return;

            this.ajaxBusy = true;
            try {
                const res = await fetch(charge.remove_url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(this.extractErrorMessage(data), 'error');
                    return;
                }
                this.showToast(data.message || 'ลบรายการเรียบร้อยแล้ว', 'success');
                const bookingId = this.detail?.booking?.id;
                if (bookingId) {
                    await Promise.all([
                        this.openBookingDetail(bookingId, true),
                        this.fetchBoardUrl(this.boardUrl),
                    ]);
                }
            } catch {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            } finally {
                this.ajaxBusy = false;
            }
        },

        async submitCreateOrBlockAjax(event) {
            if (this.ajaxBusy) return;
            const form = event.target;

            if (!this.createForm.room_unit_id) {
                const hasAnyUnit = this.selectedRoomUnits().some((u) => Number(u.status) === 1);
                const title = hasAnyUnit ? 'กรุณาเลือกเลขห้อง' : 'ไม่มีเลขห้องที่เปิดให้บริการ';
                const msg = hasAnyUnit
                    ? 'กรุณาเลือกหมายเลขห้องพักที่ต้องการจอง (หรือกด "เช็กห้องพัก" เพื่อดูวันว่าง)'
                    : 'ประเภทห้องนี้ยังไม่มีเลขห้องว่างหรือกำลังปิดซ่อมทั้งหมด ไม่สามารถจองได้';
                this.createError = msg;
                this.showSwalWarning(title, msg);
                return;
            }

            this.ajaxBusy = true;
            this.createError = '';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    const errMsg = this.extractErrorMessage(data, 'ไม่สามารถบันทึกได้ กรุณาตรวจสอบข้อมูล');
                    this.createError = errMsg;
                    this.showSwalWarning(
                        this.createMode === 'block' ? 'ไม่สามารถบล็อกวันได้' : 'ไม่สามารถสร้างใบจองได้',
                        errMsg
                    );
                    return;
                }

                this.createModal = false;
                form.reset();
                this.createForm.check_in_date = config.defaultCheckIn;
                this.createForm.check_out_date = config.defaultCheckOut;
                this.createForm.guests_count = 2;
                this.createForm.discount_amount = 0;
                this.createAddonQuantities = {};
                const availUnit = this.selectedRoomUnits().find((u) => Number(u.status) === 1);
                this.createForm.room_unit_id = availUnit ? String(availUnit.id) : '';

                this.showToast(data.message || 'บันทึกข้อมูลเรียบร้อยแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
                if (data.booking_id) {
                    await this.openBookingDetail(data.booking_id);
                }
            } catch (e) {
                this.createError = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                this.showSwalWarning('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', this.createError);
            } finally {
                this.ajaxBusy = false;
            }
        },

        async destroyBlockAjax(event) {
            const form = event.target;
            const result = await window.Swal.fire({
                title: 'ยกเลิกการบล็อกวันปิดซ่อมนี้?',
                text: 'ห้องจะกลับมาเปิดรับการจองในช่วงวันที่นี้อีกครั้ง',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ปลดล็อก',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                background: '#13131A',
                color: '#F4F4F6',
                iconColor: '#FB7185',
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#252534',
                customClass: {
                    popup: 'border border-white/10 rounded-2xl shadow-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                },
            });
            if (!result.isConfirmed) return;

            this.ajaxBusy = true;
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(this.extractErrorMessage(data), 'error');
                    return;
                }
                this.showToast(data.message || 'ปลดล็อกเรียบร้อยแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
            } catch (e) {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            } finally {
                this.ajaxBusy = false;
            }
        },

        async submitRoomUnitAddAjax(event) {
            if (this.ajaxBusy) return;
            const form = event.target;
            this.ajaxBusy = true;
            this.unitsError = '';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.unitsError = this.extractErrorMessage(data, 'เพิ่มเลขห้องไม่สำเร็จ');
                    return;
                }

                if (data.unit) {
                    const room = this.rooms.find((r) => String(r.id) === String(data.unit.room_id));
                    if (room) {
                        room.units.push(data.unit);
                        room.units.sort((a, b) => String(a.room_number).localeCompare(String(b.room_number)));
                    }
                }
                this.newUnitNumber = '';
                this.showToast(data.message || 'เพิ่มเลขห้องเรียบร้อยแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
            } catch (e) {
                this.unitsError = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
            } finally {
                this.ajaxBusy = false;
            }
        },

        async toggleRoomUnitAjax(event, roomId, unitId) {
            if (this.ajaxBusy) return;
            const form = event.target;
            this.ajaxBusy = true;
            this.unitsError = '';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.unitsError = this.extractErrorMessage(data, 'เปลี่ยนสถานะไม่สำเร็จ');
                    this.showToast(this.unitsError, 'error');
                    return;
                }

                const room = this.rooms.find((r) => String(r.id) === String(roomId));
                const unit = room?.units?.find((u) => String(u.id) === String(unitId));
                if (unit) unit.status = Number(data.status);

                this.showToast(data.message || 'อัปเดตสถานะห้องเรียบร้อยแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
            } catch (e) {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            } finally {
                this.ajaxBusy = false;
            }
        },

        async deleteRoomUnitAjax(event, roomId, unitId, roomNumber) {
            if (this.ajaxBusy) return;
            const form = event.target;
            const result = await window.Swal.fire({
                title: `ยืนยันเอาเลขห้อง ${roomNumber} ออก?`,
                text: 'หากห้องนี้มีประวัติการจองผูกอยู่ ระบบจะไม่ลบออกเพื่อป้องกันข้อมูลสูญหาย',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'เอาเลขห้องออก',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                background: '#13131A',
                color: '#F4F4F6',
                iconColor: '#FB7185',
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#252534',
                customClass: {
                    popup: 'border border-white/10 rounded-2xl shadow-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                },
            });
            if (!result.isConfirmed) return;

            this.ajaxBusy = true;
            this.unitsError = '';
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.unitsError = this.extractErrorMessage(data, 'ลบเลขห้องไม่สำเร็จ');
                    this.showToast(this.unitsError, 'error');
                    return;
                }

                const room = this.rooms.find((r) => String(r.id) === String(roomId));
                if (room) {
                    room.units = room.units.filter((u) => String(u.id) !== String(unitId));
                }

                this.showToast(data.message || 'ลบเลขห้องเรียบร้อยแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
            } catch (e) {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            } finally {
                this.ajaxBusy = false;
            }
        },

        async approveSlipAjax(event) {
            const form = event.target;
            const amountVal = form.querySelector('input[name="amount"]')?.value || '0';
            const formatted = Number(amountVal).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const result = await window.Swal.fire({
                title: `ยืนยันอนุมัติยอด ฿${formatted}?`,
                text: 'เมื่ออนุมัติแล้ว ระบบจะบันทึกเป็นรายได้จริงในใบจองทันที',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'อนุมัติยอดนี้',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                background: '#13131A',
                color: '#F4F4F6',
                iconColor: '#34D399',
                confirmButtonColor: '#10B981',
                cancelButtonColor: '#252534',
                customClass: {
                    popup: 'border border-white/10 rounded-2xl shadow-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold text-[#0B0B0F]',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                },
            });

            if (result.isConfirmed) {
                await this.sendModalAjax(form);
            }
        },

        async rejectSlipAjax(event) {
            const form = event.target;
            const inputEl = form.querySelector('input[name="reject_reason"]');
            let reason = (inputEl?.value || '').trim();

            if (reason === '') {
                const res = await window.Swal.fire({
                    title: 'ปฏิเสธสลิปนี้?',
                    input: 'text',
                    inputPlaceholder: 'ระบุเหตุผล (เช่น สลิปปลอม / ยอดไม่เข้าบัญชี)',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ปฏิเสธสลิป',
                    cancelButtonText: 'ยกเลิก',
                    reverseButtons: true,
                    background: '#13131A',
                    color: '#F4F4F6',
                    iconColor: '#FB7185',
                    confirmButtonColor: '#E11D48',
                    cancelButtonColor: '#252534',
                    customClass: {
                        popup: 'border border-white/10 rounded-2xl shadow-2xl',
                        input: 'bg-[#0E0E13] border border-white/15 rounded-xl text-sm text-white',
                        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                        cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                    },
                    inputValidator: (v) => (!v || !v.trim()) ? 'กรุณาระบุเหตุผลการปฏิเสธสลิป' : null,
                });
                if (!res.isConfirmed) return;
                reason = res.value.trim();
            } else {
                const res = await window.Swal.fire({
                    title: 'ยืนยันปฏิเสธสลิปนี้?',
                    text: `เหตุผล: ${reason}`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ปฏิเสธสลิป',
                    cancelButtonText: 'ยกเลิก',
                    reverseButtons: true,
                    background: '#13131A',
                    color: '#F4F4F6',
                    iconColor: '#FB7185',
                    confirmButtonColor: '#E11D48',
                    cancelButtonColor: '#252534',
                    customClass: {
                        popup: 'border border-white/10 rounded-2xl shadow-2xl',
                        confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                        cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                    },
                });
                if (!res.isConfirmed) return;
            }

            if (inputEl) inputEl.value = reason;
            await this.sendModalAjax(form);
        },

        validateSlipInput(event) {
            this.slipUploadError = '';
            this.clearSlipPreview();
            const file = event.target.files?.[0];
            if (!file) return true;
            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                this.slipUploadError = 'อนุญาตเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP เท่านั้น (ไม่รับ GIF หรือไฟล์อื่น)';
                event.target.value = '';
                return false;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.slipUploadError = 'ไฟล์สลิปต้องมีขนาดไม่เกิน 5MB';
                event.target.value = '';
                return false;
            }
            this.slipPreviewUrl = URL.createObjectURL(file);
            return true;
        },

        async toggleUnitFromCard(toggleUrl, roomNumber, currentStatus) {
            const toMaintenance = Number(currentStatus) === 1;
            const resSwal = await window.Swal.fire({
                title: toMaintenance ? `ตั้งห้อง ${roomNumber} เป็นปิดซ่อม?` : `เปิดใช้งานห้อง ${roomNumber} อีกครั้ง?`,
                text: toMaintenance ? 'ห้องนี้จะถูกซ่อนไม่ให้รับจองใหม่จนกว่าจะเปิดใช้งาน' : 'ห้องนี้จะกลับมาพร้อมรับจองทันที',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: toMaintenance ? 'ยืนยันปิดซ่อม' : 'ยืนยันเปิดใช้',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                background: '#13131A',
                color: '#F4F4F6',
                confirmButtonColor: toMaintenance ? '#E11D48' : '#10B981',
                cancelButtonColor: '#252534',
                customClass: {
                    popup: 'border border-white/10 rounded-2xl shadow-2xl',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-medium text-white',
                },
            });
            if (!resSwal.isConfirmed) return;

            this.ajaxBusy = true;
            try {
                const res = await fetch(toggleUrl, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken(),
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(this.extractErrorMessage(data, 'เปลี่ยนสถานะห้องไม่สำเร็จ'), 'error');
                    return;
                }
                this.showToast(data.message || 'อัปเดตสถานะห้องแล้ว', 'success');
                await this.fetchBoardUrl(this.boardUrl);
            } catch (e) {
                this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            } finally {
                this.ajaxBusy = false;
            }
        },

        unitCalendarSiblingUnits() {
            if (!this.unitCalendarData?.room_id) return [];
            const room = this.rooms.find((r) => String(r.id) === String(this.unitCalendarData.room_id));
            return room?.units || [];
        },

        openCreateUnitCalendar() {
            const units = this.selectedRoomUnits();
            const chosenId = this.createForm.room_unit_id
                || (units.find((u) => Number(u.status) === 1)?.id)
                || (units[0]?.id);
            if (!chosenId) {
                this.showToast('ประเภทห้องนี้ยังไม่มีเลขห้อง กดจัดการเลขห้องเพื่อเพิ่มก่อน', 'warning');
                return;
            }
            const month = (this.createForm.check_in_date || this.todayDate).slice(0, 7);
            this.openUnitCalendar(chosenId, month);
        },

        async openUnitCalendar(unitId, month = null) {
            this.unitCalendarModal = true;
            this.unitCalendarError = '';
            this.unitCalendarPickIn = '';
            this.unitCalendarPickOut = '';
            await this.loadUnitCalendar(unitId, month || this.todayDate.slice(0, 7));
        },

        async loadUnitCalendar(unitId, month = null) {
            this.unitCalendarLoading = true;
            this.unitCalendarError = '';
            try {
                const q = month ? `?month=${encodeURIComponent(month)}` : '';
                const res = await fetch(`${this.unitCalendarBaseUrl}/${unitId}/calendar${q}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                this.unitCalendarData = await res.json();
            } catch (e) {
                this.unitCalendarError = 'โหลดปฏิทินห้องไม่สำเร็จ กรุณาลองใหม่';
            } finally {
                this.unitCalendarLoading = false;
            }
        },

        onCalendarDayClick(day) {
            this.unitCalendarError = '';
            if (day.state === 'booked' && day.booking_id) {
                this.unitCalendarModal = false;
                this.openBookingDetail(day.booking_id);
                return;
            }
            if (day.is_past) {
                this.unitCalendarError = 'ไม่สามารถเลือกวันที่ผ่านมาแล้วได้';
                return;
            }
            if (day.state !== 'available') {
                this.unitCalendarError = `วันที่ ${day.day} ไม่ว่าง (${day.label})`;
                return;
            }

            if (!this.unitCalendarPickIn || (this.unitCalendarPickIn && this.unitCalendarPickOut)) {
                this.unitCalendarPickIn = day.date;
                this.unitCalendarPickOut = '';
                return;
            }

            if (day.date <= this.unitCalendarPickIn) {
                this.unitCalendarPickIn = day.date;
                this.unitCalendarPickOut = '';
                return;
            }

            // ตรวจว่าช่วง [PickIn, day.date) ไม่มีวันแดงคั่นกลาง
            const daysList = this.unitCalendarData?.days || [];
            const hasConflict = daysList.some(
                (item) => item.date >= this.unitCalendarPickIn && item.date < day.date && item.state !== 'available'
            );
            if (hasConflict) {
                this.unitCalendarError = 'ไม่สามารถเลือกคร่อมวันที่มีการจองหรือปิดซ่อมคั่นกลางได้ (กรุณาเลือกใหม่)';
                this.unitCalendarPickIn = day.date;
                this.unitCalendarPickOut = '';
                return;
            }

            this.unitCalendarPickOut = day.date;
        },

        calendarDayClass(day) {
            if (this.unitCalendarPickIn && day.date === this.unitCalendarPickIn) {
                return 'bg-[#A78BFA] text-[#0B0B0F] border-[#DDD6FE] ring-2 ring-[#A78BFA]/50';
            }
            if (this.unitCalendarPickOut && day.date === this.unitCalendarPickOut) {
                return 'bg-[#8B5CF6] text-white border-[#DDD6FE] ring-2 ring-[#A78BFA]/50';
            }
            if (this.unitCalendarPickIn && this.unitCalendarPickOut && day.date > this.unitCalendarPickIn && day.date < this.unitCalendarPickOut) {
                return 'bg-[#A78BFA]/25 text-[#EDE9FE] border-[#A78BFA]/60';
            }
            if (day.is_past && day.state !== 'booked') {
                return 'bg-white/[0.02] border-white/[0.04] text-[#5E5E6E] opacity-40 cursor-not-allowed';
            }
            if (day.state === 'available') {
                return 'bg-emerald-500/15 border-emerald-500/35 text-emerald-200 hover:bg-emerald-500/25';
            }
            if (day.state === 'booked') {
                return 'bg-rose-500/20 border-rose-500/40 text-rose-200 hover:bg-rose-500/30';
            }
            return 'bg-zinc-600/25 border-white/15 text-zinc-400 cursor-not-allowed';
        },

        applyUnitCalendarBooking() {
            if (!this.unitCalendarData || !this.unitCalendarPickIn || !this.unitCalendarPickOut) return;
            this.prefillCreate(
                this.unitCalendarData.room_id,
                this.unitCalendarData.unit_id,
                this.unitCalendarPickIn,
                this.unitCalendarPickOut
            );
            this.unitCalendarModal = false;
        },
    };
}
