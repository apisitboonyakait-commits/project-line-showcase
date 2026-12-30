import { addDaysToIso, extractErrorMessage, getCsrfToken } from './utils/format';

const warmSwal = (options) => {
    if (!window.Swal) {
        return Promise.resolve({ isConfirmed: false });
    }

    return window.Swal.fire({
        background: '#FBF8F3',
        color: '#241D18',
        confirmButtonColor: '#8E633A',
        cancelButtonColor: '#E4D9CA',
        customClass: {
            popup: 'border border-[#E4D9CA] rounded-2xl shadow-xl font-sans',
            confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-medium text-white',
            cancelButton: 'rounded-xl px-5 py-2.5 text-sm font-medium text-[#241D18]',
        },
        ...options,
    });
};

const compressSlipImageIfNeeded = async (file) => {
    const maxBytes = 1.5 * 1024 * 1024;
    const maxDimension = 1600;

    if (!file || !file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const needsResize = bitmap.width > maxDimension || bitmap.height > maxDimension;

        if (file.size <= maxBytes && !needsResize) {
            bitmap.close();
            return file;
        }

        const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
        const targetWidth = Math.max(1, Math.round(bitmap.width * scale));
        const targetHeight = Math.max(1, Math.round(bitmap.height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = targetWidth;
        canvas.height = targetHeight;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            bitmap.close();
            return file;
        }

        ctx.drawImage(bitmap, 0, 0, targetWidth, targetHeight);
        bitmap.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86));
        if (!blob) {
            return file;
        }

        const baseName = file.name.replace(/\.[^.]+$/, '') || 'slip';
        return new File([blob], `${baseName}.jpg`, { type: 'image/jpeg' });
    } catch {
        return file;
    }
};

