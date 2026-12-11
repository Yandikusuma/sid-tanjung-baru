import { createIcons, icons } from 'lucide';

function hydrateIcons() {
    createIcons({
        icons,
        attrs: {
            'stroke-width': 1.75,
        },
    });
}

function initSidebarDrawer() {
    const sidebar = document.getElementById('admin-sidebar');
    const overlay = document.getElementById('admin-sidebar-overlay');
    const openBtn = document.getElementById('admin-sidebar-open');
    const closeBtn = document.getElementById('admin-sidebar-close');

    if (!sidebar || !overlay) return;

    const openDrawer = () => {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeDrawer = () => {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    openBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    overlay.addEventListener('click', closeDrawer);
}

function initDropdowns() {
    const triggers = document.querySelectorAll('[data-dropdown-toggle]');

    const closeAll = () => {
        triggers.forEach((btn) => {
            const targetId = btn.getAttribute('data-dropdown-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (menu) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    };

    triggers.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = btn.getAttribute('data-dropdown-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            closeAll();
            if (isHidden) {
                menu.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown-container]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const inputId = btn.getAttribute('data-password-toggle');
            const input = inputId ? document.getElementById(inputId) : null;
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const showIcon = btn.querySelector('[data-icon-show]');
            const hideIcon = btn.querySelector('[data-icon-hide]');
            showIcon?.classList.toggle('hidden', isPassword);
            hideIcon?.classList.toggle('hidden', !isPassword);
            btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
}

function initConfirmModals() {
    const openModal = (modal) => {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        const focusable = modal.querySelector('button[data-modal-cancel], button[type="submit"]');
        focusable?.focus();
    };

    const closeModal = (modal) => {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-modal-open');
            const modal = modalId ? document.getElementById(modalId) : null;
            if (modal) openModal(modal);
        });
    });

    document.querySelectorAll('[data-modal-dialog]').forEach((modal) => {
        modal.querySelectorAll('[data-modal-close]').forEach((btn) => {
            btn.addEventListener('click', () => closeModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-modal-dialog]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
    });
}

function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const dismiss = () => {
            toast.classList.add('opacity-0', 'translate-y-1');
            window.setTimeout(() => toast.remove(), 200);
        };

        const closeBtn = toast.querySelector('[data-toast-close]');
        closeBtn?.addEventListener('click', dismiss);

        const timeout = parseInt(toast.getAttribute('data-toast-timeout') || '4000', 10);
        if (timeout > 0) {
            window.setTimeout(dismiss, timeout);
        }
    });
}

function initFormSubmitStates() {
    document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (!submitBtn || submitBtn.disabled) return;
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
            const label = submitBtn.querySelector('[data-btn-label]');
            const spinner = submitBtn.querySelector('[data-btn-spinner]');
            const loadingText = submitBtn.getAttribute('data-loading-text');
            if (spinner) spinner.classList.remove('hidden');
            if (label && loadingText) label.textContent = loadingText;
        });
    });
}

function initPanelTabs() {
    document.querySelectorAll('[data-panel-tabs]').forEach((container) => {
        const buttons = container.querySelectorAll('[data-tab-target]');
        const panels = container.querySelectorAll('[data-tab-panel]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-tab-target');
                buttons.forEach((b) => {
                    const active = b.getAttribute('data-tab-target') === target;
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                    b.classList.toggle('bg-[#FFFDF7]', active);
                    b.classList.toggle('text-[#222A23]', active);
                    b.classList.toggle('border', active);
                    b.classList.toggle('border-[#DED9CB]', active);
                    b.classList.toggle('text-[#6D7065]', !active);
                });
                panels.forEach((panel) => {
                    const match = panel.getAttribute('data-tab-panel') === target;
                    panel.classList.toggle('hidden', !match);
                });
            });
        });
    });
}

function initCountUps() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    const elements = document.querySelectorAll('[data-countup]');
    if (elements.length === 0) return;

    const formatNumber = (value, decimals) => {
        if (decimals > 0) {
            return value.toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
        }
        return Math.round(value).toLocaleString('id-ID');
    };

    elements.forEach((el) => {
        const rawTarget = el.getAttribute('data-countup-target');
        const target = parseFloat(rawTarget ?? '');
        if (!Number.isFinite(target) || target <= 0) return;

        const decimals = parseInt(el.getAttribute('data-countup-decimals') || '0', 10);
        const prefix = el.getAttribute('data-countup-prefix') || '';
        const suffix = el.getAttribute('data-countup-suffix') || '';
        const duration = 650;
        const start = performance.now();

        const step = (now) => {
            const elapsed = now - start;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = target * eased;

            el.textContent = `${prefix}${formatNumber(current, decimals)}${suffix}`;

            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                el.textContent = `${prefix}${formatNumber(target, decimals)}${suffix}`;
            }
        };

        window.requestAnimationFrame(step);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    hydrateIcons();
    initSidebarDrawer();
    initDropdowns();
    initPasswordToggles();
    initConfirmModals();
    initToasts();
    initFormSubmitStates();
    initPanelTabs();
    initCountUps();
});
