import { createApp } from 'vue';

import AIRiskCenter from './Pages/AIRiskCenter.vue';
import RiskMapPage from './Pages/RiskMapPage.vue';

const appElement = document.getElementById('app');

if (appElement) {
    const page = appElement.dataset.page;

    const pages = {
        'ai-risk-center': AIRiskCenter,
        'risk-map': RiskMapPage,
    };

    const component = pages[page];

    if (component) {
        createApp(component).mount('#app');
    }
}
