
<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        default: 'Peringatan Kondisi Lingkungan',
    },
    message: {
        type: String,
        default: 'Tetap waspada terhadap perubahan kondisi lingkungan di sekitar lokasi.',
    },
    level: {
        type: String,
        default: 'warning',
    },
});

const alertStyle = computed(() => {
    const styles = {
        danger: {
            container: 'border-red-200 bg-red-50',
            icon: 'bg-red-100 text-red-600',
            label: 'BAHAYA',
            labelStyle: 'bg-red-100 text-red-700',
            heading: 'text-red-900',
            description: 'text-red-800',
            symbol: '🚨',
        },
        warning: {
            container: 'border-amber-200 bg-amber-50',
            icon: 'bg-amber-100 text-amber-600',
            label: 'PERINGATAN',
            labelStyle: 'bg-amber-100 text-amber-700',
            heading: 'text-amber-900',
            description: 'text-amber-800',
            symbol: '⚠️',
        },
        info: {
            container: 'border-emerald-200 bg-emerald-50',
            icon: 'bg-emerald-100 text-emerald-700',
            label: 'INFORMASI',
            labelStyle: 'bg-emerald-100 text-emerald-700',
            heading: 'text-emerald-900',
            description: 'text-emerald-800',
            symbol: 'ℹ️',
        },
    };

    return styles[props.level] || styles.warning;
});
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-2xl border p-5 shadow-sm sm:flex-row sm:items-start"
        :class="alertStyle.container"
    >
        <!-- Alert Icon -->
        <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-2xl"
            :class="alertStyle.icon"
        >
            {{ alertStyle.symbol }}
        </div>

        <!-- Alert Content -->
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h3
                    class="text-base font-bold"
                    :class="alertStyle.heading"
                >
                    {{ title }}
                </h3>

                <span
                    class="rounded-full px-3 py-1 text-[10px] font-bold tracking-wider"
                    :class="alertStyle.labelStyle"
                >
                    {{ alertStyle.label }}
                </span>
            </div>

            <p
                class="mt-2 text-sm leading-6"
                :class="alertStyle.description"
            >
                {{ message }}
            </p>

            <div class="mt-4 flex items-center gap-2 text-xs font-medium"
                :class="alertStyle.description"
            >
                <span>●</span>
                <span>Informasi pemantauan RanahStay</span>
            </div>
        </div>
    </section>
</template>
