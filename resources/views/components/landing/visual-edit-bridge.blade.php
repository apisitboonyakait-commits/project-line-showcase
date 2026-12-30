@if (request()->boolean('visual_edit') && auth('admin')->check())
    <style>
        [data-visual-key] {
            position: relative;
            cursor: pointer !important;
            transition: outline-color 0.15s ease, background-color 0.15s ease;
        }
        [data-visual-key]:hover {
            outline: 2px dashed #A78BFA !important;
            outline-offset: 4px;
            border-radius: 6px;
        }
        #visual-edit-badge {
            position: fixed;
            z-index: 9999;
            pointer-events: none;
            display: none;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            background: #13131A;
            color: #F4F4F6;
            border: 1px solid rgba(167, 139, 250, 0.55);
            font-size: 11px;
            font-family: var(--font-sans, sans-serif);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.45);
        }
    </style>

    <div id="visual-edit-badge">
        <span>✎</span>
        <span id="visual-edit-badge-text">แก้ไข</span>
    </div>

    <script>
        (() => {
            const badge = document.getElementById('visual-edit-badge');
            const badgeText = document.getElementById('visual-edit-badge-text');
            let currentTarget = null;

            const showBadge = (el) => {
                const rect = el.getBoundingClientRect();
                badgeText.textContent = 'แก้ไข: ' + (el.dataset.visualLabel || el.dataset.visualKey);
                badge.style.display = 'inline-flex';
                const top = Math.max(8, rect.top - 32);
                const left = Math.min(window.innerWidth - 220, Math.max(8, rect.left));
                badge.style.top = `${top}px`;
                badge.style.left = `${left}px`;
            };

            document.addEventListener('mouseover', (event) => {
                const target = event.target.closest('[data-visual-key]');
                if (!target) {
                    currentTarget = null;
                    badge.style.display = 'none';
                    return;
                }
                currentTarget = target;
                showBadge(target);
            });

            document.addEventListener('scroll', () => {
                if (currentTarget) {
                    showBadge(currentTarget);
                }
            }, { passive: true });

            document.addEventListener('click', (event) => {
                const target = event.target.closest('[data-visual-key]');
                if (target) {
                    event.preventDefault();
                    event.stopPropagation();

                    window.parent.postMessage({
                        type: 'aurelia:edit-field',
                        key: target.dataset.visualKey,
                    }, window.location.origin);
                    return;
                }

                // คงโหมด visual_edit ไว้เสมอหากกดลิงก์ภายใน และกันลิงก์ภายนอกหลุดออกจากหน้าแก้ไข
                const anchor = event.target.closest('a[href]');
                if (!anchor) {
                    return;
                }

                const rawHref = anchor.getAttribute('href') || '';
                if (rawHref === '' || rawHref.startsWith('#')) {
                    return;
                }

                let parsed;
                try {
                    parsed = new URL(anchor.href, window.location.origin);
                } catch {
                    event.preventDefault();
                    return;
                }

                if (parsed.origin !== window.location.origin || anchor.target === '_blank') {
                    event.preventDefault();
                    return;
                }

                if (!parsed.searchParams.has('visual_edit')) {
                    event.preventDefault();
                    const currentLang = new URLSearchParams(window.location.search).get('visual_lang') || '{{ app()->getLocale() }}';
                    parsed.searchParams.set('visual_edit', '1');
                    parsed.searchParams.set('visual_lang', currentLang);
                    window.location.assign(parsed.toString());
                }
            }, true);
        })();
    </script>
@endif
