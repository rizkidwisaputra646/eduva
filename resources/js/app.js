import { connectGuard } from './exam/guard';
import './bootstrap';
import { monitorExam } from './exam/anti-cheat-monitor';
window.monitorExam = monitorExam;

import { createIcons, icons } from 'lucide';
import Alpine from 'alpinejs';
import { examDashboard } from './exam/dashboard';
import { richEditor } from './components/rich-editor';

window.refreshLucideIcons = () => {
    createIcons({ icons });
};

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});

Alpine.data('examDashboard', examDashboard);
Alpine.data('richEditor', richEditor);

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('eduva-theme', this.dark ? 'dark' : 'light');
        } catch (e) {}
    }
});

window.Alpine = Alpine;

Alpine.data('workspace', () => ({
    sidebarOpen: false,
    compact: false,
    query: '',
    menus: [],
    init() {
        try { this.compact = localStorage.getItem('eduva-compact') === 'true'; } catch {}
        this.menus = Array.from(this.$refs.navigation.querySelectorAll('.sidebar-links a'), link => {
            const label = link.textContent.trim();
            link.title = label;
            return { label, url: link.href };
        });
    },
    toggleWidth() {
        this.compact = !this.compact;
        try { localStorage.setItem('eduva-compact', this.compact); } catch {}
    },
    get matches() {
        return this.menus.filter(item => item.label.toLowerCase().includes(this.query.trim().toLowerCase()));
    },
    openSearch() {
        this.query = '';
        this.$refs.search.showModal();
        this.$refs.query.focus();
    },
    shortcut(event) {
        if (event.key === 'Escape' && !this.$refs.search.open) this.sidebarOpen = false;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            this.openSearch();
        }
    },
}));

Alpine.start();
connectGuard();
