<script setup>
import routes from '../routes.js'

const appElement = document.getElementById('app')
const isAuthenticated = appElement?.dataset.authenticated === 'true'
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

const menuItems = [
    {
        name: 'Dashboard',
        icon: '🏠',
        link: routes.dashboard,
    },
    {
        name: 'Booking',
        icon: '📋',
        link: routes.bookings,
    },
    ...(routes.aiAgent ? [{
        name: 'Agen AI',
        icon: '🤖',
        link: routes.aiAgent,
    }] : []),
    {
        name: 'AI Risk Intelligence',
        icon: '🧭',
        link: routes.aiRiskCenter,
    },
    {
        name: 'Peta Risiko',
        icon: '🗺',
        link: routes.riskMap,
    },
    {
        name: 'Kamar & Ketersediaan',
        icon: '🛏',
        link: routes.rooms,
    },
    {
        name: 'Tamu',
        icon: '👥',
        link: routes.guests,
    },
    {
        name: 'Laporan',
        icon: '📊',
        link: routes.reports,
    },
    {
        name: 'Permintaan Tamu',
        icon: '📩',
        link: routes.bookingChangeRequests,
    },
    {
        name: 'Pengaturan',
        icon: '⚙',
        link: routes.settings,
    },
]

function isActive(link) {
    const currentPath = window.location.pathname.replace(/\/+$/, '') || '/'
    const normalizedLink = link.replace(/\/+$/, '') || '/'

    return normalizedLink === '/'
        ? currentPath === '/'
        : currentPath === normalizedLink || currentPath.startsWith(`${normalizedLink}/`)
}
</script>

<template>
    <aside class="sticky top-0 flex h-screen w-16 shrink-0 flex-col overflow-y-auto bg-emerald-950 px-2 py-4 text-white shadow-xl shadow-emerald-950/10 md:w-64 md:px-4 md:py-6">
        <a :href="routes.dashboard" title="RanahStay" class="mb-6 flex items-center justify-center gap-3 border-b border-emerald-800 px-2 pb-6 md:justify-start">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-xl font-bold text-amber-300">🏠</span>
            <span class="hidden md:block">
                <span class="block text-lg font-bold">RanahStay</span>
                <span class="block text-xs text-emerald-100">Sistem Informasi Penginapan</span>
            </span>
        </a>

        <nav aria-label="Navigasi utama" class="flex-1 space-y-2">
            <p class="hidden px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-emerald-200 md:block">Menu Utama</p>

            <a
                v-for="item in menuItems"
                :key="item.name"
                :href="item.link"
                :title="item.name"
                :aria-current="isActive(item.link) ? 'page' : undefined"
                class="flex items-center justify-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition md:justify-start"
                :class="isActive(item.link)
                    ? 'bg-emerald-700 text-white shadow-md shadow-emerald-950/20'
                    : 'text-emerald-100 hover:bg-emerald-800'"
            >
                <span class="w-6 text-center text-xl">{{ item.icon }}</span>
                <span class="hidden md:inline">{{ item.name }}</span>
            </a>
        </nav>

        <form v-if="isAuthenticated" method="POST" :action="routes.logout" class="mt-6 border-t border-emerald-800 pt-4">
            <input type="hidden" name="_token" :value="csrfToken">
            <button type="submit" title="Keluar" class="flex w-full items-center justify-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-red-200 transition hover:bg-emerald-800 md:justify-start">
                <span class="w-6 text-center text-xl">🚪</span>
                <span class="hidden md:inline">Keluar</span>
            </button>
        </form>

        <div class="mt-4 border-t border-emerald-800 pt-4">
            <div class="rounded-xl bg-emerald-900 p-3 md:p-4">
                <p class="hidden text-sm font-semibold text-emerald-50 md:block">RanahStay</p>
                <p class="hidden text-xs text-emerald-100 md:mt-1 md:block">Pengelolaan penginapan</p>
                <span class="mx-auto block w-6 text-center text-xl md:hidden" aria-hidden="true">🏠</span>
            </div>
        </div>
    </aside>
</template>
