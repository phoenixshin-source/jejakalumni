(function () {
    'use strict';

    const qs = (selector, scope) => (scope || document).querySelector(selector);
    const qsa = (selector, scope) => Array.from((scope || document).querySelectorAll(selector));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initNav() {
        const navToggle = qs('#navToggle');
        const navPanel = qs('#navPanel');
        if (!navToggle || !navPanel) return;

        const closeNav = () => {
            navPanel.classList.remove('is-open');
            navToggle.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        };

        navToggle.addEventListener('click', function (event) {
            event.stopPropagation();
            const isOpen = navPanel.classList.toggle('is-open');
            navToggle.classList.toggle('is-open', isOpen);
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!navPanel.contains(event.target) && !navToggle.contains(event.target)) {
                closeNav();
            }
        });

        qsa('a', navPanel).forEach(function (link) {
            link.addEventListener('click', closeNav);
        });

        window.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeNav();
        });
    }

    function initReveal() {
        const items = qsa('.reveal, .fade-up, .float-in');
        if (!items.length) return;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            items.forEach(function (item) { item.classList.add('show'); });
            return;
        }

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.16, rootMargin: '0px 0px -30px 0px' });

        items.forEach(function (item) { observer.observe(item); });
    }

    function animateCounter(counter) {
        const target = Number(counter.dataset.target || 0);
        const suffix = counter.dataset.suffix || '+';
        const prefix = counter.dataset.prefix || '';
        const duration = Number(counter.dataset.duration || 1600);
        const startValue = Number(counter.dataset.start || 0);

        if (reduceMotion) {
            counter.textContent = prefix + target.toLocaleString('id-ID') + suffix;
            return;
        }

        let startTime = null;
        function tick(time) {
            if (!startTime) startTime = time;
            const elapsed = time - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = Math.round(startValue + ((target - startValue) * eased));
            counter.textContent = prefix + current.toLocaleString('id-ID') + suffix;
            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        }
        requestAnimationFrame(tick);
    }

    function initCounters() {
        const counters = qsa('.counter');
        if (!counters.length) return;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            counters.forEach(animateCounter);
            return;
        }

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && !entry.target.dataset.played) {
                    entry.target.dataset.played = '1';
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.45 });

        counters.forEach(function (counter) { observer.observe(counter); });
    }

    function initProgressBars() {
        const fills = qsa('.status-fill[data-progress]');
        if (!fills.length) return;

        const run = function (fill) {
            const progress = Math.max(0, Math.min(100, Number(fill.dataset.progress || 0)));
            fill.style.width = progress + '%';
        };

        if (reduceMotion || !('IntersectionObserver' in window)) {
            fills.forEach(run);
            return;
        }

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && !entry.target.dataset.played) {
                    entry.target.dataset.played = '1';
                    run(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.3 });

        fills.forEach(function (fill) {
            fill.style.width = '0%';
            observer.observe(fill);
        });
    }

    function initParallax() {
        if (reduceMotion) return;
        const blobs = qsa('.hero-blob');
        if (!blobs.length) return;

        let ticking = false;
        function update() {
            const scrollY = window.scrollY || window.pageYOffset;
            blobs.forEach(function (blob, index) {
                const speed = (index + 1) * 0.08;
                blob.style.transform = 'translate3d(0,' + (scrollY * speed) + 'px,0)';
            });
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
    }

    function initStatHoverTilt() {
        if (reduceMotion) return;
        qsa('.stat-card, .feature-box, .quote-item, .archive-item').forEach(function (card) {
            card.addEventListener('mousemove', function (event) {
                const rect = card.getBoundingClientRect();
                const x = event.clientX - rect.left;
                const y = event.clientY - rect.top;
                const rotateY = ((x / rect.width) - 0.5) * 6;
                const rotateX = ((y / rect.height) - 0.5) * -6;
                card.style.transform = 'perspective(900px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) translateY(-2px)';
            });
            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });
    }

    function initModalHelpers() {
        const modal = qs('#riwayatModal');
        const jenisSelect = qs('#jenis_riwayat');
        if (!modal || !jenisSelect) return;

        const map = {
            bekerja: qs('#form-bekerja'),
            wirausaha: qs('#form-wirausaha'),
            kuliah: qs('#form-kuliah'),
            selesai_kuliah: qs('#form-selesai')
        };

        window.openModal = function () {
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        };

        window.closeModal = function () {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        };

        window.toggleDetail = function () {
            const detail = qs('#detailDataDiri');
            const icon = qs('#detailToggleIcon');
            if (!detail || !icon) return;
            const isOpen = detail.style.display === 'block';
            detail.style.display = isOpen ? 'none' : 'block';
            icon.textContent = isOpen ? '▼' : '▲';
        };

        window.deleteRiwayat = function (id, jenis) {
            if (window.confirm('Apakah Anda yakin ingin menghapus riwayat ini?')) {
                window.location.href = (window.baseUrlHapusRiwayat || '') + '?id=' + encodeURIComponent(id) + '&jenis=' + encodeURIComponent(jenis);
            }
        };

        function syncSubforms() {
            Object.keys(map).forEach(function (key) {
                if (map[key]) map[key].style.display = key === jenisSelect.value ? 'block' : 'none';
            });
        }

        jenisSelect.addEventListener('change', syncSubforms);
        syncSubforms();

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                window.closeModal();
            }
        });

        window.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal.style.display === 'block') {
                window.closeModal();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initNav();
        initReveal();
        initCounters();
        initProgressBars();
        initParallax();
        initStatHoverTilt();
        initModalHelpers();
    });
})();
(function () {
    function qs(selector, scope) { return (scope || document).querySelector(selector); }
    function qsa(selector, scope) { return Array.from((scope || document).querySelectorAll(selector)); }

    function initSearchFilters() {
        qsa('[data-search-group]').forEach(function (group) {
            const input = qs('[data-search-input]', group);
            const filters = qsa('[data-filter-select]', group);
            const items = qsa('[data-search-item]', group);
            const empty = qs('[data-empty-state]', group);
            if (!items.length) return;

            function apply() {
                const keyword = (input ? input.value : '').toLowerCase().trim();
                let visibleCount = 0;
                items.forEach(function (item) {
                    const haystack = (item.getAttribute('data-search-text') || '').toLowerCase();
                    let visible = keyword === '' || haystack.indexOf(keyword) !== -1;
                    filters.forEach(function (select) {
                        const key = select.getAttribute('data-filter-key');
                        const expected = select.value;
                        const actual = item.getAttribute('data-' + key);
                        if (expected && actual !== expected) visible = false;
                    });
                    item.style.display = visible ? '' : 'none';
                    if (visible) visibleCount += 1;
                });
                if (empty) empty.style.display = visibleCount === 0 ? 'block' : 'none';
            }

            if (input) input.addEventListener('input', apply);
            filters.forEach(function (select) { select.addEventListener('change', apply); });
            apply();
        });
    }

    function initConfirmLinks() {
        qsa('[data-confirm-href]').forEach(function (button) {
            button.addEventListener('click', function () {
                const message = this.getAttribute('data-confirm-message') || 'Yakin?';
                if (window.confirm(message)) {
                    window.location.href = this.getAttribute('data-confirm-href') || '#';
                }
            });
        });
    }

    function initModalOpeners() {
        qsa('[data-modal-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                const target = qs(this.getAttribute('data-modal-open'));
                if (!target) return;
                target.style.display = 'block';
                document.body.style.overflow = 'hidden';
            });
        });
        qsa('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                const target = qs(this.getAttribute('data-modal-close'));
                if (!target) return;
                target.style.display = 'none';
                document.body.style.overflow = '';
            });
        });
    }

    function initRiwayatSubforms() {
        const jenisSelect = qs('#jenis_riwayat');
        if (!jenisSelect) return;
        const map = {
            bekerja: qs('#form-bekerja'),
            wirausaha: qs('#form-wirausaha'),
            kuliah: qs('#form-kuliah'),
            selesai_kuliah: qs('#form-selesai')
        };
        function sync() {
            Object.keys(map).forEach(function (key) {
                if (map[key]) map[key].style.display = key === jenisSelect.value ? 'block' : 'none';
            });
        }
        jenisSelect.addEventListener('change', sync);
        sync();
    }

    window.toggleDetail = function () {
        const detail = qs('#detailDataDiri');
        const icon = qs('#detailToggleIcon');
        if (!detail || !icon) return;
        const isOpen = detail.style.display === 'block';
        detail.style.display = isOpen ? 'none' : 'block';
        icon.textContent = isOpen ? '▼' : '▲';
    };

    document.addEventListener('DOMContentLoaded', function () {
        initSearchFilters();
        initConfirmLinks();
        initModalOpeners();
        initRiwayatSubforms();
    });
})();
