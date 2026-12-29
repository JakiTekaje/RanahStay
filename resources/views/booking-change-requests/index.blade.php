@extends('management-layout')

@section('title', 'Permintaan tamu')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Permintaan pembatalan & reschedule</h1>
        <p class="mt-1 text-sm text-slate-500">Tinjau setiap permintaan dari tautan privat sebelum menerapkan perubahan booking.</p>
    </div>

    <div class="space-y-4">
        @forelse ($changeRequests as $changeRequest)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">
                            {{ $changeRequest->action_type === 'cancel' ? 'Pembatalan' : 'Reschedule' }}
                            · {{ $changeRequest->booking->code }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $changeRequest->booking->guest->name }} · {{ $changeRequest->booking->room->name }}
                        </p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $changeRequest->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($changeRequest->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                        {{ ucfirst($changeRequest->status) }}
                    </span>
                </div>

                @if ($changeRequest->action_type === 'cancel')
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Alasan</dt><dd class="mt-1 font-medium">{{ $changeRequest->cancellation_reason === 'disaster' ? 'Bencana alam' : 'Keinginan pribadi' }}</dd></div>
                        <div><dt class="text-slate-500">Persentase refund</dt><dd class="mt-1 font-medium">{{ $changeRequest->refund_percent }}%</dd></div>
                        <div><dt class="text-slate-500">Estimasi refund manual</dt><dd class="mt-1 font-medium">Rp{{ number_format((float) $changeRequest->refund_amount, 0, ',', '.') }}</dd></div>
                    </dl>
                @else
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Check-in baru</dt><dd class="mt-1 font-medium">{{ $changeRequest->new_check_in->format('d-m-Y') }}</dd></div>
                        <div><dt class="text-slate-500">Check-out baru</dt><dd class="mt-1 font-medium">{{ $changeRequest->new_check_out->format('d-m-Y') }}</dd></div>
                        <div><dt class="text-slate-500">Perkiraan total baru</dt><dd class="mt-1 font-medium">Rp{{ number_format((float) $changeRequest->proposed_total, 0, ',', '.') }}</dd></div>
                    </dl>
                @endif

                @if ($changeRequest->status === 'pending')
                    <div class="mt-5 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('booking-change-requests.approve', $changeRequest) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('booking-change-requests.reject', $changeRequest) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Tolak</button>
                        </form>
                    </div>
                @elseif ($changeRequest->action_type === 'cancel' && $changeRequest->status === 'approved' && $changeRequest->refund_status === 'pending_manual')
                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        <p class="text-sm text-amber-800">Transfer refund secara manual, lalu tandai selesai di sini.</p>
                        <form method="POST" action="{{ route('booking-change-requests.refund-processed', $changeRequest) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Tandai refund selesai</button>
                        </form>
                    </div>
                @elseif ($changeRequest->refund_status === 'processed_manual')
                    <p class="mt-4 text-sm text-emerald-700">Refund ditandai selesai {{ $changeRequest->refund_processed_at?->format('d-m-Y H:i') }}.</p>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-10 text-center text-slate-500">Belum ada permintaan dari tamu.</div>
        @endforelse
    </div>

    <div class="mt-5">{{ $changeRequests->links() }}</div>
@endsection
