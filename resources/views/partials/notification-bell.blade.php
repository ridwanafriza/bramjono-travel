{{-- Bell notifikasi in-app — dipakai navbar customer & topbar admin.
     Klik item membuka url notif, tombol bawah menandai semua sudah dibaca. --}}
@auth
    @php
        $bellUser = auth()->user();
        $bellUnread = $bellUser->notifications()->whereNull('read_at')->count();
        $bellItems = $bellUser->notifications()->latest()->take(6)->get();
    @endphp

    <div class="notif-bell">
        <button type="button" class="notif-bell-btn" id="notifBellBtn"
            aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false" title="Notifikasi">
            <i data-lucide="bell"></i>
            @if ($bellUnread > 0)
                <span class="notif-badge">{{ $bellUnread > 9 ? '9+' : $bellUnread }}</span>
            @endif
        </button>

        <div class="notif-panel" id="notifBellPanel" hidden>
            <div class="notif-head">
                <strong>Notifikasi</strong>
                @if ($bellUnread > 0)
                    <form method="POST" action="{{ route('notifications.readAll') }}" style="display: inline">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="notif-readall">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            <div class="notif-list">
                @forelse ($bellItems as $notif)
                    <a class="notif-item {{ $notif->read_at ? '' : 'unread' }}"
                        href="{{ $notif->data['url'] ?? route('notifications.index') }}">
                        <span class="notif-item-title">{{ $notif->data['title'] ?? 'Notifikasi' }}</span>
                        <span class="notif-item-msg">{{ $notif->data['message'] ?? '' }}</span>
                        <span class="notif-item-time">{{ $notif->created_at?->locale('id')->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="notif-empty">Belum ada notifikasi.</p>
                @endforelse
            </div>

            <div class="notif-foot">
                <a href="{{ route('notifications.index') }}">Lihat semua notifikasi</a>
            </div>
        </div>
    </div>

    <style>
        .notif-bell {
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .notif-bell-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border: 1px solid var(--line, #e5e7eb);
            border-radius: 50%;
            background: #fff;
            color: var(--ink-2, #374151);
            cursor: pointer;
            padding: 0;
        }

        .notif-bell-btn:hover {
            border-color: var(--brand, #0f766e);
            color: var(--brand, #0f766e);
        }

        .notif-bell-btn svg {
            width: 18px;
            height: 18px;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .notif-panel {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 330px;
            max-width: 84vw;
            background: #fff;
            border: 1px solid var(--line, #e5e7eb);
            border-radius: 12px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .14);
            z-index: 1000;
            overflow: hidden;
        }

        .notif-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px;
            border-bottom: 1px solid var(--line, #e5e7eb);
            font-size: 14px;
        }

        .notif-readall {
            border: 0;
            background: none;
            color: var(--brand, #0f766e);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .notif-list {
            max-height: 320px;
            overflow-y: auto;
        }

        .notif-item {
            display: block;
            padding: 11px 14px;
            border-bottom: 1px solid var(--line, #f1f2f4);
            text-decoration: none;
            color: inherit;
        }

        .notif-item:last-child {
            border-bottom: 0;
        }

        .notif-item:hover {
            background: var(--brand-soft, #f7f8f9);
        }

        .notif-item.unread {
            background: var(--brand-soft, #f0fdfa);
        }

        .notif-item-title {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .notif-item-msg {
            display: block;
            font-size: 12px;
            color: #6b7280;
            line-height: 1.45;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .notif-item-time {
            display: block;
            font-size: 11px;
            color: #9ca3af;
            margin-top: 4px;
        }

        .notif-empty {
            padding: 22px 14px;
            text-align: center;
            font-size: 13px;
            color: #9ca3af;
            margin: 0;
        }

        .notif-foot {
            padding: 10px 14px;
            border-top: 1px solid var(--line, #e5e7eb);
            text-align: center;
            font-size: 13px;
        }

        .notif-foot a {
            color: var(--brand, #0f766e);
            font-weight: 600;
            text-decoration: none;
        }
    </style>

    <script>
        (function () {
            var btn = document.getElementById('notifBellBtn');
            var panel = document.getElementById('notifBellPanel');
            if (!btn || !panel) return;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var willOpen = panel.hasAttribute('hidden');
                if (willOpen) {
                    panel.removeAttribute('hidden');
                } else {
                    panel.setAttribute('hidden', '');
                }
                btn.setAttribute('aria-expanded', String(willOpen));
            });

            document.addEventListener('click', function (e) {
                if (!panel.hasAttribute('hidden') && !panel.contains(e.target) && e.target !== btn) {
                    panel.setAttribute('hidden', '');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        })();
    </script>
@endauth
