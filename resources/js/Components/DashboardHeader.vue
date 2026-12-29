<script setup>
defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },

    description: {
        type: String,
        default: 'Selamat datang kembali! Berikut ringkasan aktivitas booking Anda.',
    },
})
</script>

<template>
    <div class="mb-6">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
                {{ title }}
            </h1>

            <p class="text-sm text-gray-500 mt-2">
                {{ description }}
            </p>
        </div>
    </div>
</template>
