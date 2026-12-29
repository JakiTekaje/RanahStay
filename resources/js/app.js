import './bootstrap.js';
import '../css/app.css';
import { createApp } from 'vue';

import Dashboard from './Pages/Dashboard.vue';

const appElement = document.getElementById('app');

if (appElement) {
    const page = appElement.dataset.page;

    const pages = {
        dashboard: Dashboard,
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
