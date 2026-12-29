<script setup>
import { ref, watch } from 'vue'

const search = ref('')
const emit = defineEmits(['search'])

watch(search, (searchTerm) => {
    emit('search', searchTerm)
})
</script>

<template>
    <header
        class="h-20 mb-5 bg-white border-b border-gray-200 px-4 md:px-8 flex items-center justify-between"
    >

        <!-- Search -->
        <div class="flex items-center gap-4 flex-1">

            <div class="relative w-full max-w-md">

                <label for="booking-search" class="sr-only">
                    Cari booking terbaru
                </label>

                <span
                    class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"
                    aria-hidden="true"
                >
                    ⌕
                </span>

                <input
                    id="booking-search"
                    v-model="search"
                    type="text"
                    placeholder="Cari booking terbaru..."
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl py-3 pl-11 pr-4 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />

            </div>

        </div>

        <!-- Right Section -->
        <div class="flex items-center gap-4 ml-4">
            <div
                class="hidden sm:flex items-center gap-2 text-sm font-semibold text-emerald-800"
                aria-label="RanahStay"
            >
                <span class="text-xl" aria-hidden="true">⌂</span>
                RanahStay
            </div>
        </div>
    </header>
</template>
