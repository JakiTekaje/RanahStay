
<script setup>
import { defineProps, defineEmits } from 'vue';

defineProps({
    actions: {
        type: Array,
        default: () => [
            {
                id: 1,
                title: 'Peta Risiko',
                description: 'Pantau lokasi dan tingkat risiko.',
                icon: '🗺️',
                color: 'bg-emerald-50 text-emerald-700',
            },
            {
                id: 2,
                title: 'Informasi Cuaca',
                description: 'Lihat kondisi cuaca terkini.',
                icon: '🌤️',
                color: 'bg-amber-50 text-amber-700',
            },
            {
                id: 3,
                title: 'Analisis AI',
                description: 'Lihat hasil analisis kecerdasan buatan.',
                icon: '🤖',
                color: 'bg-teal-50 text-teal-700',
            },
            {
                id: 4,
                title: 'Peringatan',
                description: 'Periksa informasi kewaspadaan.',
                icon: '🚨',
                color: 'bg-red-50 text-red-700',
            },
        ],
    },
});

const emit = defineEmits(['action']);

function handleAction(action) {
    emit('action', action);
}
</script>

<template>
    <section class="rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">
                    Quick Navigation
                </p>

                <h2 class="mt-2 text-xl font-bold text-slate-800">
                    Akses Cepat
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Pilih fitur yang ingin kamu akses.
                </p>
            </div>

            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                ⚡
            </div>
        </div>

        <!-- Action List -->
        <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">

            <button
                v-for="action in actions"
                :key="action.id"
                type="button"
                @click="handleAction(action)"
                class="group flex items-center gap-4 rounded-xl border border-slate-100 bg-white p-4 text-left transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50/50 hover:shadow-sm"
            >
                <!-- Icon -->
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-2xl transition group-hover:scale-105"
                    :class="action.color || 'bg-emerald-50 text-emerald-700'"
                >
                    {{ action.icon }}
                </div>

                <!-- Text -->
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-bold text-slate-800">
                        {{ action.title }}
                    </h3>

                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        {{ action.description }}
                    </p>
                </div>

                <!-- Arrow -->
                <span class="text-lg text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-600">
                    →
                </span>
            </button>

        </div>

        <!-- Footer -->
        <div class="mt-5 rounded-xl bg-emerald-50 px-4 py-3">
            <p class="text-xs leading-5 text-emerald-800">
                💡 Gunakan akses cepat untuk menemukan fitur pemantauan RanahStay dengan lebih mudah.
            </p>
        </div>

    </section>
</template>
