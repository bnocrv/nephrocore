import './bootstrap';
import { setupSidebar } from './core/sidebar';
import { setupToasts } from './core/toasts';
import { setupDropdowns } from './components/dropdown';
import { setupDialysisRoomDashboard } from './dialysis/room-dashboard';
import { setupDialysisIndicators } from './dialysis/indicators';
import { setupOperationalRealtimePanel } from './operations/realtime-panel';
import { onReady } from './utils/ready';

onReady(() => {
    setupSidebar();
    setupDropdowns();
    setupToasts();
    setupDialysisRoomDashboard();
    setupDialysisIndicators();
    setupOperationalRealtimePanel();
});
