
<script setup>
import { computed } from 'vue';

const props = defineProps({
    notifications: {
        type: Array,
        default: () => [
            {
                id: 1,
                title: 'Peringatan Cuaca',
                message: 'Terdapat potensi perubahan cuaca di sekitar lokasi pemantauan.',
                time: '5 menit lalu',
                type: 'warning',
                unread: true,
            },
            {
                id: 2,
                title: 'Analisis AI Diperbarui',
                message: 'Sistem telah memperbarui hasil analisis tingkat risiko.',
                time: '15 menit lalu',
                type: 'success',
                unread: true,
            },
            {
                id: 3,
                title: 'Informasi Pemantauan',
                message: 'Data kondisi lingkungan berhasil diperbarui.',
                time: '30 menit lalu',
                type: 'info',
                unread: false,
            },
        ],
    },
});

const emit = defineEmits(['select-notification']);

const unreadCount = computed(() => {
    return props.notifications.filter(item => item.unread).length;
});

function getNotificationStyle(type) {
    const styles = {
        warning: {
            icon: '⚠️',
            background: 'bg-amber-50',
            dot: 'bg-amber-500',
        },
        danger: {
            icon: '🚨',
            background: 'bg-red-50',
            dot: 'bg-red-500',
        },
        success: {
            icon: '✓',
            background: 'bg-emerald-50',
            dot: 'bg-emerald-500',
        },
        info: {
            icon: 'ℹ️',
            background: 'bg-blue-50',
            dot: 'bg-blue-500',
        },
    };

    return styles[type] || styles.info;
}

function selectNotification(notification) {
    emit('select-notification', notification);
}
</script>

<template>
    <section class="rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm">

        <!-- Header -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">
                    Notification Center
                </p>

                <h2 class="mt-2 text-xl font-bold text-slate-800">
                    Notifikasi
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Informasi terbaru dari sistem RanahStay.
                </p>
            </div>

            <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-2xl">
                🔔

                <span
                    v-if="unreadCount > 0"
                    class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"
                >
                    {{ unreadCount }}
                </span>
            </div>
        </div>

        <!-- Notification Count -->
        <div class="mt-5 flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3">
            <span class="text-xs font-medium text-emerald-800">
                Notifikasi belum dibaca
            </span>

            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-emerald-700">
                {{ unreadCount }} baru
            </span>
        </div>

        <!-- Notification List -->
        <div class="mt-5 space-y-3">

            <button
                v-for="notification in notifications"
                :key="notification.id"
                type="button"
                @click="selectNotification(notification)"
                class="flex w-full items-start gap-3 rounded-xl border p-4 text-left transition hover:border-emerald-300 hover:bg-emerald-50/40"
                :class="notification.unread ? 'border-emerald-100 bg-emerald-50/30' : 'border-slate-100 bg-white'"
            >
                <!-- Icon -->
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-lg"
                    :class="getNotificationStyle(notification.type).background"
                >
                    {{ getNotificationStyle(notification.type).icon }}
                </div>

                <!-- Content -->
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-800">
                            {{ notification.title }}
                        </h3>

                        <span
                            v-if="notification.unread"
                            class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                            :class="getNotificationStyle(notification.type).dot"
                        ></span>
                    </div>

                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        {{ notification.message }}
                    </p>

                    <p class="mt-2 text-[11px] font-medium text-slate-400">
                        {{ notification.time }}
                    </p>
                </div>
            </button>

            <!-- Empty State -->
            <div
                v-if="notifications.length === 0"
                class="rounded-xl border border-dashed border-slate-200 py-10 text-center"
            >
                <div class="text-3xl">🔔</div>

                <p class="mt-3 text-sm font-semibold text-slate-700">
                    Belum ada notifikasi
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    Notifikasi terbaru akan muncul di sini.
                </p>
            </div>

        </div>

        <!-- Footer -->
        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-center text-xs text-slate-400">
                Sistem informasi dan pemantauan RanahStay
            </p>
        </div>

    </section>
</template>
