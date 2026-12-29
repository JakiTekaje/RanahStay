<script setup>
defineProps({
    bookings: {
        type: Array,
        default: () => [],
    },
    searchTerm: {
        type: String,
        default: '',
    },
})

const statusClass = (status) => {
    const statuses = {
        confirmed: {
            label: 'Dikonfirmasi',
            className: 'bg-blue-100 text-blue-700',
        },
        checked_in: {
            label: 'Sedang Menginap',
            className: 'bg-green-100 text-green-700',
        },
        pending: {
            label: 'Menunggu',
            className: 'bg-yellow-100 text-yellow-700',
        },
        cancelled: {
            label: 'Dibatalkan',
            className: 'bg-red-100 text-red-700',
        },
        canceled: {
            label: 'Dibatalkan',
            className: 'bg-red-100 text-red-700',
        },
    }

    return statuses[status] || {
        label: status.replaceAll('_', ' '),
        className: 'bg-gray-100 text-gray-600',
    }
}

const formatDate = (date) => new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
}).format(new Date(`${date}T00:00:00`))

const formatCurrency = (amount) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(amount)
</script>

<template>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">

        <!-- Header -->
        <div
            class="p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
        >
            <div>
                <h2 class="text-lg font-bold text-gray-800">
                    Booking Terbaru
                </h2>

                <p class="text-sm text-gray-400 mt-1">
                    Daftar transaksi booking terbaru.
                </p>
            </div>

        </div>

        <!-- Table -->
        <div class="overflow-x-auto">

            <table class="w-full text-left">

                <thead class="bg-gray-50 border-y border-gray-100">

                    <tr>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Kode Booking
                        </th>

                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Nama Tamu
                        </th>

                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Kamar
                        </th>

                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Check-in
                        </th>

                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Total
                        </th>

                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">
                            Status
                        </th>
                    </tr>

                </thead>

                <tbody class="divide-y divide-gray-100">

                    <tr
                        v-for="booking in bookings"
                        :key="booking.code"
                        class="hover:bg-gray-50 transition"
                    >
                        <td class="px-6 py-5 text-sm font-semibold text-blue-600">
                            {{ booking.code }}
                        </td>

                        <td class="px-6 py-5">
                            <p class="text-sm font-semibold text-gray-800">
                                {{ booking.guestName }}
                            </p>
                        </td>

                        <td class="px-6 py-5 text-sm text-gray-500">
                            {{ booking.roomName }}
                        </td>

                        <td class="px-6 py-5 text-sm text-gray-500">
                            {{ formatDate(booking.checkIn) }}
                        </td>

                        <td class="px-6 py-5 text-sm font-semibold text-gray-800">
                            {{ formatCurrency(booking.total) }}
                        </td>

                        <td class="px-6 py-5">
                            <span
                                class="px-3 py-1.5 rounded-full text-xs font-semibold"
                                :class="statusClass(booking.status).className"
                            >
                                {{ statusClass(booking.status).label }}
                            </span>
                        </td>
                    </tr>

                    <tr v-if="bookings.length === 0">
                        <td
                            colspan="6"
                            class="px-6 py-10 text-center text-sm text-gray-400"
                        >
                            {{ searchTerm ? 'Tidak ada booking yang cocok.' : 'Belum ada data booking.' }}
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </div>
</template>
