<script setup>
import Sidebar from '../Components/Sidebar.vue'
import Topbar from '../Components/Topbar.vue'
</script>

<template>
    <div class="flex min-h-screen bg-[#f7f9f8]">
        <Sidebar />
        <div class="flex min-w-0 flex-1 flex-col">
            <Topbar />
            <main class="min-w-0 flex-1 p-4 md:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
