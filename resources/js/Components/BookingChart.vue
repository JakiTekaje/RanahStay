<script setup>
import { computed } from 'vue'

const props = defineProps({
    chartData: {
        type: Array,
        default: () => [],
    },
})

const maximumCount = computed(() => Math.max(...props.chartData.map((item) => item.count), 0))
const hasBookings = computed(() => maximumCount.value > 0)

const barHeight = (count) => {
    if (maximumCount.value === 0) {
        return '0%'
    }

    return `${(count / maximumCount.value) * 85}%`
}

const formatDay = (date) => new Intl.DateTimeFormat('id-ID', {
    weekday: 'short',
}).format(new Date(`${date}T00:00:00`))
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">

        <!-- Header -->
        <div class="flex items-center justify-between mb-8">

            <div>
                <h2 class="text-lg font-bold text-gray-800">
                    Tren Booking 7 Hari Terakhir
                </h2>

                <p class="text-sm text-gray-400 mt-1">
                    Jumlah booking yang dibuat setiap hari.
                </p>
            </div>
        </div>

        <!-- Chart -->
        <div
            v-if="hasBookings"
            class="h-64 flex items-end justify-between gap-3 border-b border-gray-200 pb-2"
        >

            <div
                v-for="item in chartData"
                :key="item.date"
                class="flex-1 h-full flex flex-col justify-end items-center group"
            >

                <span
                    class="text-xs text-gray-500 mb-2 opacity-0 group-hover:opacity-100 transition"
                >
                    {{ item.count }}
                </span>

                <div
                    class="w-full max-w-12 bg-blue-500 hover:bg-blue-700 rounded-t-lg transition-all duration-300"
                    :style="{ height: barHeight(item.count) }"
                    :title="`${item.count} booking`"
                ></div>

                <span class="text-xs text-gray-400 mt-3">
                    {{ formatDay(item.date) }}
                </span>

            </div>

        </div>
        <p v-else class="py-12 text-center text-sm text-gray-400">
            Belum ada booking dalam 7 hari terakhir.
        </p>

    </div>
</template>
