@extends('layouts.app')

@section('title', 'Notifikasi - Bramjono Transwisata')

@section('content')
    <main>
        <section class="page-head">
            <div class="container">
                <span class="eyebrow">Pusat Notifikasi</span>
                <h1>Notifikasi</h1>
                <p>Pengingat pelunasan DP, status pesanan, dan pembaruan lainnya.</p>
            </div>
        </section>

        <section class="section">
            <div class="container" style="max-width: 860px">
                @if ($unreadCount > 0)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; flex-wrap: wrap">
                        <span class="muted">{{ $unreadCount }} notifikasi belum dibaca</span>
                        <form method="POST" action="{{ route('notifications.readAll') }}">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-outline">Tandai semua sudah dibaca</button>
                        </form>
                    </div>
                @endif

                @if ($notifications->isEmpty())
                    <div class="table-wrap">
                        <div style="text-align: center; padding: 48px 16px" class="muted">
                            <i data-lucide="bell-off" style="width: 48px; height: 48px; margin-bottom: 12px; opacity: 0.4"></i>
                            <p>Belum ada notifikasi.</p>
                        </div>
                    </div>
                @else
                    <div style="display: grid; gap: 12px">
                        @foreach ($notifications as $notif)
                            @php
                                $isUnread = $notif->read_at === null;
                                $icon = match ($notif->data['kind'] ?? null) {
                                    'h3', 'h2' => 'alarm-clock',
                                    'hangus', 'hangus_admin' => 'circle-x',
                                    'lunas' => 'circle-check',
                                    'pelunasan_ditolak' => 'shield-alert',
                                    default => 'bell',
                                };
                                $iconColor = match ($notif->data['kind'] ?? null) {
                                    'h3' => '#d97706',
                                    'h2' => '#dc2626',
                                    'hangus', 'hangus_admin', 'pelunasan_ditolak' => '#dc2626',
                                    'lunas' => '#10b981',
                                    default => '#0f766e',
                                };
                            @endphp

                            <div style="display: flex; gap: 14px; padding: 16px; border: 1px solid var(--line);
                                border-radius: 12px; {{ $isUnread ? 'background: var(--brand-soft); border-color: var(--brand);' : 'background: #fff;' }}">
                                <div style="flex-shrink: 0; width: 40px; height: 40px; border-radius: 50%;
                                    display: flex; align-items: center; justify-content: center;
                                    background: {{ $iconColor }}1a; color: {{ $iconColor }}">
                                    <i data-lucide="{{ $icon }}" style="width: 20px; height: 20px"></i>
                                </div>

                                <div style="flex: 1; min-width: 0">
                                    <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px; flex-wrap: wrap">
                                        <strong style="font-size: 15px">
                                            {{ $notif->data['title'] ?? 'Notifikasi' }}
                                            @if ($isUnread)
                                                <span class="badge orange" style="font-size: 10px">Baru</span>
                                            @endif
                                        </strong>
                                        <small class="muted" style="white-space: nowrap">
                                            {{ $notif->created_at?->locale('id')->diffForHumans() }}
                                        </small>
                                    </div>

                                    <p style="margin: 6px 0 0; font-size: 14px; line-height: 1.55; white-space: pre-wrap">
                                        {{ $notif->data['message'] ?? '' }}
                                    </p>

                                    <div style="display: flex; gap: 14px; margin-top: 10px; flex-wrap: wrap; align-items: center">
                                        @if (! empty($notif->data['url']))
                                            <a href="{{ $notif->data['url'] }}" style="font-size: 13px; font-weight: 700">
                                                Buka terkait &rarr;
                                            </a>
                                        @endif

                                        @if ($isUnread)
                                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" style="border: 0; background: none; padding: 0;
                                                    color: var(--muted, #6b7280); font-size: 13px; cursor: pointer">
                                                    Tandai sudah dibaca
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- navigasi halaman: maks 10 notifikasi, tombol di bawah --}}
                    <x-pagination :paginator="$notifications" />
                @endif
            </div>
        </section>
    </main>

    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
@endsection
