<script setup>
import Sidebar from '../Components/Sidebar.vue'
import Topbar from '../Components/Topbar.vue'

const emit = defineEmits(['search'])
</script>

<template>
    <div class="min-h-screen bg-gray-50 flex">

        <!-- Sidebar -->
        <Sidebar />

        <!-- Main Content -->
        <div class="flex-1 min-w-0 flex flex-col">

            <!-- Topbar -->
            <Topbar @search="emit('search', $event)" />

            <!-- Page Content -->
            <main class="p-4 md:p-6 lg:p-8">
                <slot />
            </main>

        </div>
    </div>
</template>
