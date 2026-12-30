<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
    showSearch: {
        type: Boolean,
        default: false,
    },
})

const search = ref('')
const emit = defineEmits(['search'])

watch(search, (searchTerm) => {
    emit('search', searchTerm)
})
</script>

<template>
    <header class="sticky top-0 z-30 flex min-h-20 items-center justify-between border-b border-emerald-100 bg-white/90 px-4 shadow-sm shadow-emerald-950/5 backdrop-blur md:px-8">
        <div v-if="props.showSearch" class="flex flex-1 items-center gap-4">
            <div class="relative w-full max-w-md">
                <label for="booking-search" class="sr-only">Cari booking terbaru</label>
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true">⌕</span>
                <input
                    id="booking-search"
                    v-model="search"
                    type="search"
                    placeholder="Cari booking terbaru..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm outline-none transition focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-100"
                />
            </div>
        </div>
        <div v-else class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-800">✦</span>
            <div>
                <p class="text-sm font-bold text-emerald-950">RanahStay</p>
                <p class="text-xs text-slate-500">Pusat pemantauan risiko</p>
            </div>
        </div>

        <div class="ml-4 hidden items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-800 sm:flex">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            Sistem aktif
        </div>
    </header>
</template>
