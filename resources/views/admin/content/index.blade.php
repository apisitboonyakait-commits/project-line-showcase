@extends('layouts.admin', ['activeNav' => 'content_'.$tab, 'pageTitle' => match ($tab) { 'articles' => 'จัดการบทความ', 'gallery' => 'จัดการแกลเลอรี', default => 'จัดการห้องพัก' }])

@section('title', match ($tab) { 'articles' => 'จัดการบทความ', 'gallery' => 'จัดการแกลเลอรี', default => 'จัดการห้องพัก' })

@section('content')
    @php
        $meta = match ($tab) {
            'articles' => [
                'title' => 'จัดการบทความ',
                'subtitle' => 'สร้างและแก้ไขบทความแบบ Block Editor พร้อมดูตัวอย่างการ์ดบทความได้ทันที',
                'createText' => '+ เขียนบทความใหม่',
            ],
            'gallery' => [
                'title' => 'จัดการแกลเลอรี',
                'subtitle' => 'เพิ่มหมวดหมู่พร้อมอัปโหลดหลายรูป และกดดูตัวอย่างแกลเลอรีได้จากหน้านี้ทันที',
                'createText' => '+ เพิ่มหมวดหมู่และรูป',
            ],
            default => [
                'title' => 'จัดการห้องพัก',
                'subtitle' => 'เพิ่มหรือแก้ไขห้องพัก รูปภาพสูงสุด 5 รูป และดูตัวอย่างการ์ดห้องพักได้ทันที',
                'createText' => '+ เพิ่มห้องพัก',
            ],
        };
    @endphp

    <div
        class="space-y-5"
        x-data="{
            baseUrl: '{{ route('admin.content.index') }}',
            tab: '{{ $tab }}',
            search: '{{ $search }}',
            loading: false,
            saving: false,
            contentError: '',
            controller: null,
            previewPageModal: false,
            modalMode: 'edit',
            langTab: 'th',
            uploadError: '',

            validateImageInput(event, maxFiles = 5) {
                this.uploadError = '';
                const files = Array.from(event.target.files || []);
                const allowed = ['image/jpeg', 'image/png', 'image/webp'];

                if (files.length > maxFiles) {
                    this.uploadError = `เลือกได้สูงสุดไม่เกิน ${maxFiles} รูปต่อครั้ง`;
                    event.target.value = '';
                    return false;
                }

                for (const file of files) {
                    if (!allowed.includes(file.type)) {
                        this.uploadError = `ไฟล์ ${file.name} ไม่รองรับ — อนุญาตเฉพาะ JPG, PNG, WEBP (ไม่รับ GIF หรือไฟล์ชนิดอื่น)`;
                        event.target.value = '';
                        return false;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        this.uploadError = `ไฟล์ ${file.name} มีขนาดเกิน 5MB กรุณาย่อขนาดก่อนอัปโหลด`;
                        event.target.value = '';
                        return false;
                    }
                }

                return true;
            },

            roomModal: false,
            roomForm: {
                isEdit: false, action: '{{ route('admin.rooms.store') }}',
                name: '', name_en: '', slug: '', slug_en: '',
                subtitle: '', subtitle_en: '', description: '', description_en: '',
                price_per_night: '', compare_at_price: '', max_guests: 2,
                bed_type: '1 King Bed', bed_type_en: '', size_sqm: '',
                amenities_text: '', amenities_en_text: '',
                existing_photos: [], is_active: true, is_featured: false, sort_order: 0
            },

            articleModal: false,
            articleForm: {
                isEdit: false, action: '{{ route('admin.articles.store') }}',
                title: '', title_en: '', slug: '', slug_en: '',
                category: 'Lifestyle', excerpt: '', excerpt_en: '',
                cover_image_path: '', coverPreview: '/images/articles/article-lifestyle.jpg',
                reading_minutes: 4, published_at: '{{ now()->toDateString() }}',
                is_active: true, is_featured: false,
                blocks: [{ type: 'paragraph', text: '' }],
                blocks_en: [{ type: 'paragraph', text: '' }]
            },

            galleryModal: false,
            galleryForm: {
                isEdit: false, action: '{{ route('admin.gallery.store') }}',
                name_th: '', name_en: '', slug: '', is_active: true, sort_order: 0, images: []
            },

            openCreateModal() {
                this.modalMode = 'edit';
                this.langTab = 'th';
                this.uploadError = '';
                if (this.tab === 'rooms') {
                    this.roomForm = {
                        isEdit: false, action: '{{ route('admin.rooms.store') }}',
                        name: '', name_en: '', slug: '', slug_en: '',
                        subtitle: '', subtitle_en: '', description: '', description_en: '',
                        price_per_night: '', compare_at_price: '', max_guests: 2,
                        bed_type: '1 King Bed', bed_type_en: '', size_sqm: '',
                        amenities_text: '', amenities_en_text: '',
                        existing_photos: [], is_active: true, is_featured: false, sort_order: 0
                    };
                    this.roomModal = true;
                } else if (this.tab === 'articles') {
                    this.articleForm = {
                        isEdit: false, action: '{{ route('admin.articles.store') }}',
                        title: '', title_en: '', slug: '', slug_en: '',
                        category: 'Lifestyle', excerpt: '', excerpt_en: '',
                        cover_image_path: '', coverPreview: '/images/articles/article-lifestyle.jpg',
                        reading_minutes: 4, published_at: '{{ now()->toDateString() }}',
                        is_active: true, is_featured: false,
                        blocks: [{ type: 'paragraph', text: '' }],
                        blocks_en: [{ type: 'paragraph', text: '' }]
                    };
                    this.articleModal = true;
                } else {
                    this.galleryForm = {
                        isEdit: false, action: '{{ route('admin.gallery.store') }}',
                        name_th: '', name_en: '', slug: '', is_active: true, sort_order: 0, images: []
                    };
                    this.galleryModal = true;
                }
            },

            openRoomModal(payload) {
                this.modalMode = 'edit';
                this.langTab = 'th';
                this.uploadError = '';
                this.roomForm = { ...payload, isEdit: true };
                this.roomModal = true;
            },

            openArticleModal(payload) {
                this.modalMode = 'edit';
                this.langTab = 'th';
                this.uploadError = '';
                this.articleForm = {
                    ...payload,
                    blocks: (payload.blocks && payload.blocks.length) ? payload.blocks : [{ type: 'paragraph', text: '' }],
                    blocks_en: (payload.blocks_en && payload.blocks_en.length) ? payload.blocks_en : [{ type: 'paragraph', text: '' }],
                    coverPreview: payload.cover_image_path || '/images/articles/article-lifestyle.jpg',
                    isEdit: true,
                };
                this.articleModal = true;
            },

            openGalleryModal(payload) {
                this.modalMode = 'edit';
                this.galleryForm = { ...payload, isEdit: true };
                this.galleryModal = true;
            },

            showToast(message, icon = 'success') {
                if (window.adminToast) window.adminToast(message, icon);
            },

            async fetchTable(customUrl = null) {
                if (this.controller) this.controller.abort();
                this.controller = new AbortController();
                this.loading = true;
                this.contentError = '';

                const params = new URLSearchParams();
                params.set('tab', this.tab);
                if (this.search.trim()) params.set('search', this.search.trim());
                const url = customUrl || `${this.baseUrl}?${params.toString()}`;

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        signal: this.controller.signal,
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const data = await res.json();
                    this.$refs.tableContainer.innerHTML = data.html;
                    window.history.replaceState({}, '', url);
                } catch (e) {
                    if (e.name !== 'AbortError') {
                        this.contentError = 'ไม่สามารถโหลดรายการข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
                        this.showToast(this.contentError, 'error');
                    }
                } finally {
                    this.loading = false;
                }
            },

            async submitContentModalAjax(event, modalKey) {
                if (this.saving) return;
                const form = event.target;
                this.saving = true;
                this.uploadError = '';
                this.contentError = '';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        const err = data?.errors
                            ? String(Object.values(data.errors).flat()[0])
                            : (data?.message || 'บันทึกข้อมูลไม่สำเร็จ');
                        this.uploadError = err;
                        this.showToast(err, 'error');
                        return;
                    }

                    this[modalKey] = false;
                    this.showToast(data.message || 'บันทึกข้อมูลเรียบร้อยแล้ว', 'success');
                    await this.fetchTable();
                } catch (e) {
                    this.uploadError = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                    this.showToast(this.uploadError, 'error');
                } finally {
                    this.saving = false;
                }
            },

            async deleteContentAjax(event, title, text = '', confirmText = 'ยืนยันลบ') {
                if (this.saving) return;
                const form = event.target;
                const result = await window.adminSwal({
                    title,
                    text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'ยกเลิก',
                    iconColor: '#FB7185',
                    confirmButtonColor: '#E11D48',
                });
                if (!result.isConfirmed) return;

                this.saving = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        const err = data?.errors
                            ? String(Object.values(data.errors).flat()[0])
                            : (data?.message || 'ลบข้อมูลไม่สำเร็จ');
                        this.showToast(err, 'error');
                        return;
                    }
                    this.showToast(data.message || 'ลบข้อมูลเรียบร้อยแล้ว', 'success');
                    await this.fetchTable();
                } catch (e) {
                    this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
                } finally {
                    this.saving = false;
                }
            },

            async deleteGalleryImageAjax(event, imgId) {
                if (this.saving) return;
                const form = event.target;
                const result = await window.Swal.fire({
                    title: 'ลบรูปนี้ออกจากหมวดหมู่?',
                    text: 'รูปภาพจะถูกนำออกจากแกลเลอรี',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ลบรูปภาพ',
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

                this.saving = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.showToast(data?.message || 'ลบรูปไม่สำเร็จ', 'error');
                        return;
                    }
                    this.galleryForm.images = this.galleryForm.images.filter((i) => i.id !== imgId);
                    this.showToast(data.message || 'ลบรูปภาพเรียบร้อยแล้ว', 'success');
                    await this.fetchTable();
                } catch (e) {
                    this.showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
                } finally {
                    this.saving = false;
                }
            },

            handlePagination(event) {
                const link = event.target.closest('[data-ajax-pagination] a');
                if (!link) return;
                event.preventDefault();
                this.fetchTable(link.href);
            }
        }"
        @keydown.escape.window="roomModal = false; articleModal = false; galleryModal = false; previewPageModal = false"
    >
        {{-- Clean Header + Search + 1-Click Preview Button + Create Modal Button --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-medium text-[#F4F4F6] tracking-tight">
                    {{ $meta['title'] }}
                </h1>
                <p class="mt-1 text-sm text-[#8E8E9E]">
                    {{ $meta['subtitle'] }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <input
                    type="text"
                    x-model="search"
                    @input.debounce.350ms="fetchTable()"
                    placeholder="ค้นหาชื่อหรือ slug..."
                    class="w-48 sm:w-56 px-3.5 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white placeholder-[#6E6E7E] focus:border-[#A78BFA] focus:ring-0"
                >

                <button
                    type="button"
                    @click="previewPageModal = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#15151C] border border-white/[0.1] text-xs font-medium text-[#DDD6FE] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                >
                    <x-icon name="external" class="w-3.5 h-3.5 text-[#A78BFA]" stroke="1.5" />
                    <span>ดูตัวอย่าง</span>
                </button>

                <button
                    type="button"
                    @click="openCreateModal()"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors"
                >
                    {{ $meta['createText'] }}
                </button>
            </div>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs sm:text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs sm:text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div x-show="contentError" x-cloak class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs sm:text-sm text-rose-300" x-text="contentError"></div>

        {{-- AJAX Table Container --}}
        <div
            x-ref="tableContainer"
            @click="handlePagination($event)"
            :class="loading ? 'opacity-60 pointer-events-none transition-opacity' : 'transition-opacity'"
        >
            <x-admin.content-table :tab="$tab" :items="$items" />
        </div>

        {{-- Create / Edit + Live Preview Modals & 1-Click Page Preview Modal --}}
        <x-admin.content-modals :tab="$tab" :items="$items" />
    </div>
@endsection
