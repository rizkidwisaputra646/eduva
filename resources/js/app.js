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

window.Alpine = Alpine;

Alpine.start();
