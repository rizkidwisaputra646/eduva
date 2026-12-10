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

Alpine.start();
