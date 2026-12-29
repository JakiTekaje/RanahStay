<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: [Number, String],
        required: true,
    },
    description: {
        type: String,
        required: true,
    },
    icon: {
        type: String,
        required: true,
    },
    color: {
        type: String,
        default: 'blue',
    },
})
</script>

<template>
    <div
        class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition"
    >

        <div class="flex items-center justify-between">

            <div>
                <p class="text-sm font-medium text-gray-500">
                    {{ title }}
                </p>

                <h2 class="text-2xl font-bold text-gray-800 mt-3">
                    {{ value }}
                </h2>
            </div>

            <div
                class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl"
                :class="{
                    'bg-blue-100 text-blue-600': color === 'blue',
                    'bg-green-100 text-green-600': color === 'green',
                    'bg-orange-100 text-orange-600': color === 'orange',
                    'bg-purple-100 text-purple-600': color === 'purple',
                }"
            >
                {{ icon }}
            </div>

        </div>

        <div class="mt-5">
            <span class="text-xs text-gray-400">
                {{ description }}
            </span>
        </div>

    </div>
</template>