export default function liffApp(config) {
    return {
        config,
        tab: config.initialTab || 'book',
        bookingStep: 'rooms',
        liffReady: false,
        needsLogin: false,
        authError: '',
        idToken: '',

        loadingAvailability: false,
        loadingSession: true,
        submittingBooking: false,
        uploadingBookingId: null,
        cancellingBookingId: null,
        evidenceLoading: false,
        evidenceLightboxUrl: '',

        today: config.today,
        checkInDate: config.today,
        checkOutDate: config.tomorrow,
        guestsCount: 2,
        nights: 1,

        rooms: [],
        addons: [],
        selectedAddonQty: {},
        selectedRoom: null,
        desiredRoomSlug: config.initialRoomSlug || '',

        profile: {
            display_name: '',
            picture_url: '',
            full_name: '',
            phone: '',
            is_following: true,
        },
        customerName: '',
        customerPhone: '',

        bankAccounts: [],
        bookings: [],
        bookingFilter: 'active',
        copiedAccountId: null,
        pendingSlipBookingId: null,

        nowMs: Date.now(),
        countdownTimer: null,
        expiryRefreshTriggered: false,

        get minCheckOutDate() {
            return addDaysToIso(this.checkInDate || this.today, 1);
        },

        get activePendingCount() {
            return this.bookings.filter((b) => Number(b.booking_status) === 0).length;
        },

        get activeBookings() {
            return this.bookings.filter((b) => [0, 1, 2].includes(Number(b.booking_status)));
        },

        get pastBookings() {
            return this.bookings.filter((b) => [3, 4].includes(Number(b.booking_status)));
        },

        get filteredBookings() {
            return this.bookingFilter === 'history' ? this.pastBookings : this.activeBookings;
        },

        get roomSubtotal() {
            if (!this.selectedRoom) {
                return 0;
            }
            return Number(this.selectedRoom.price_per_night || 0) * Math.max(1, Number(this.nights || 1));
        },

        get addonsTotal() {
            return this.selectedAddonRows().reduce((sum, item) => sum + item.line_total, 0);
        },

        get estimatedTotal() {
            return this.roomSubtotal + this.addonsTotal;
        },

        async init() {
            this.lockMobileZoom();
            this.applyDeepLinkState();

            if (this.countdownTimer) {
                clearInterval(this.countdownTimer);
            }
            this.countdownTimer = setInterval(() => {
                this.nowMs = Date.now();
            }, 1000);

            await Promise.all([
                this.fetchAvailability(),
                this.initLineLiff(),
            ]);
        },

        destroy() {
            if (this.countdownTimer) {
                clearInterval(this.countdownTimer);
                this.countdownTimer = null;
            }
            this.closeEvidenceLightbox();
        },

        lockMobileZoom() {
            document.addEventListener('gesturestart', (e) => e.preventDefault(), { passive: false });
            document.addEventListener('touchstart', (e) => {
                if (e.touches && e.touches.length > 1) {
                    e.preventDefault();
                }
            }, { passive: false });
        },

        applyDeepLinkState() {
            const params = new URLSearchParams(window.location.search);
            const stateParam = params.get('liff.state');
            if (stateParam) {
                const nested = new URLSearchParams(stateParam.startsWith('?') ? stateParam.slice(1) : stateParam);
                const nestedRoom = nested.get('room');
                const nestedTab = nested.get('tab');
                if (nestedRoom && !this.desiredRoomSlug) {
                    this.desiredRoomSlug = nestedRoom;
                }
                if (nestedTab && ['bookings', 'my-bookings', 'slips'].includes(nestedTab.toLowerCase())) {
                    this.tab = 'bookings';
                }
            }
        },

        async initLineLiff() {
            const liffId = (this.config.liffId || '').trim();
            if (!liffId) {
                this.loadingSession = false;
                this.authError = 'ยังไม่ได้ตั้งค่ารหัสเชื่อมต่อ LINE กรุณาติดต่อเจ้าหน้าที่';
                return;
            }

            if (typeof window.liff === 'undefined') {
                this.loadingSession = false;
                this.authError = 'ไม่สามารถโหลดระบบ LINE ได้ กรุณาตรวจสอบอินเทอร์เน็ตแล้วเปิดใหม่อีกครั้ง';
                return;
            }

            try {
                await window.liff.init({ liffId });
                this.liffReady = true;

                if (!window.liff.isLoggedIn()) {
                    this.needsLogin = true;
                    this.loadingSession = false;
                    return;
                }

                const token = window.liff.getIDToken();
                if (!token) {
                    window.liff.logout();
                    this.needsLogin = true;
                    this.loadingSession = false;
                    return;
                }

                this.idToken = token;
                await this.refreshSession();
            } catch {
                this.loadingSession = false;
                this.authError = 'ไม่สามารถเชื่อมต่อ LINE LIFF ได้ กรุณาปิดแล้วเปิดหน้านี้ใหม่อีกครั้ง';
            }
        },

        loginWithLine() {
            if (window.liff && this.liffReady) {
                window.liff.login({ redirectUri: window.location.href });
            }
        },

        csrfHeader() {
            return {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            };
        },

        async ensureLineLogin(text) {
            if (this.idToken) {
                return true;
            }

            const result = await warmSwal({
                icon: 'info',
                title: 'กรุณาเข้าสู่ระบบ LINE',
                text,
                confirmButtonText: 'เข้าสู่ระบบ LINE',
            });
            if (result.isConfirmed) {
                this.loginWithLine();
            }

            return false;
        },

        async refreshSession() {
            if (!this.idToken) {
                this.loadingSession = false;
                return;
            }

            this.loadingSession = true;
            try {
                const res = await fetch(this.config.routes.session, {
                    method: 'POST',
                    headers: {
                        ...this.csrfHeader(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id_token: this.idToken }),
                });

                if (res.status === 401) {
                    this.needsLogin = true;
                    this.idToken = '';
                    this.loadingSession = false;
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'โหลดข้อมูลไม่สำเร็จ');
                }

                this.profile = data.profile || this.profile;
                this.bankAccounts = Array.isArray(data.bank_accounts) ? data.bank_accounts : [];
                this.bookings = Array.isArray(data.bookings) ? data.bookings : [];
                if (this.bookingFilter === 'active' && this.activeBookings.length === 0 && this.pastBookings.length > 0) {
                    this.bookingFilter = 'history';
                }
                this.expiryRefreshTriggered = false;

                if (!this.customerName) {
                    this.customerName = this.profile.full_name || this.profile.display_name || '';
                }
                if (!this.customerPhone && this.profile.phone) {
                    this.customerPhone = this.profile.phone;
                }
            } catch (err) {
                this.authError = err.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูลการจอง';
            } finally {
                this.loadingSession = false;
            }
        },

        onDatesChanged() {
            if (this.checkInDate < this.today) {
                this.checkInDate = this.today;
            }
            if (this.checkOutDate <= this.checkInDate) {
                this.checkOutDate = addDaysToIso(this.checkInDate, 1);
            }
            if (this.bookingStep === 'invoice') {
                this.bookingStep = 'detail';
            }
            this.fetchAvailability();
        },

        adjustGuests(delta) {
            const next = Math.max(1, Math.min(20, Number(this.guestsCount) + delta));
            if (next !== this.guestsCount) {
                this.guestsCount = next;
                if (this.bookingStep === 'invoice') {
                    this.bookingStep = 'detail';
                }
                this.fetchAvailability();
            }
        },

        addonQty(addonId) {
            return Number(this.selectedAddonQty[addonId] || 0);
        },

        adjustAddon(addon, delta) {
            const current = this.addonQty(addon.id);
            const max = Number(addon.max_quantity || 10);
            const next = Math.max(0, Math.min(max, current + delta));
            this.selectedAddonQty = {
                ...this.selectedAddonQty,
                [addon.id]: next,
            };
        },

        addonUnitTotal(addon) {
            const mult = addon.charge_type === 'per_night' ? Math.max(1, Number(this.nights || 1)) : 1;
            return Number(addon.price || 0) * mult;
        },

        selectedAddonRows() {
            const nightsCount = Math.max(1, Number(this.nights || 1));
            return this.addons
                .map((addon) => {
                    const qty = this.addonQty(addon.id);
                    if (qty <= 0) {
                        return null;
                    }
                    const mult = addon.charge_type === 'per_night' ? nightsCount : 1;
                    const price = Number(addon.price || 0);
                    return {
                        addon_id: addon.id,
                        name: addon.name,
                        icon: addon.icon || 'tag',
                        price,
                        charge_type: addon.charge_type,
                        charge_type_label: addon.charge_type_label,
                        quantity: qty,
                        nights_multiplier: mult,
                        line_total: price * qty * mult,
                    };
                })
                .filter(Boolean);
        },

        async fetchAvailability() {
            this.loadingAvailability = true;
            try {
                const params = new URLSearchParams({
                    check_in_date: this.checkInDate,
                    check_out_date: this.checkOutDate,
                    guests_count: String(this.guestsCount),
                });

                const res = await fetch(`${this.config.routes.availability}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();

                if (!res.ok) {
                    await warmSwal({ icon: 'warning', title: 'ตรวจสอบวันที่', text: data.message || 'วันที่ไม่ถูกต้อง' });
                    return;
                }

                this.nights = data.nights || 1;
                this.rooms = Array.isArray(data.rooms) ? data.rooms : [];
                this.addons = Array.isArray(data.addons) ? data.addons : [];

                if (this.selectedRoom) {
                    const updated = this.rooms.find((r) => r.id === this.selectedRoom.id);
                    if (updated && updated.bookable) {
                        this.selectedRoom = updated;
                    } else {
                        this.selectedRoom = null;
                        this.bookingStep = 'rooms';
                    }
                }

                if (!this.selectedRoom && this.desiredRoomSlug) {
                    const target = this.rooms.find((r) => r.slug === this.desiredRoomSlug);
                    if (target && target.bookable) {
                        this.selectedRoom = target;
                        this.bookingStep = 'detail';
                    }
                    this.desiredRoomSlug = '';
                }
            } finally {
                this.loadingAvailability = false;
            }
        },

        selectRoom(room) {
            if (!room.bookable) {
                return;
            }
            if (this.selectedRoom?.id !== room.id) {
                this.selectedAddonQty = {};
            }
            this.selectedRoom = room;
            this.setBookingStep('detail');
        },

        backToRoomList() {
            this.setBookingStep('rooms');
        },

        setBookingStep(step) {
            this.bookingStep = step;
            this.scrollToTop();
        },

        switchTab(nextTab) {
            this.tab = nextTab;
            this.scrollToTop();
        },

        scrollToTop() {
            const reset = () => {
                window.scrollTo(0, 0);
                document.documentElement.scrollTop = 0;
                document.body.scrollTop = 0;
            };
            this.$nextTick(() => {
                reset();
                requestAnimationFrame(reset);
                setTimeout(reset, 60);
            });
        },

        async goToInvoicePreview() {
            if (!this.selectedRoom) {
                return;
            }
            if (!this.customerName.trim() || !this.customerPhone.trim()) {
                await warmSwal({
                    icon: 'warning',
                    title: 'กรอกข้อมูลให้ครบ',
                    text: 'กรุณากรอกชื่อ–สกุลและเบอร์โทรศัพท์ติดต่อก่อนตรวจใบแจ้งยอด',
                });
                return;
            }
            if (!(await this.ensureLineLogin('ระบบต้องยืนยันบัญชี LINE ก่อนดำเนินการจอง'))) {
                return;
            }

            this.setBookingStep('invoice');
        },

        async submitBooking() {
            if (this.submittingBooking || !this.selectedRoom) {
                return;
            }

            if (!(await this.ensureLineLogin('ระบบต้องยืนยันบัญชี LINE ก่อนทำการจองห้องพัก'))) {
                return;
            }

            this.submittingBooking = true;
            try {
                const res = await fetch(this.config.routes.storeBooking, {
                    method: 'POST',
                    headers: {
                        ...this.csrfHeader(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id_token: this.idToken,
                        room_id: this.selectedRoom.id,
                        check_in_date: this.checkInDate,
                        check_out_date: this.checkOutDate,
                        guests_count: Number(this.guestsCount),
                        customer_name: this.customerName.trim(),
                        customer_phone: this.customerPhone.trim(),
                        addons: this.selectedAddonRows().map((r) => ({
                            addon_id: r.addon_id,
                            quantity: r.quantity,
                        })),
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    await warmSwal({
                        icon: 'warning',
                        title: 'ไม่สามารถจองห้องได้',
                        text: extractErrorMessage(data, 'กรุณาตรวจสอบข้อมูลอีกครั้ง'),
                    });
                    this.bookingStep = 'detail';
                    await this.fetchAvailability();
                    return;
                }

                this.selectedAddonQty = {};
                this.selectedRoom = null;
                this.bookingStep = 'rooms';
                this.bookingFilter = 'active';

                await Promise.all([
                    this.refreshSession(),
                    this.fetchAvailability(),
                ]);

                this.switchTab('bookings');

                await warmSwal({
                    icon: 'success',
                    title: 'จองห้องพักสำเร็จ',
                    text: `${data.booking.room_name} (ห้อง ${data.booking.room_number || '-'}) — กรุณาโอนเงินภายใน ${this.config.holdMinutes} นาที`,
                    confirmButtonText: 'ไปแนบสลิป',
                });
            } catch {
                await warmSwal({
                    icon: 'error',
                    title: 'เชื่อมต่อไม่สำเร็จ',
                    text: 'กรุณาลองใหม่อีกครั้ง',
                });
            } finally {
                this.submittingBooking = false;
            }
        },

        async copyBankNumber(account) {
            const raw = String(account.account_number || '').trim();
            const text = raw.replace(/-/g, '') || raw;
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const temp = document.createElement('textarea');
                    temp.value = text;
                    temp.setAttribute('readonly', '');
                    temp.style.position = 'fixed';
                    temp.style.top = '0';
                    temp.style.opacity = '0';
                    document.body.appendChild(temp);
                    temp.focus();
                    temp.select();
                    temp.setSelectionRange(0, 99999);
                    document.execCommand('copy');
                    temp.remove();
                }
                this.copiedAccountId = account.id;
                setTimeout(() => {
                    if (this.copiedAccountId === account.id) {
                        this.copiedAccountId = null;
                    }
                }, 2000);
            } catch {
                await warmSwal({ icon: 'info', title: 'เลขบัญชี', text });
            }
        },

        triggerSlipUpload(bookingId) {
            this.pendingSlipBookingId = bookingId;
            this.$refs.slipInput.value = '';
            this.$refs.slipInput.click();
        },

        async handleSlipFileSelected(event) {
            const file = event.target.files?.[0];
            const bookingId = this.pendingSlipBookingId;
            if (!file || !bookingId || !this.idToken) {
                return;
            }

            this.uploadingBookingId = bookingId;
            try {
                const processedFile = await compressSlipImageIfNeeded(file);
                const formData = new FormData();
                formData.append('id_token', this.idToken);
                formData.append('slip', processedFile);

                const url = this.config.routes.slipTemplate.replace('__ID__', String(bookingId));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: this.csrfHeader(),
                    body: formData,
                });

                const data = await res.json();
                if (!res.ok) {
                    await warmSwal({
                        icon: 'warning',
                        title: 'อัปโหลดสลิปไม่สำเร็จ',
                        text: extractErrorMessage(data, 'กรุณาตรวจสอบไฟล์สลิปแล้วลองใหม่'),
                    });
                    return;
                }

                await this.refreshSession();
                await warmSwal({
                    icon: 'success',
                    title: 'ส่งสลิปเรียบร้อย',
                    text: data.message,
                });
            } catch {
                await warmSwal({
                    icon: 'error',
                    title: 'อัปโหลดไม่สำเร็จ',
                    text: 'กรุณาตรวจสอบสัญญาณอินเทอร์เน็ตแล้วลองใหม่',
                });
            } finally {
                this.uploadingBookingId = null;
                this.pendingSlipBookingId = null;
            }
        },

        async cancelBooking(booking) {
            if (!booking.can_self_cancel || this.cancellingBookingId || !this.idToken) {
                return;
            }

            const confirm = await warmSwal({
                icon: 'warning',
                title: 'ยืนยันยกเลิกการจองนี้?',
                text: 'ห้องพักจะถูกปล่อยคืนให้ผู้เข้าพักท่านอื่นทันที',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันยกเลิก',
                cancelButtonText: 'เก็บไว้ก่อน',
                reverseButtons: true,
            });

            if (!confirm.isConfirmed) {
                return;
            }

            this.cancellingBookingId = booking.id;
            try {
                const url = this.config.routes.cancelTemplate.replace('__ID__', String(booking.id));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        ...this.csrfHeader(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id_token: this.idToken }),
                });

                const data = await res.json();
                if (!res.ok) {
                    await warmSwal({
                        icon: 'warning',
                        title: 'ยกเลิกไม่สำเร็จ',
                        text: data.message || 'ไม่สามารถยกเลิกได้',
                    });
                    return;
                }

                await Promise.all([
                    this.refreshSession(),
                    this.fetchAvailability(),
                ]);

                await warmSwal({
                    icon: 'success',
                    title: 'ยกเลิกสำเร็จ',
                    text: data.message,
                });
            } finally {
                this.cancellingBookingId = null;
            }
        },

        async callHotel() {
            const rawPhone = String(this.config.contactPhone || '09x-xxx-xxxx').trim();
            const dialDigits = rawPhone.replace(/[^0-9+]/g, '');

            if (dialDigits.length >= 9) {
                window.location.href = `tel:${dialDigits}`;
                return;
            }

            await warmSwal({
                icon: 'info',
                title: 'ติดต่อพนักงานโรงแรม',
                text: `โทร ${rawPhone} หรือทักแชท LINE OA กับเจ้าหน้าที่ได้ทันที`,
                confirmButtonText: 'รับทราบ',
            });
        },

        async openChargeEvidence(charge) {
            if (!charge.evidence_url || !this.idToken || this.evidenceLoading) {
                return;
            }

            this.evidenceLoading = true;
            try {
                const res = await fetch(charge.evidence_url, {
                    method: 'POST',
                    headers: {
                        ...this.csrfHeader(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id_token: this.idToken }),
                });

                if (!res.ok) {
                    await warmSwal({ icon: 'warning', title: 'ไม่สามารถเปิดรูปได้', text: 'ไม่มีสิทธิ์เข้าถึงหรือไฟล์ถูกลบแล้ว' });
                    return;
                }

                const blob = await res.blob();
                this.closeEvidenceLightbox();
                this.evidenceLightboxUrl = URL.createObjectURL(blob);
            } catch {
                await warmSwal({ icon: 'error', title: 'เชื่อมต่อไม่สำเร็จ', text: 'กรุณาลองใหม่อีกครั้ง' });
            } finally {
                this.evidenceLoading = false;
            }
        },

        closeEvidenceLightbox() {
            if (this.evidenceLightboxUrl && this.evidenceLightboxUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.evidenceLightboxUrl);
            }
            this.evidenceLightboxUrl = '';
        },

        formatMoney(amount) {
            return Number(amount || 0).toLocaleString('th-TH', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0,
            });
        },

        formatCountdown(booking) {
            if (Number(booking.booking_status) !== 0 || !booking.expires_at_iso || booking.has_pending_slip) {
                return '';
            }

            const diffSeconds = Math.floor((Date.parse(booking.expires_at_iso) - this.nowMs) / 1000);
            if (diffSeconds <= 0) {
                if (!this.expiryRefreshTriggered) {
                    this.expiryRefreshTriggered = true;
                    setTimeout(() => {
                        this.refreshSession();
                        this.fetchAvailability();
                    }, 1200);
                }
                return 'หมดเวลาโอนแล้ว กำลังอัปเดตสถานะ...';
            }

            const mins = Math.floor(diffSeconds / 60);
            const secs = diffSeconds % 60;
            return `เหลือเวลาโอน ${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')} นาที`;
        },
    };
}
