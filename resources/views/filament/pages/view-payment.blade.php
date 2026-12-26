@php
    use App\Domain\Payment\Enums\PaymentStatus;
    use App\Domain\Payment\Enums\PaymentType;
    use App\Filament\Support\OrderStatusPresenter;
    use App\Filament\Support\PaymentPresenter;

    $order = $this->order();
    $payments = $this->payments();
    $initial = $payments->filter(fn ($payment) => $payment->type !== PaymentType::Settlement);
    $settlements = $payments->filter(fn ($payment) => $payment->type === PaymentType::Settlement);
    $timezone = config('siwapas.display_timezone');
    $rupiah = fn (?int $amount): string => 'Rp '.number_format((int) $amount, 0, ',', '.');
    $reservation = $order->reservation;

    $sections = [
        [
            'heading' => $order->requiresDownPayment() ? 'DP (uang muka)' : 'Pembayaran',
            'description' => $order->requiresDownPayment()
                ? 'Pembayaran pertama yang mengamankan booking. Nominal DP '.$rupiah($order->dp_amount).' dari harga lunas '.$rupiah($order->subtotal).'.'
                : 'Pembayaran penuh pesanan ini: '.$rupiah($order->subtotal).'.',
            'payments' => $initial,
            'empty' => 'Belum ada pembayaran.',
        ],
    ];

    if ($order->requiresDownPayment()) {
        $sections[] = [
            'heading' => 'Pelunasan',
            'description' => 'Sisa pembayaran '.$rupiah($order->remaining_amount).', dibayar setelah DP terverifikasi. Pelunasan tunai di lokasi dicatat lewat Reservasi Fasilitas, Tandai Lunas.',
            'payments' => $settlements,
            'empty' => 'Belum ada pembayaran pelunasan.',
        ];
    }

    $statusLabels = [
        PaymentStatus::Pending->value => ['Menunggu', 'warning'],
        PaymentStatus::Verified->value => ['Terverifikasi', 'success'],
        PaymentStatus::Rejected->value => ['Ditolak', 'danger'],
    ];
@endphp

