import './bootstrap.js';
import './ui-effects.js';
import '../css/app.css';
import { createApp } from 'vue';

import AIRiskCenter from './Pages/AIRiskCenter.vue';
import Dashboard from './Pages/Dashboard.vue';
import RiskMapPage from './Pages/RiskMapPage.vue';

const appElement = document.getElementById('app');

if (appElement) {
    const page = appElement.dataset.page;

    const pages = {
        'ai-risk-center': AIRiskCenter,
        dashboard: Dashboard,
        'risk-map': RiskMapPage,
    };

    const component = pages[page];

    if (component) {
        const propsElement = document.getElementById(`${page}-data`);
        const props = propsElement ? JSON.parse(propsElement.textContent) : {};

        createApp(component, props).mount(appElement);
    } else {
        console.error('Halaman tidak ditemukan:', page);
    }
}
