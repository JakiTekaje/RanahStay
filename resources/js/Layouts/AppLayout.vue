<script setup>
import Sidebar from '../Components/Sidebar.vue'
import Topbar from '../Components/Topbar.vue'

const props = defineProps({
    showSearch: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['search'])
</script>

<template>
    <div class="flex min-h-screen bg-[#f4f8f6]">
        <Sidebar />
        <div class="flex min-w-0 flex-1 flex-col">
            <Topbar :show-search="props.showSearch" @search="emit('search', $event)" />
            <main class="min-w-0 flex-1 p-4 md:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
