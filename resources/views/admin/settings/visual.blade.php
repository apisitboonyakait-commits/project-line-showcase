@extends('layouts.admin', ['activeNav' => 'settings_visual', 'pageTitle' => 'แก้ไขหน้าแรก (Visual Editor)'])

@section('title', 'แก้ไขหน้าแรก (Visual Editor)')

@section('content')
    @php
        $settingsJson = json_encode($settingsMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $previewPages = [
            ['label' => 'หน้าแรก', 'url' => route('landing.home')],
            ['label' => 'ห้องพัก', 'url' => route('landing.rooms')],
            ['label' => 'บทความ', 'url' => route('landing.articles')],
            ['label' => 'แกลเลอรี', 'url' => route('landing.gallery')],
            ['label' => 'ติดต่อเรา', 'url' => route('landing.contact')],
        ];
        $previewPagesJson = json_encode($previewPages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    @endphp

    <div
        class="space-y-4"
        x-data="{
            settingsMap: {{ $settingsJson }},
            previewPages: {{ $previewPagesJson }},
            pageDropdownOpen: false,
            viewport: 'desktop',
            previewPageUrl: '{{ route('landing.home') }}',
            previewPageLabel: 'หน้าแรก',
            previewLang: 'th',
            modalOpen: false,
            slidesModal: false,
            navRoomsModal: false,
            navRoomsLang: 'th',
            navRoomsForm: {
                nav_rooms: { value_th: '', value_en: '' },
                nav_rooms_all: { value_th: '', value_en: '' },
                nav_rooms_2: { value_th: '', value_en: '' },
                nav_rooms_4: { value_th: '', value_en: '' },
                nav_rooms_6: { value_th: '', value_en: '' },
            },
            saving: false,
            statusMsg: '',
            errorMsg: '',
            editLangTab: 'th',
            form: { key: '', label: '', type: 'text', value_th: '', value_en: '' },
            previewImageUrl: '',
            selectedFile: null,
            heroSlideKeys: ['hero_image', 'hero_slide_2', 'hero_slide_3', 'hero_slide_4', 'hero_slide_5', 'hero_slide_6'],
            navSubItems: [
                { key: 'nav_rooms_all', caption: 'ตัวเลือกที่ 1 (ทั้งหมด)' },
                { key: 'nav_rooms_2', caption: 'ตัวเลือกที่ 2 (2 ท่าน)' },
                { key: 'nav_rooms_4', caption: 'ตัวเลือกที่ 3 (4 ท่าน)' },
                { key: 'nav_rooms_6', caption: 'ตัวเลือกที่ 4 (6 ท่าน)' },
            ],

            selectPage(page) {
                this.previewPageUrl = page.url;
                this.previewPageLabel = page.label;
                this.pageDropdownOpen = false;
            },

            frameSrc() {
                const sep = this.previewPageUrl.includes('?') ? '&' : '?';
                return `${this.previewPageUrl}${sep}visual_edit=1&visual_lang=${this.previewLang}`;
            },

            init() {
                window.addEventListener('message', (event) => {
                    if (event.origin !== window.location.origin) return;
                    if (event.data?.type === 'aurelia:edit-field' && event.data.key) {
                        if (event.data.key === 'nav_rooms') {
                            this.openNavRoomsTreeModal();
                            return;
                        }
                        this.openFieldModal(event.data.key);
                    }
                });
            },

            openNavRoomsTreeModal() {
                const keys = ['nav_rooms', 'nav_rooms_all', 'nav_rooms_2', 'nav_rooms_4', 'nav_rooms_6'];
                keys.forEach((k) => {
                    const item = this.settingsMap[k] || { value_th: '', value_en: '' };
                    this.navRoomsForm[k] = {
                        value_th: item.value_th || '',
                        value_en: item.value_en || '',
                    };
                });
                this.navRoomsLang = this.previewLang;
                this.errorMsg = '';
                this.navRoomsModal = true;
            },

            async saveNavRoomsTree() {
                this.saving = true;
                this.errorMsg = '';
                this.statusMsg = '';
                const csrf = document.querySelector('meta[name=csrf-token]').content;
                const keys = ['nav_rooms', 'nav_rooms_all', 'nav_rooms_2', 'nav_rooms_4', 'nav_rooms_6'];

                try {
                    const results = await Promise.all(keys.map(async (k) => {
                        const body = new FormData();
                        body.append('key', k);
                        body.append('value_th', this.navRoomsForm[k].value_th);
                        body.append('value_en', this.navRoomsForm[k].value_en);

                        const res = await fetch('{{ route('admin.settings.visual.update') }}', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body,
                        });
                        const data = await res.json();
                        if (!res.ok) throw new Error(data.message || 'บันทึกไม่สำเร็จ');
                        return data.setting;
                    }));

                    results.forEach((setting) => {
                        this.settingsMap[setting.key] = setting;
                    });

                    this.navRoomsModal = false;
                    this.statusMsg = 'อัปเดตเมนูห้องพักและเมนูย่อยเรียบร้อยแล้ว';
                    this.reloadPreview();
                } catch (err) {
                    this.errorMsg = err.message || 'เกิดข้อผิดพลาดในการบันทึก';
                } finally {
                    this.saving = false;
                }
            },

            openFieldModal(key) {
                const item = this.settingsMap[key] || { key, label: key, type: 'text', value_th: '', value_en: '' };
                this.form = {
                    key: item.key,
                    label: item.label || item.key,
                    type: item.type || 'text',
                    value_th: item.value_th || '',
                    value_en: item.value_en || '',
                };
                this.previewImageUrl = item.value_th || '';
                this.selectedFile = null;
                this.errorMsg = '';
                this.editLangTab = this.previewLang;
                this.modalOpen = true;
            },

            handleFilePick(event) {
                const file = event.target.files[0];
                if (!file) return;
                const allowed = ['image/jpeg', 'image/png', 'image/webp'];
                if (!allowed.includes(file.type)) {
                    this.errorMsg = 'อนุญาตเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP เท่านั้น (ไม่รองรับ GIF หรือไฟล์ชนิดอื่น)';
                    event.target.value = '';
                    this.selectedFile = null;
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    this.errorMsg = 'ไฟล์รูปภาพต้องมีขนาดไม่เกิน 5MB';
                    event.target.value = '';
                    this.selectedFile = null;
                    return;
                }
                this.errorMsg = '';
                this.selectedFile = file;
                this.previewImageUrl = URL.createObjectURL(file);
            },

            reloadPreview() {
                this.$refs.previewFrame.contentWindow?.location.reload();
            },

            async saveField() {
                this.saving = true;
                this.errorMsg = '';
                this.statusMsg = '';

                const body = new FormData();
                body.append('key', this.form.key);
                body.append('value_th', this.form.value_th);
                body.append('value_en', this.form.value_en);
                if (this.selectedFile) {
                    body.append('image', this.selectedFile);
                }

                try {
                    const response = await fetch('{{ route('admin.settings.visual.update') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                        },
                        body,
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.message || 'บันทึกไม่สำเร็จ');
                    }

                    this.settingsMap[this.form.key] = data.setting;
                    this.modalOpen = false;
                    this.statusMsg = `อัปเดต ${data.setting.label} เรียบร้อยแล้ว`;
                    this.reloadPreview();
                } catch (err) {
                    this.errorMsg = err.message || 'เกิดข้อผิดพลาดในการบันทึก';
                } finally {
                    this.saving = false;
                }
            }
        }"
        @keydown.escape.window="modalOpen = false; slidesModal = false; navRoomsModal = false; pageDropdownOpen = false"
    >
        {{-- Visual Editor Toolbar --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <h1 class="text-2xl font-medium text-[#F4F4F6] tracking-tight">แก้ไขหน้าแรก (Visual Preview)</h1>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Custom Obsidian Page Dropdown --}}
                <div class="relative" @click.outside="pageDropdownOpen = false">
                    <button
                        type="button"
                        @click="pageDropdownOpen = !pageDropdownOpen"
                        class="inline-flex items-center justify-between gap-2.5 min-w-[132px] px-3.5 py-2 rounded-xl bg-[#13131A] border border-white/[0.1] hover:border-[#A78BFA]/50 text-xs font-medium text-[#F4F4F6] transition-colors"
                    >
                        <span class="flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#A78BFA]"></span>
                            <span x-text="previewPageLabel"></span>
                        </span>
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#8E8E9E] transition-transform duration-200" ::class="pageDropdownOpen && 'rotate-180'" stroke="1.6" />
                    </button>

                    <div
                        x-show="pageDropdownOpen"
                        x-transition.origin.top.left
                        x-cloak
                        class="absolute left-0 mt-2 w-48 rounded-xl bg-[#13131A] border border-white/[0.1] shadow-2xl py-1.5 z-40"
                    >
                        <template x-for="page in previewPages" :key="page.url">
                            <button
                                type="button"
                                @click="selectPage(page)"
                                :class="previewPageUrl === page.url ? 'bg-[#A78BFA]/15 text-[#DDD6FE]' : 'text-[#C8C8D4] hover:bg-white/[0.05] hover:text-white'"
                                class="w-full px-3.5 py-2 text-left text-xs font-medium flex items-center justify-between transition-colors"
                            >
                                <span x-text="page.label"></span>
                                <span x-show="previewPageUrl === page.url" class="w-1.5 h-1.5 rounded-full bg-[#A78BFA]"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Language Preview Switcher (TH / EN) --}}
                <div class="inline-flex p-1 rounded-xl bg-[#13131A] border border-white/[0.08]">
                    <button
                        type="button"
                        @click="previewLang = 'th'"
                        :class="previewLang === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        TH
                    </button>
                    <button
                        type="button"
                        @click="previewLang = 'en'"
                        :class="previewLang === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        EN
                    </button>
                </div>

                {{-- Viewport Toggle --}}
                <div class="inline-flex p-1 rounded-xl bg-[#13131A] border border-white/[0.08]">
                    <button
                        type="button"
                        @click="viewport = 'desktop'"
                        :class="viewport === 'desktop' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        Desktop
                    </button>
                    <button
                        type="button"
                        @click="viewport = 'mobile'"
                        :class="viewport === 'mobile' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >
                        Mobile
                    </button>
                </div>

                <button
                    type="button"
                    @click="slidesModal = true"
                    class="px-3.5 py-2 rounded-xl bg-[#15151C] border border-white/[0.08] text-xs font-medium text-[#DDD6FE] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                >
                    สไลด์หน้าแรก (6 รูป)
                </button>

                <button
                    type="button"
                    @click="reloadPreview()"
                    class="px-3.5 py-2 rounded-xl bg-[#15151C] border border-white/[0.08] text-xs font-medium text-[#D4D4DD] hover:text-white transition-colors"
                >
                    รีเฟรชตัวอย่าง
                </button>

                <a
                    href="{{ route('landing.home') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-xs font-medium text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
                >
                    <x-icon name="external" class="w-3.5 h-3.5" stroke="1.5" />
                    <span>เปิดหน้าเว็บจริง</span>
                </a>
            </div>
        </div>

        <div x-show="statusMsg" x-cloak x-text="statusMsg" class="px-4 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs text-emerald-300"></div>

        {{-- Live Landing Iframe Frame --}}
        <div class="rounded-2xl bg-[#13131A] border border-white/[0.08] p-3 flex justify-center overflow-hidden">
            <iframe
                x-ref="previewFrame"
                :src="frameSrc()"
                title="Landing Page Visual Preview"
                :class="viewport === 'mobile' ? 'w-[390px] rounded-xl border border-white/15' : 'w-full rounded-xl'"
                class="h-[76vh] bg-[#17120F] transition-all duration-300"
            ></iframe>
        </div>

        {{-- 6 Hero Slides Manager Modal --}}
        <div
            x-show="slidesModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
            @click.self="slidesModal = false"
        >
            <div class="w-full max-w-3xl max-h-[88vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between shrink-0">
                    <div>
                        <h2 class="text-base font-medium text-white">จัดการภาพสไลด์หน้าแรก (6 รูป)</h2>
                        <p class="text-[11px] text-[#7D7D8E] mt-0.5">คลิกที่รูปที่ต้องการเพื่ออัปโหลดภาพใหม่ (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB)</p>
                    </div>
                    <button type="button" @click="slidesModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>

                <div class="p-6 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="(sKey, idx) in heroSlideKeys" :key="sKey">
                        <div class="rounded-xl bg-[#0E0E13] border border-white/[0.08] overflow-hidden flex flex-col">
                            <div class="aspect-[16/10] bg-[#17120F] relative overflow-hidden">
                                <img :src="(settingsMap[sKey] && settingsMap[sKey].value_th) || '/images/hero/hero.jpg'" alt="" class="w-full h-full object-cover">
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-black/75 text-[10px] font-medium text-[#DDD6FE]" x-text="'สไลด์ ' + (idx + 1)"></span>
                            </div>
                            <div class="p-3 flex items-center justify-between gap-2">
                                <p class="text-xs text-[#D4D4DD] truncate" x-text="(settingsMap[sKey] && settingsMap[sKey].label) || ('ภาพสไลด์ ' + (idx + 1))"></p>
                                <button
                                    type="button"
                                    @click="slidesModal = false; openFieldModal(sKey)"
                                    class="px-2.5 py-1 rounded-lg bg-[#A78BFA]/20 border border-[#A78BFA]/35 text-[11px] font-medium text-[#DDD6FE] hover:bg-[#A78BFA]/30 shrink-0"
                                >
                                    เปลี่ยนรูป
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Navbar Rooms Dropdown Tree Modal (เปิดเมื่อคลิกที่ "ห้องพัก" บน Navbar) --}}
        <div
            x-show="navRoomsModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
            @click.self="navRoomsModal = false"
        >
            <div class="w-full max-w-xl rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between gap-3">
                    <h2 class="text-base font-medium text-white">แก้ไขเมนู: ห้องพัก และเมนูย่อย</h2>
                    <button type="button" @click="navRoomsModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>

                <form @submit.prevent="saveNavRoomsTree()" class="p-6 space-y-5">
                    <div x-show="errorMsg" x-cloak x-text="errorMsg" class="px-3 py-2 rounded-lg bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300"></div>

                    {{-- Language Switcher --}}
                    <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                        <button
                            type="button"
                            @click="navRoomsLang = 'th'"
                            :class="navRoomsLang === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-medium"
                        >
                            ภาษาไทย (TH)
                        </button>
                        <button
                            type="button"
                            @click="navRoomsLang = 'en'"
                            :class="navRoomsLang === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-medium"
                        >
                            English (EN)
                        </button>
                    </div>

                    {{-- Tree Structure: Root (nav_rooms) -> 4 Sub-items --}}
                    <div class="space-y-3">
                        <div class="p-3.5 rounded-xl bg-[#181824] border border-[#A78BFA]/30">
                            <label class="block text-[11px] font-medium text-[#C4B5FD] mb-1.5">หัวข้อหลักบน Navbar</label>
                            <input
                                x-show="navRoomsLang === 'th'"
                                type="text"
                                x-model="navRoomsForm.nav_rooms.value_th"
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"
                            >
                            <input
                                x-show="navRoomsLang === 'en'"
                                x-cloak
                                type="text"
                                x-model="navRoomsForm.nav_rooms.value_en"
                                class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"
                            >
                        </div>

                        <div class="ml-4 pl-4 border-l-2 border-white/[0.12] space-y-2.5">
                            <template x-for="sub in navSubItems" :key="sub.key">
                                <div class="relative flex items-center gap-3">
                                    <span class="w-3.5 h-px bg-white/[0.18] shrink-0 -ml-4" aria-hidden="true"></span>
                                    <div class="flex-1 p-3 rounded-xl bg-[#0E0E13] border border-white/[0.07]">
                                        <label class="block text-[11px] text-[#8E8E9E] mb-1" x-text="sub.caption"></label>
                                        <input
                                            x-show="navRoomsLang === 'th'"
                                            type="text"
                                            x-model="navRoomsForm[sub.key].value_th"
                                            class="w-full px-3 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"
                                        >
                                        <input
                                            x-show="navRoomsLang === 'en'"
                                            x-cloak
                                            type="text"
                                            x-model="navRoomsForm[sub.key].value_en"
                                            class="w-full px-3 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"
                                        >
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/[0.07] flex items-center justify-end gap-2.5">
                        <button type="button" @click="navRoomsModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">
                            ยกเลิก
                        </button>
                        <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold transition-colors">
                            <span x-text="saving ? 'กำลังบันทึก...' : 'บันทึกเมนูทั้งหมด'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Click-to-Edit Modal (TH / EN & Image Upload) --}}
        <div
            x-show="modalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
            @click.self="modalOpen = false"
        >
            <div class="w-full max-w-xl rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between">
                    <h2 class="text-base font-medium text-white" x-text="'แก้ไข: ' + form.label"></h2>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>

                <form @submit.prevent="saveField()" class="p-6 space-y-4">
                    <div x-show="errorMsg" x-cloak x-text="errorMsg" class="px-3 py-2 rounded-lg bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300"></div>

                    {{-- Text Editor (TH / EN Tabs) --}}
                    <template x-if="form.type !== 'image'">
                        <div class="space-y-4">
                            <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                                <button
                                    type="button"
                                    @click="editLangTab = 'th'"
                                    :class="editLangTab === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-medium"
                                >
                                    ภาษาไทย (TH)
                                </button>
                                <button
                                    type="button"
                                    @click="editLangTab = 'en'"
                                    :class="editLangTab === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-medium"
                                >
                                    ภาษาอังกฤษ (EN)
                                </button>
                            </div>

                            <div x-show="editLangTab === 'th'">
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">ข้อความภาษาไทย (TH)</label>
                                <textarea x-model="form.value_th" rows="3" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                            </div>

                            <div x-show="editLangTab === 'en'">
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">ข้อความภาษาอังกฤษ (EN)</label>
                                <textarea x-model="form.value_en" rows="3" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                            </div>
                        </div>
                    </template>

                    {{-- Image Editor --}}
                    <template x-if="form.type === 'image'">
                        <div class="space-y-4">
                            <div class="rounded-xl overflow-hidden bg-[#0E0E13] border border-white/[0.08] aspect-[16/9] flex items-center justify-center">
                                <img :src="previewImageUrl || '/images/hero/hero.jpg'" alt="Preview" class="w-full h-full object-cover">
                            </div>

                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">อัปโหลดรูปภาพใหม่ (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB — ไม่รับ GIF)</label>
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    @change="handleFilePick($event)"
                                    class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE] hover:file:bg-[#A78BFA]/30"
                                >
                            </div>

                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">หรือระบุ Path รูปภาพที่มีอยู่แล้ว</label>
                                <input
                                    type="text"
                                    x-model="form.value_th"
                                    @input="form.value_en = form.value_th; if (!selectedFile) previewImageUrl = form.value_th"
                                    class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-xs font-mono text-white focus:border-[#A78BFA] focus:ring-0"
                                >
                            </div>
                        </div>
                    </template>

                    <div class="pt-3 border-t border-white/[0.07] flex items-center justify-end gap-2.5">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">
                            ยกเลิก
                        </button>
                        <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold transition-colors">
                            <span x-text="saving ? 'กำลังบันทึก...' : 'บันทึกการเปลี่ยนแปลง'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
