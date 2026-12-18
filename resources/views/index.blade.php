<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clicker Arena</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    <style>
        @keyframes floatUp {
            0% {
                opacity: 1;
                transform: translate(-50%, 0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -65px) scale(1.25);
            }
        }
        .float-plus {
            animation: floatUp 0.65s ease-out forwards;
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col">

<!-- Navbar -->
<header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center font-bold text-white shadow-lg shadow-indigo-500/20">
                C
            </div>
            <div>
                <h1 class="font-bold text-base sm:text-lg leading-tight text-white">Clicker Arena</h1>
                <p class="text-xs text-slate-400">Realtime Multiplayer Leaderboard</p>
            </div>
        </div>

        <div class="flex items-center gap-3 sm:gap-4">
            <div class="text-right hidden sm:block">
                <p class="text-sm font-semibold text-slate-100">{{ $user['username'] }}</p>
                <p class="text-xs text-slate-400">{{ $user['email'] }}</p>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-200 transition cursor-pointer"
                >
                    Logout
                </button>
            </form>
        </div>
    </div>
</header>

<!-- Main Content -->
<main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">
    <div id="error-banner" class="hidden mb-6 rounded-xl border border-rose-500/50 bg-rose-500/10 px-4 py-3 text-sm text-rose-300"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left: Clicker Card -->
        <section class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl flex flex-col items-center text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/30 px-3 py-1 text-xs font-medium text-indigo-300">
                Playing as <strong class="text-indigo-200">{{ $user['username'] }}</strong>
            </span>

            <div class="mt-6">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Your Total Clicks</p>
                <p id="my-clicks-display" class="mt-1 text-5xl sm:text-6xl font-extrabold tracking-tight text-white tabular-nums">
                    {{ number_format($myClicks) }}
                </p>
                <p id="my-rank-display" class="mt-2 text-xs font-medium text-slate-400"></p>
            </div>

            <div class="relative my-8 flex items-center justify-center">
                <button
                    id="clicker-btn"
                    type="button"
                    class="relative select-none w-48 h-48 sm:w-52 sm:h-52 rounded-full bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 hover:from-indigo-400 hover:to-violet-500 active:scale-95 text-white font-extrabold text-2xl tracking-wide shadow-[0_0_50px_-10px_rgba(99,102,241,0.7)] border-4 border-indigo-300/30 transition-transform duration-75 cursor-pointer focus:outline-none focus:ring-4 focus:ring-indigo-500/40"
                >
                    CLICK!
                </button>
                <div id="floating-layer" class="absolute inset-0 pointer-events-none overflow-visible"></div>
            </div>
        </section>

        <!-- Right: Realtime Top 10 Leaderboard -->
        <section class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-white">Top 10 Leaderboard</h2>
                </div>

                <span id="realtime-badge" class="inline-flex items-center gap-2 rounded-full bg-amber-500/10 border border-amber-500/30 px-3 py-1 text-xs font-semibold text-amber-300">
                    <span id="realtime-dot" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span id="realtime-text">CONNECTING</span>
                </span>
            </div>

            <div id="leaderboard-list" class="divide-y divide-slate-800/80">
                <!-- Populated by JS -->
            </div>
        </section>

    </div>
</main>

<script>
    const CURRENT_USER = @json($user);
    const SUPABASE_URL = @json($supabaseUrl);
    const SUPABASE_ANON_KEY = @json($supabaseAnonKey);
    const CLICK_ENDPOINT = @json(route('game.click'));
    const LOGIN_URL = @json(route('login.form'));
    const CSRF_TOKEN = @json(csrf_token());

    let serverClicks = Number(@json($myClicks));
    let inFlightClicks = 0;
    let queuedClicks = 0;
    let isSyncing = false;
    let flushTimer = null;

    let leaderboard = @json($leaderboard).map(row => ({
        id: row.id,
        username: row.username,
        clicks: Number(row.clicks),
        updated_at: row.updated_at || new Date().toISOString()
    }));

    const errorBanner = document.getElementById('error-banner');
    const myClicksEl = document.getElementById('my-clicks-display');
    const myRankEl = document.getElementById('my-rank-display');
    const clickerBtn = document.getElementById('clicker-btn');
    const floatingLayer = document.getElementById('floating-layer');
    const leaderboardListEl = document.getElementById('leaderboard-list');
    const realtimeBadge = document.getElementById('realtime-badge');
    const realtimeDot = document.getElementById('realtime-dot');
    const realtimeText = document.getElementById('realtime-text');

    function showError(msg) {
        errorBanner.textContent = msg;
        errorBanner.classList.remove('hidden');
    }

    function hideError() {
        errorBanner.classList.add('hidden');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function sortAndTrimLeaderboard() {
        leaderboard.sort((a, b) => {
            if (b.clicks !== a.clicks) return b.clicks - a.clicks;
            return new Date(a.updated_at).getTime() - new Date(b.updated_at).getTime();
        });
        leaderboard = leaderboard.slice(0, 10);
    }

    function renderMyStats() {
        const displayedTotal = serverClicks + inFlightClicks + queuedClicks;
        myClicksEl.textContent = displayedTotal.toLocaleString();

        const myIndex = leaderboard.findIndex(p => p.id === CURRENT_USER.id);
        if (myIndex !== -1) {
            myRankEl.textContent = `Current Rank: #${myIndex + 1} on Top 10`;
            myRankEl.className = 'mt-2 text-xs font-semibold text-emerald-400';
        } else {
            myRankEl.textContent = 'Keep clicking to enter the Top 10!';
            myRankEl.className = 'mt-2 text-xs font-medium text-slate-400';
        }
    }

    function renderLeaderboard(highlightedId = null) {
        sortAndTrimLeaderboard();

        if (leaderboard.length === 0) {
            leaderboardListEl.innerHTML = `
                <div class="px-6 py-12 text-center text-sm text-slate-400">
                    No players on the leaderboard yet. Be the first to click!
                </div>
            `;
            renderMyStats();
            return;
        }

        leaderboardListEl.innerHTML = leaderboard.map((player, index) => {
            const rank = index + 1;
            const isMe = player.id === CURRENT_USER.id;
            const isHighlighted = player.id === highlightedId;

            let rankBadgeClass = 'bg-slate-800 text-slate-300 border-slate-700';
            if (rank === 1) rankBadgeClass = 'bg-amber-500/20 text-amber-300 border-amber-400/40';
            else if (rank === 2) rankBadgeClass = 'bg-slate-300/20 text-slate-200 border-slate-300/40';
            else if (rank === 3) rankBadgeClass = 'bg-orange-500/20 text-orange-300 border-orange-400/40';

            const rowBg = isHighlighted
                ? 'bg-indigo-500/20'
                : (isMe ? 'bg-indigo-500/10' : 'hover:bg-slate-800/40');

            return `
                <div class="px-6 py-3.5 flex items-center justify-between gap-4 transition-colors duration-300 ${rowBg}">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="w-8 h-8 shrink-0 rounded-lg border flex items-center justify-center text-xs font-bold ${rankBadgeClass}">
                            #${rank}
                        </span>
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-semibold text-sm sm:text-base text-slate-100 truncate">
                                ${escapeHtml(player.username)}
                            </span>
                            ${isMe ? '<span class="shrink-0 rounded bg-indigo-500/20 border border-indigo-400/40 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-indigo-300">You</span>' : ''}
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-bold text-base sm:text-lg text-white tabular-nums">
                            ${Number(player.clicks).toLocaleString()}
                        </span>
                        <span class="ml-1 text-xs text-slate-400">clicks</span>
                    </div>
                </div>
            `;
        }).join('');

        renderMyStats();
    }

    function upsertLeaderboardEntry(row) {
        const entry = {
            id: row.id,
            username: row.username,
            clicks: Number(row.clicks),
            updated_at: row.updated_at || new Date().toISOString()
        };

        const existingIndex = leaderboard.findIndex(p => p.id === entry.id);
        const minClicks = leaderboard.length === 10 ? leaderboard[9].clicks : 0;

        if (existingIndex !== -1) {
            if (entry.clicks < leaderboard[existingIndex].clicks) {
                if (entry.id !== CURRENT_USER.id) {
                    fetchTop10();
                }
                return;
            }
            leaderboard[existingIndex] = entry;
            renderLeaderboard(entry.id);
        } else if (leaderboard.length < 10 || entry.clicks >= minClicks) {
            leaderboard.push(entry);
            renderLeaderboard(entry.id);
        }
    }

    function spawnFloatingPlusOne(clientX, clientY) {
        const rect = clickerBtn.getBoundingClientRect();
        const x = clientX ? (clientX - rect.left) : rect.width / 2;
        const y = clientY ? (clientY - rect.top) : rect.height / 2;

        const el = document.createElement('span');
        el.textContent = '+1';
        el.className = 'float-plus absolute font-extrabold text-lg text-indigo-200 drop-shadow';
        el.style.left = `${x}px`;
        el.style.top = `${y}px`;
        floatingLayer.appendChild(el);

        setTimeout(() => el.remove(), 650);
    }

    async function flushClicks() {
        if (isSyncing || queuedClicks === 0) return;

        const batch = Math.min(queuedClicks, 50);
        queuedClicks -= batch;
        inFlightClicks += batch;
        isSyncing = true;
        let shouldContinue = false;

        try {
            const response = await fetch(CLICK_ENDPOINT, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ amount: batch })
            });

            if (response.status === 401) {
                window.location.href = LOGIN_URL;
                return;
            }

            if (!response.ok) {
                const errBody = await response.json().catch(() => ({}));
                inFlightClicks -= batch;
                queuedClicks += batch;
                showError(errBody.message || `Click failed (HTTP ${response.status}).`);
                renderMyStats();
                return;
            }

            hideError();
            const data = await response.json();
            inFlightClicks -= batch;
            serverClicks = Math.max(serverClicks, Number(data.clicks));
            shouldContinue = true;

            upsertLeaderboardEntry({
                id: CURRENT_USER.id,
                username: CURRENT_USER.username,
                clicks: serverClicks,
                updated_at: new Date().toISOString()
            });
            renderMyStats();
        } catch (err) {
            inFlightClicks -= batch;
            queuedClicks += batch;
            showError('Network error while saving click.');
            renderMyStats();
        } finally {
            isSyncing = false;
            if (shouldContinue && queuedClicks > 0) {
                flushClicks();
            }
        }
    }

    clickerBtn.addEventListener('click', (e) => {
        e.preventDefault();
        queuedClicks += 1;
        renderMyStats();
        spawnFloatingPlusOne(e.clientX, e.clientY);

        if (queuedClicks >= 15) {
            clearTimeout(flushTimer);
            flushClicks();
        } else {
            clearTimeout(flushTimer);
            flushTimer = setTimeout(flushClicks, 120);
        }
    });

    // Initialize Supabase Realtime for the Top 10 Leaderboard
    const supabaseClient = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY, {
        auth: {
            persistSession: false,
            autoRefreshToken: false
        }
    });

    async function fetchTop10() {
        const { data, error } = await supabaseClient
            .from('players')
            .select('id, username, clicks, updated_at')
            .order('clicks', { ascending: false })
            .order('updated_at', { ascending: true })
            .limit(10);

        if (!error && Array.isArray(data)) {
            leaderboard = data.map(row => ({
                id: row.id,
                username: row.username,
                clicks: Number(row.clicks),
                updated_at: row.updated_at
            }));
            renderLeaderboard();
        }
    }

    function updateRealtimeBadge(status) {
        if (status === 'SUBSCRIBED') {
            realtimeBadge.className = 'inline-flex items-center gap-2 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-3 py-1 text-xs font-semibold text-emerald-300';
            realtimeDot.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse';
            realtimeText.textContent = 'LIVE';
        } else if (status === 'CHANNEL_ERROR' || status === 'TIMED_OUT' || status === 'CLOSED') {
            realtimeBadge.className = 'inline-flex items-center gap-2 rounded-full bg-rose-500/10 border border-rose-500/30 px-3 py-1 text-xs font-semibold text-rose-300';
            realtimeDot.className = 'w-2 h-2 rounded-full bg-rose-400';
            realtimeText.textContent = 'DISCONNECTED';
        } else {
            realtimeBadge.className = 'inline-flex items-center gap-2 rounded-full bg-amber-500/10 border border-amber-500/30 px-3 py-1 text-xs font-semibold text-amber-300';
            realtimeDot.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
            realtimeText.textContent = 'CONNECTING';
        }
    }

    supabaseClient
        .channel('public:players:leaderboard')
        .on(
            'postgres_changes',
            { event: '*', schema: 'public', table: 'players' },
            (payload) => {
                if (payload.eventType === 'DELETE') {
                    fetchTop10();
                    return;
                }

                const newRow = payload.new;
                if (!newRow) return;

                if (newRow.id === CURRENT_USER.id) {
                    if (inFlightClicks === 0 && queuedClicks === 0) {
                        serverClicks = Math.max(serverClicks, Number(newRow.clicks));
                        renderMyStats();
                    }
                    if (Number(newRow.clicks) < serverClicks) {
                        return;
                    }
                }

                upsertLeaderboardEntry(newRow);
            }
        )
        .subscribe((status) => {
            updateRealtimeBadge(status);
        });

    // Initial render
    renderLeaderboard();
</script>

</body>
</html>