<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Pesanan {{ $order->code }}</x-slot>
        <x-slot name="afterHeader">
            <x-filament::badge :color="OrderStatusPresenter::color($order->status)">
                {{ OrderStatusPresenter::label($order->status) }}
            </x-filament::badge>
        </x-slot>

        <dl class="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-gray-500">Penanggung jawab</dt>
                <dd class="font-medium">{{ $order->customer_name }}@if ($order->customer_group) <span class="font-normal text-gray-500">({{ $order->customer_group }})</span>@endif</dd>
            </div>
            <div>
                <dt class="text-gray-500">No. WhatsApp</dt>
                <dd class="font-medium">{{ $order->customer_phone }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Pilihan pembayaran penyewa</dt>
                <dd class="font-medium">
                    {{ $order->payment_preference ? (\App\Domain\Payment\Enums\PaymentPreference::tryFrom($order->payment_preference)?->label() ?? $order->payment_preference) : '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">{{ $reservation ? 'Fasilitas' : 'Pesanan' }}</dt>
                <dd class="font-medium">
                    {{ $reservation?->facility->name ?? $order->eventRegistration?->event->title ?? $order->kind->value }}
                </dd>
            </div>
            @if ($reservation)
                <div>
                    <dt class="text-gray-500">Jadwal sewa</dt>
                    <dd class="font-medium">{{ $reservation->scheduleLabel() }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-gray-500">Harga lunas</dt>
                <dd class="font-medium">{{ $rupiah($order->subtotal) }}</dd>
            </div>
            @if ($order->expires_at && $order->status === \App\Domain\Payment\Enums\OrderStatus::PendingPayment)
                <div>
                    <dt class="text-gray-500">Batas bayar</dt>
                    <dd class="font-medium">{{ $order->expires_at->setTimezone($timezone)->format('d M Y H:i') }} WIB</dd>
                </div>
            @endif
        </dl>
    </x-filament::section>

    @foreach ($sections as $section)
        <x-filament::section :heading="$section['heading']" :description="$section['description']">
            @forelse ($section['payments'] as $payment)
                @php [$statusText, $statusColor] = $statusLabels[$payment->status->value]; @endphp

                <div wire:key="payment-{{ $payment->id }}" class="space-y-4 rounded-xl border border-gray-200 p-4 dark:border-white/10 @if (! $loop->first) mt-4 @endif">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::badge :color="PaymentPresenter::typeColor($payment->type)">
                                {{ PaymentPresenter::typeLabel($payment->type) }}
                            </x-filament::badge>
                            <span class="text-lg font-semibold">{{ $rupiah($payment->expected_amount) }}</span>
                            <x-filament::badge :color="$statusColor">{{ $statusText }}</x-filament::badge>
                        </div>
                        <span class="text-sm text-gray-500">
                            {{ PaymentPresenter::methodLabel($payment->method) }} ·
                            dibuat {{ $payment->created_at?->setTimezone($timezone)->format('d M Y H:i') }}
                        </span>
                    </div>

                    @if ($payment->status === PaymentStatus::Verified)
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Diverifikasi oleh {{ $payment->verifier?->name ?? '-' }}
                            pada {{ $payment->verified_at?->setTimezone($timezone)->format('d M Y H:i') }} WIB.
                        </p>
                    @elseif ($payment->status === PaymentStatus::Rejected)
                        <p class="rounded-lg bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-500/10 dark:text-danger-400">
                            <strong>Ditolak:</strong> {{ $payment->rejection_reason }}
                        </p>
                    @endif

                    <div>
                        <h4 class="mb-2 text-sm font-semibold">Bukti pembayaran</h4>
                        @include('filament.payment-proofs', ['payment' => $payment])
                    </div>

                    <div>
                        <h4 class="mb-2 text-sm font-semibold">Riwayat (dilihat juga oleh penyewa)</h4>
                        <ol class="space-y-2 text-sm">
                            @forelse ($payment->events as $event)
                                <li class="flex gap-3">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-{{ $event->type->color() === 'gray' ? 'gray' : $event->type->color() }}-500"></span>
                                    <div>
                                        <p class="font-medium">{{ $event->type->label() }}</p>
                                        <p class="text-gray-500">
                                            {{ $event->created_at?->setTimezone($timezone)->format('d M Y H:i') }} WIB ·
                                            {{ $event->actor?->name ?? 'Penyewa' }}
                                        </p>
                                        @if ($event->note)
                                            <p class="mt-0.5">“{{ $event->note }}”</p>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="text-gray-500">Belum ada catatan riwayat.</li>
                            @endforelse
                        </ol>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-3 dark:border-white/10">
                        @if ($this->canDecide($payment, $order))
                            <x-filament::button size="sm" color="success" icon="heroicon-o-check-circle" wire:click="mountAction('verify', { payment: {{ $payment->id }} })">Verifikasi</x-filament::button>
                            <x-filament::button size="sm" color="danger" outlined icon="heroicon-o-x-circle" wire:click="mountAction('reject', { payment: {{ $payment->id }} })">Tolak</x-filament::button>
                        @endif
                        @if ($this->canRecordCash($payment, $order))
                            <x-filament::button size="sm" color="success" icon="heroicon-o-banknotes" wire:click="mountAction('cash', { payment: {{ $payment->id }} })">Catat tunai</x-filament::button>
                        @endif
                        @if ($this->canReopen($payment, $order))
                            <x-filament::button size="sm" color="warning" outlined icon="heroicon-o-arrow-uturn-left" wire:click="mountAction('reopen', { payment: {{ $payment->id }} })">Batalkan verifikasi</x-filament::button>
                        @endif
                        @if ($this->canEditReason($payment))
                            <x-filament::button size="sm" color="gray" outlined icon="heroicon-o-pencil-square" wire:click="mountAction('reason', { payment: {{ $payment->id }} })">Ubah alasan</x-filament::button>
                        @endif
                        @if ($payment->status === PaymentStatus::Verified)
                            <x-filament::button size="sm" color="gray" outlined icon="heroicon-o-printer" wire:click="mountAction('receipt', { payment: {{ $payment->id }} })">Cetak struk</x-filament::button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ $section['empty'] }}</p>
            @endforelse
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
