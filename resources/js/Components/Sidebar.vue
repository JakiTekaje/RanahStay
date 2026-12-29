<script setup>
const menuItems = [
    {
        name: 'Dashboard',
        icon: '⌂',
        link: '/dashboard',
    },
    {
        name: 'Booking',
        icon: '▤',
        link: '/bookings',
    },
    {
        name: 'AI Risk Intelligence',
        icon: '✦',
        link: '/ai-risk',
    },
    {
        name: 'Kamar & Ketersediaan',
        icon: '◉',
        link: '/rooms',
    },
    {
        name: 'Tamu',
        icon: '♙',
        link: '/guests',
    },
    {
        name: 'Laporan',
        icon: '▥',
        link: '/reports',
    },
]

const isActive = (link) => {
    return link !== undefined
        && (window.location.pathname === link || window.location.pathname.startsWith(`${link}/`))
}
</script>

<template>
    <aside
        class="w-64 min-h-screen shrink-0 bg-emerald-900 px-4 py-6 text-white flex flex-col"
    >

        <!-- Logo -->
        <div class="border-b border-emerald-800 px-2 pb-6">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-emerald-700 flex items-center justify-center text-amber-300 font-bold text-xl"
                >
                    ⌂
                </div>

                <div>
                    <h1 class="text-lg font-bold text-white">
                        RanahStay
                    </h1>

                    <p class="text-xs text-emerald-100">
                        Intelligent Hospitality
                    </p>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-4 py-6">

            <p
                class="text-xs font-semibold text-emerald-200 uppercase tracking-wider mb-4 px-3"
            >
                Menu Utama
            </p>

            <div class="space-y-2">

                <template v-for="item in menuItems" :key="item.name">
                    <a
                        v-if="item.link"
                        :href="item.link"
                        :aria-current="isActive(item.link) ? 'page' : undefined"
                        class="flex items-center gap-3 px-4 py-3 rounded-xl transition"
                        :class="isActive(item.link)
                            ? 'bg-emerald-700 text-white shadow-md shadow-emerald-950/20'
                            : 'text-emerald-100 hover:bg-emerald-800'"
                    >
                        <span class="text-xl w-6 text-center">{{ item.icon }}</span>
                        <span class="font-medium text-sm">{{ item.name }}</span>
                    </a>

                    <span
                        v-else
                        aria-disabled="true"
                        title="Fitur belum tersedia"
                        class="flex items-center gap-3 px-4 py-3 rounded-xl text-emerald-100/60 cursor-not-allowed"
                    >
                        <span class="text-xl w-6 text-center">{{ item.icon }}</span>
                        <span class="font-medium text-sm">{{ item.name }}</span>
                    </span>
                </template>

            </div>

            <p
                class="text-xs font-semibold text-emerald-200 uppercase tracking-wider mt-8 mb-4 px-3"
            >
                Pengaturan
            </p>

            <a
                href="/settings"
                :aria-current="isActive('/settings') ? 'page' : undefined"
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition"
                :class="isActive('/settings')
                    ? 'bg-emerald-700 text-white shadow-md shadow-emerald-950/20'
                    : 'text-emerald-100 hover:bg-emerald-800'"
            >
                <span class="text-xl w-6 text-center">⚙</span>

                <span class="font-medium text-sm">
                    Pengaturan
                </span>
            </a>

        </nav>

        <!-- Sidebar Footer -->
        <div class="mt-auto border-t border-emerald-800 pt-4">
            <div class="rounded-xl bg-emerald-800 p-4">
                <p class="text-sm font-semibold text-emerald-50">
                    RanahStay
                </p>

                <p class="text-xs text-emerald-100 mt-1">
                    Menjelajah Bersama RanahStay
                </p>
            </div>
        </div>

    </aside>
</template>
