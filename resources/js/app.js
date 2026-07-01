import './bootstrap';
import { setupAutoRefresh } from './core/auto-refresh';
import { setupClickGuards } from './core/click-guards';
import { setupScrollRestoration } from './core/scroll-restoration';
import { setupSidebar } from './core/sidebar';
import { setupToasts } from './core/toasts';
import { setupDropdowns } from './components/dropdown';
import { setupDialysisRoomDashboard } from './dialysis/room-dashboard';
import { setupDialysisIndicators } from './dialysis/indicators';
import { setupOperationalRealtimePanel } from './operations/realtime-panel';
import { onReady } from './utils/ready';

onReady(() => {
    setupScrollRestoration();
    setupClickGuards();
    setupAutoRefresh();
    setupSidebar();
    setupDropdowns();
    setupToasts();
    setupDialysisRoomDashboard();
    setupDialysisIndicators();
    setupOperationalRealtimePanel();
});
