<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DormTrack — Room Allocation System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@300;400;500&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<style>
/* ── CSS Variables ─────────────────────────────────────────────────────── */
:root {
  --bg:        #0d0f14;
  --surface:   #141720;
  --surface2:  #1c2030;
  --surface3:  #222638;
  --border:    #252a3a;
  --accent:    #4f8ef7;
  --accent2:   #a78bfa;
  --success:   #34d399;
  --warning:   #fbbf24;
  --danger:    #f87171;
  --text:      #e8ecf4;
  --text-dim:  #8b93a8;
  --text-mute: #4a5168;
  --mono:      'DM Mono', monospace;
  --sans:      'DM Sans', sans-serif;
  --display:   'Syne', sans-serif;
  --radius:    10px;
  --radius-lg: 16px;
  --shadow:    0 8px 32px rgba(0,0,0,.45);
  --sidebar-w: 248px;
}

/* ── Reset ─────────────────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  font-family: var(--sans);
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  overflow-x: hidden;
}

/* ── Sidebar ───────────────────────────────────────────────────────────── */
.sidebar {
  width: var(--sidebar-w);
  min-height: 100vh;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 100;
}
.sidebar-logo {
  padding: 28px 24px 20px;
  border-bottom: 1px solid var(--border);
}
.sidebar-logo h1 {
  font-family: var(--display);
  font-size: 1.4rem;
  font-weight: 800;
  letter-spacing: -.5px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.sidebar-logo span {
  font-family: var(--mono);
  font-size: .62rem;
  color: var(--text-mute);
  letter-spacing: 2px;
  text-transform: uppercase;
  display: block;
  margin-top: 3px;
}
.nav { flex: 1; padding: 16px 12px; }
.nav-section {
  font-family: var(--mono);
  font-size: .6rem;
  letter-spacing: 2px;
  color: var(--text-mute);
  text-transform: uppercase;
  padding: 14px 12px 6px;
}
.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: var(--radius);
  cursor: pointer;
  font-size: .875rem;
  font-weight: 400;
  color: var(--text-dim);
  transition: all .18s;
  border: none; background: none; width: 100%; text-align: left;
  position: relative;
}
.nav-item:hover { background: var(--surface2); color: var(--text); }
.nav-item.active {
  background: rgba(79,142,247,.12);
  color: var(--accent);
  font-weight: 500;
}
.nav-item.active::before {
  content: '';
  position: absolute;
  left: 0; top: 20%; bottom: 20%;
  width: 3px;
  background: var(--accent);
  border-radius: 0 4px 4px 0;
}
.nav-icon { width: 17px; height: 17px; flex-shrink: 0; }
.sidebar-footer {
  padding: 16px 20px;
  border-top: 1px solid var(--border);
  font-family: var(--mono);
  font-size: .68rem;
  color: var(--text-mute);
  display: flex;
  align-items: center;
  gap: 8px;
}
.sidebar-footer .dot {
  width: 7px; height: 7px;
  background: var(--success);
  border-radius: 50%;
  display: inline-block;
  box-shadow: 0 0 6px var(--success);
}

/* ── Main ──────────────────────────────────────────────────────────────── */
.main {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}
.topbar {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 15px 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky; top: 0; z-index: 50;
  backdrop-filter: blur(8px);
}
.topbar-left { display: flex; align-items: center; gap: 14px; }
.topbar-title {
  font-family: var(--display);
  font-size: 1.05rem;
  font-weight: 700;
}
.topbar-badge {
  font-family: var(--mono);
  font-size: .68rem;
  background: rgba(79,142,247,.12);
  color: var(--accent);
  border: 1px solid rgba(79,142,247,.25);
  padding: 3px 10px;
  border-radius: 999px;
}
.topbar-time {
  font-family: var(--mono);
  font-size: .72rem;
  color: var(--text-mute);
}
.page-content { padding: 28px 32px; display: none; }
.page-content.active { display: block; }

/* ── Stats cards ───────────────────────────────────────────────────────── */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 14px;
  margin-bottom: 28px;
}
.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 20px 22px;
  position: relative;
  overflow: hidden;
  transition: border-color .2s, transform .15s;
  cursor: default;
}
.stat-card:hover { border-color: var(--text-mute); transform: translateY(-2px); }
.stat-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 2px;
  border-radius: 2px 2px 0 0;
}
.stat-card.blue::before   { background: var(--accent); }
.stat-card.purple::before { background: var(--accent2); }
.stat-card.green::before  { background: var(--success); }
.stat-card.yellow::before { background: var(--warning); }
.stat-card.red::before    { background: var(--danger); }
.stat-icon {
  width: 34px; height: 34px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 12px;
}
.stat-card.blue   .stat-icon { background: rgba(79,142,247,.12); color: var(--accent); }
.stat-card.purple .stat-icon { background: rgba(167,139,250,.12); color: var(--accent2); }
.stat-card.green  .stat-icon { background: rgba(52,211,153,.12); color: var(--success); }
.stat-card.yellow .stat-icon { background: rgba(251,191,36,.12); color: var(--warning); }
.stat-card.red    .stat-icon { background: rgba(248,113,113,.12); color: var(--danger); }
.stat-label {
  font-family: var(--mono);
  font-size: .65rem;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  color: var(--text-mute);
  margin-bottom: 6px;
}
.stat-value {
  font-family: var(--display);
  font-size: 2rem;
  font-weight: 800;
  line-height: 1;
}
.stat-sub { font-size: .76rem; color: var(--text-dim); margin-top: 5px; }

/* ── Section header ────────────────────────────────────────────────────── */
.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 18px;
}
.section-title {
  font-family: var(--display);
  font-size: 1.1rem;
  font-weight: 700;
}
.section-sub {
  font-size: .8rem;
  color: var(--text-mute);
  margin-top: 2px;
}

/* ── Buttons ───────────────────────────────────────────────────────────── */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: var(--radius);
  font-size: .82rem;
  font-weight: 500;
  cursor: pointer;
  border: none;
  transition: all .18s;
  font-family: var(--sans);
  white-space: nowrap;
}
.btn-primary { background: var(--accent); color: #fff; }
.btn-primary:hover { background: #6fa0f9; box-shadow: 0 0 16px rgba(79,142,247,.35); }
.btn-danger  { background: rgba(248,113,113,.12); color: var(--danger); border: 1px solid rgba(248,113,113,.25); }
.btn-danger:hover  { background: rgba(248,113,113,.22); }
.btn-ghost   { background: var(--surface2); color: var(--text-dim); border: 1px solid var(--border); }
.btn-ghost:hover   { color: var(--text); border-color: var(--text-mute); }
.btn-sm { padding: 5px 10px; font-size: .76rem; }

/* ── Table ─────────────────────────────────────────────────────────────── */
.table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
}
table { width: 100%; border-collapse: collapse; }
thead th {
  background: var(--surface2);
  padding: 11px 16px;
  text-align: left;
  font-family: var(--mono);
  font-size: .68rem;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  color: var(--text-mute);
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}
tbody tr {
  border-bottom: 1px solid var(--border);
  transition: background .12s;
}
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: var(--surface2); }
tbody td {
  padding: 11px 16px;
  font-size: .84rem;
  color: var(--text-dim);
  vertical-align: middle;
}
tbody td:first-child { color: var(--text); font-weight: 500; }
.td-actions { display: flex; gap: 6px; }

/* ── Badge ─────────────────────────────────────────────────────────────── */
.badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 9px;
  border-radius: 999px;
  font-family: var(--mono);
  font-size: .65rem;
  font-weight: 500;
  letter-spacing: .4px;
}
.badge-green  { background: rgba(52,211,153,.1);  color: var(--success); border: 1px solid rgba(52,211,153,.25); }
.badge-red    { background: rgba(248,113,113,.1); color: var(--danger);  border: 1px solid rgba(248,113,113,.25); }
.badge-yellow { background: rgba(251,191,36,.1);  color: var(--warning); border: 1px solid rgba(251,191,36,.25); }
.badge-blue   { background: rgba(79,142,247,.1);  color: var(--accent);  border: 1px solid rgba(79,142,247,.25); }
.badge-purple { background: rgba(167,139,250,.1); color: var(--accent2); border: 1px solid rgba(167,139,250,.25); }

/* ── Modal ─────────────────────────────────────────────────────────────── */
.modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,.7);
  backdrop-filter: blur(6px);
  z-index: 200;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.modal-overlay.open { display: flex; }
.modal {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  width: 560px;
  max-width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: var(--shadow);
  animation: slideUp .22s ease;
}
@keyframes slideUp {
  from { transform: translateY(28px); opacity: 0; }
  to   { transform: translateY(0);    opacity: 1; }
}
.modal-header {
  padding: 22px 24px 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.modal-title {
  font-family: var(--display);
  font-size: 1.05rem;
  font-weight: 700;
}
.modal-close {
  background: var(--surface2); border: 1px solid var(--border);
  cursor: pointer; color: var(--text-mute);
  font-size: 1rem; line-height: 1;
  transition: all .15s; border-radius: 6px;
  width: 28px; height: 28px;
  display: flex; align-items: center; justify-content: center;
}
.modal-close:hover { color: var(--text); background: var(--surface3); }
.modal-body { padding: 20px 24px 24px; }
.modal-divider {
  height: 1px;
  background: var(--border);
  margin: 16px 0;
}

/* ── Form ──────────────────────────────────────────────────────────────── */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group.full { grid-column: 1 / -1; }
label {
  font-family: var(--mono);
  font-size: .67rem;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: var(--text-mute);
}
label .req { color: var(--danger); margin-left: 2px; }
input, select, textarea {
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 9px 12px;
  font-size: .84rem;
  color: var(--text);
  font-family: var(--sans);
  transition: border-color .18s, box-shadow .18s;
  width: 100%;
  outline: none;
}
input:focus, select:focus, textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(79,142,247,.12);
}
input::placeholder { color: var(--text-mute); }
select option { background: var(--surface2); }
textarea { resize: vertical; min-height: 72px; }
.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--border);
}

/* ── Toast ─────────────────────────────────────────────────────────────── */
.toast-container {
  position: fixed;
  bottom: 24px; right: 24px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
  pointer-events: none;
}
.toast {
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 12px 18px;
  font-size: .84rem;
  font-family: var(--sans);
  display: flex;
  align-items: center;
  gap: 10px;
  box-shadow: var(--shadow);
  animation: toastIn .22s ease;
  max-width: 320px;
  pointer-events: all;
}
@keyframes toastIn {
  from { transform: translateX(60px); opacity: 0; }
  to   { transform: translateX(0);    opacity: 1; }
}
.toast.success { border-left: 3px solid var(--success); }
.toast.error   { border-left: 3px solid var(--danger); }

/* ── Loading ───────────────────────────────────────────────────────────── */
.loading {
  display: flex; align-items: center; justify-content: center;
  padding: 48px; color: var(--text-mute);
  font-family: var(--mono); font-size: .78rem; gap: 10px;
}
.spinner {
  width: 18px; height: 18px;
  border: 2px solid var(--border);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin .7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── Empty / Error state ───────────────────────────────────────────────── */
.empty-state {
  text-align: center; padding: 56px 24px;
  color: var(--text-mute);
}
.empty-state svg { margin-bottom: 12px; opacity: .35; }
.empty-state p { font-size: .84rem; }

/* ── Search + Toolbar ──────────────────────────────────────────────────── */
.toolbar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.search-bar { position: relative; }
.search-bar input { padding-left: 34px; width: 220px; }
.search-bar svg {
  position: absolute; left: 10px; top: 50%;
  transform: translateY(-50%);
  color: var(--text-mute); pointer-events: none;
}

/* ── Progress bar (occupancy) ──────────────────────────────────────────── */
.progress-wrap { background: var(--surface3); border-radius: 999px; height: 5px; margin-top: 8px; overflow: hidden; }
.progress-bar  { height: 100%; border-radius: 999px; transition: width .6s ease; }

/* ── Skeleton loader ───────────────────────────────────────────────────── */
.skeleton {
  background: linear-gradient(90deg, var(--surface2) 25%, var(--surface3) 50%, var(--surface2) 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s infinite;
  border-radius: 6px;
  height: 1.4em;
}
@keyframes shimmer { from { background-position: 200% 0; } to { background-position: -200% 0; } }
</style>
</head>
<body>

<!-- ══ SIDEBAR ═══════════════════════════════════════════════════════════════ -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <h1>DormTrack</h1>
    <span>Room Allocation System</span>
  </div>
  <nav class="nav">
    <div class="nav-section">Overview</div>
    <button class="nav-item active" onclick="navigate('dashboard')">
      <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>
      </svg>
      Dashboard
    </button>

    <div class="nav-section">Management</div>
    <button class="nav-item" onclick="navigate('dormitories')">
      <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path d="M3 21V8l9-5 9 5v13"/><path d="M9 21V12h6v9"/>
      </svg>
      Dormitories
    </button>
    <button class="nav-item" onclick="navigate('rooms')">
      <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>
      </svg>
      Rooms
    </button>
    <button class="nav-item" onclick="navigate('tenants')">
      <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2"/>
        <path d="M16 3.13a4 4 0 010 7.75M21 21v-2a4 4 0 00-3-3.87"/>
      </svg>
      Tenants
    </button>
    <button class="nav-item" onclick="navigate('allocations')">
      <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
        <rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>
      </svg>
      Allocations
    </button>
  </nav>
  <div class="sidebar-footer">
    <span class="dot"></span> v2.0 &nbsp;·&nbsp; DormTrack
  </div>
</aside>

<!-- ══ MAIN ══════════════════════════════════════════════════════════════════ -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <span class="topbar-title" id="topbar-title">Dashboard</span>
      <span class="topbar-badge" id="topbar-badge">Overview</span>
    </div>
    <span class="topbar-time" id="topbar-time"></span>
  </header>

  <!-- ── Dashboard ──────────────────────────────────────────────────────── -->
  <div class="page-content active" id="page-dashboard">
    <div class="stats-grid">
      <div class="stat-card blue">
        <div class="stat-icon">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
        </div>
        <div class="stat-label">Total Rooms</div>
        <div class="stat-value" id="stat-total-rooms">—</div>
        <div class="stat-sub">across all dormitories</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-label">Available</div>
        <div class="stat-value" id="stat-available">—</div>
        <div class="stat-sub">rooms with open slots</div>
      </div>
      <div class="stat-card purple">
        <div class="stat-icon">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2"/></svg>
        </div>
        <div class="stat-label">Tenants</div>
        <div class="stat-value" id="stat-tenants">—</div>
        <div class="stat-sub">registered residents</div>
      </div>
      <div class="stat-card yellow">
        <div class="stat-icon">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
        </div>
        <div class="stat-label">Active Allocations</div>
        <div class="stat-value" id="stat-allocs">—</div>
        <div class="stat-sub">current occupancies</div>
      </div>
      <div class="stat-card red">
        <div class="stat-icon">
          <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
        </div>
        <div class="stat-label">Occupancy Rate</div>
        <div class="stat-value" id="stat-occupancy">—</div>
        <div class="progress-wrap"><div class="progress-bar" id="stat-occ-bar" style="width:0%;background:var(--danger)"></div></div>
      </div>
    </div>

    <div class="section-header">
      <div>
        <div class="section-title">Recent Allocations</div>
        <div class="section-sub">Latest room assignments across all dormitories</div>
      </div>
    </div>
    <div class="table-wrap" id="dash-alloc-table">
      <div class="loading"><div class="spinner"></div> Loading recent allocations…</div>
    </div>
  </div>

  <!-- ── Dormitories ─────────────────────────────────────────────────────── -->
  <div class="page-content" id="page-dormitories">
    <div class="section-header">
      <div>
        <div class="section-title">Dormitories</div>
        <div class="section-sub">Manage all dormitory buildings</div>
      </div>
      <div class="toolbar">
        <div class="search-bar">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="text" placeholder="Search dormitories…" oninput="filterTable('dorm-table',this.value)">
        </div>
        <button class="btn btn-primary" onclick="openModal('dormitory')">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Add Dormitory
        </button>
      </div>
    </div>
    <div class="table-wrap" id="dorm-table-wrap">
      <div class="loading"><div class="spinner"></div> Loading…</div>
    </div>
  </div>

  <!-- ── Rooms ───────────────────────────────────────────────────────────── -->
  <div class="page-content" id="page-rooms">
    <div class="section-header">
      <div>
        <div class="section-title">Rooms</div>
        <div class="section-sub">Manage rooms and their availability</div>
      </div>
      <div class="toolbar">
        <div class="search-bar">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="text" placeholder="Search rooms…" oninput="filterTable('room-table',this.value)">
        </div>
        <button class="btn btn-primary" onclick="openModal('room')">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Add Room
        </button>
      </div>
    </div>
    <div class="table-wrap" id="room-table-wrap">
      <div class="loading"><div class="spinner"></div> Loading…</div>
    </div>
  </div>

  <!-- ── Tenants ─────────────────────────────────────────────────────────── -->
  <div class="page-content" id="page-tenants">
    <div class="section-header">
      <div>
        <div class="section-title">Tenants</div>
        <div class="section-sub">Registered student residents</div>
      </div>
      <div class="toolbar">
        <div class="search-bar">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="text" placeholder="Search tenants…" oninput="filterTable('tenant-table',this.value)">
        </div>
        <button class="btn btn-primary" onclick="openModal('tenant')">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Add Tenant
        </button>
      </div>
    </div>
    <div class="table-wrap" id="tenant-table-wrap">
      <div class="loading"><div class="spinner"></div> Loading…</div>
    </div>
  </div>

  <!-- ── Allocations ─────────────────────────────────────────────────────── -->
  <div class="page-content" id="page-allocations">
    <div class="section-header">
      <div>
        <div class="section-title">Room Allocations</div>
        <div class="section-sub">Assign and manage tenant room assignments</div>
      </div>
      <div class="toolbar">
        <div class="search-bar">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="text" placeholder="Search allocations…" oninput="filterTable('alloc-table',this.value)">
        </div>
        <button class="btn btn-primary" onclick="openModal('allocation')">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Assign Room
        </button>
      </div>
    </div>
    <div class="table-wrap" id="alloc-table-wrap">
      <div class="loading"><div class="spinner"></div> Loading…</div>
    </div>
  </div>
</div><!-- /.main -->

<!-- ══ MODALS ════════════════════════════════════════════════════════════════ -->

<!-- Dormitory Modal -->
<div class="modal-overlay" id="modal-dormitory">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="dorm-modal-title">Add Dormitory</div>
      <button class="modal-close" onclick="closeModal('dormitory')" title="Close">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="dorm-id">
      <div class="form-grid">
        <div class="form-group full">
          <label>Building Name <span class="req">*</span></label>
          <input type="text" id="dorm-name" placeholder="e.g. Sampaguita Hall">
        </div>
        <div class="form-group full">
          <label>Address <span class="req">*</span></label>
          <input type="text" id="dorm-address" placeholder="Street, City">
        </div>
        <div class="form-group">
          <label>Gender Type <span class="req">*</span></label>
          <select id="dorm-gender">
            <option value="male">Male Only</option>
            <option value="female">Female Only</option>
            <option value="co-ed">Co-educational</option>
          </select>
        </div>
        <div class="form-group full">
          <label>Description</label>
          <textarea id="dorm-desc" placeholder="Optional description of the building…"></textarea>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-ghost" onclick="closeModal('dormitory')">Cancel</button>
        <button class="btn btn-primary" onclick="saveDormitory()">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          Save Dormitory
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Room Modal -->
<div class="modal-overlay" id="modal-room">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="room-modal-title">Add Room</div>
      <button class="modal-close" onclick="closeModal('room')" title="Close">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="room-id">
      <div class="form-grid">
        <div class="form-group full">
          <label>Dormitory <span class="req">*</span></label>
          <select id="room-dorm"></select>
        </div>
        <div class="form-group">
          <label>Room Number <span class="req">*</span></label>
          <input type="text" id="room-number" placeholder="e.g. 201">
        </div>
        <div class="form-group">
          <label>Floor <span class="req">*</span></label>
          <input type="number" id="room-floor" min="1" value="1">
        </div>
        <div class="form-group">
          <label>Capacity (persons) <span class="req">*</span></label>
          <input type="number" id="room-capacity" min="1" max="10" value="2">
        </div>
        <div class="form-group">
          <label>Room Type <span class="req">*</span></label>
          <select id="room-type">
            <option value="single">Single (1 pax)</option>
            <option value="double" selected>Double (2 pax)</option>
            <option value="triple">Triple (3 pax)</option>
            <option value="quad">Quad (4 pax)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Monthly Rate (₱) <span class="req">*</span></label>
          <input type="number" id="room-rate" min="0" step="0.01" placeholder="3500.00">
        </div>
        <div class="form-group">
          <label>Status <span class="req">*</span></label>
          <select id="room-status">
            <option value="available">Available</option>
            <option value="full">Full</option>
            <option value="maintenance">Under Maintenance</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-ghost" onclick="closeModal('room')">Cancel</button>
        <button class="btn btn-primary" onclick="saveRoom()">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          Save Room
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Tenant Modal -->
<div class="modal-overlay" id="modal-tenant">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="tenant-modal-title">Add Tenant</div>
      <button class="modal-close" onclick="closeModal('tenant')" title="Close">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="tenant-id">
      <div class="form-grid">
        <div class="form-group">
          <label>Student ID <span class="req">*</span></label>
          <input type="text" id="tenant-sid" placeholder="2024-00001">
        </div>
        <div class="form-group">
          <label>Gender <span class="req">*</span></label>
          <select id="tenant-gender">
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label>First Name <span class="req">*</span></label>
          <input type="text" id="tenant-fname" placeholder="First name">
        </div>
        <div class="form-group">
          <label>Last Name <span class="req">*</span></label>
          <input type="text" id="tenant-lname" placeholder="Last name">
        </div>
        <div class="form-group">
          <label>Email Address <span class="req">*</span></label>
          <input type="email" id="tenant-email" placeholder="student@university.edu">
        </div>
        <div class="form-group">
          <label>Phone Number</label>
          <input type="text" id="tenant-phone" placeholder="09XXXXXXXXX">
        </div>
        <div class="form-group">
          <label>Course / Program</label>
          <input type="text" id="tenant-course" placeholder="e.g. BS Computer Science">
        </div>
        <div class="form-group">
          <label>Year Level</label>
          <select id="tenant-year">
            <option value="1">1st Year</option>
            <option value="2">2nd Year</option>
            <option value="3">3rd Year</option>
            <option value="4">4th Year</option>
          </select>
        </div>
        <div class="form-group full"><div class="modal-divider"></div></div>
        <div class="form-group">
          <label>Emergency Contact Name</label>
          <input type="text" id="tenant-ec-name" placeholder="Full name">
        </div>
        <div class="form-group">
          <label>Emergency Contact Phone</label>
          <input type="text" id="tenant-ec-phone" placeholder="09XXXXXXXXX">
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-ghost" onclick="closeModal('tenant')">Cancel</button>
        <button class="btn btn-primary" onclick="saveTenant()">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          Save Tenant
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Allocation Modal -->
<div class="modal-overlay" id="modal-allocation">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="alloc-modal-title">Assign Room</div>
      <button class="modal-close" onclick="closeModal('allocation')" title="Close">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="alloc-id">
      <div class="form-grid">
        <div class="form-group full">
          <label>Tenant <span class="req">*</span></label>
          <select id="alloc-tenant"></select>
        </div>
        <div class="form-group full">
          <label>Room <span class="req">*</span></label>
          <select id="alloc-room"></select>
        </div>
        <div class="form-group">
          <label>Check-in Date <span class="req">*</span></label>
          <input type="date" id="alloc-checkin">
        </div>
        <div class="form-group">
          <label>Check-out Date <small style="color:var(--text-mute)">(optional)</small></label>
          <input type="date" id="alloc-checkout">
        </div>
        <div class="form-group">
          <label>Status <span class="req">*</span></label>
          <select id="alloc-status">
            <option value="active">Active</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="form-group full">
          <label>Notes</label>
          <textarea id="alloc-notes" placeholder="Optional notes about this allocation…"></textarea>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-ghost" onclick="closeModal('allocation')">Cancel</button>
        <button class="btn btn-primary" onclick="saveAllocation()">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          Save Allocation
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toasts"></div>

<!-- ══ JAVASCRIPT ════════════════════════════════════════════════════════════ -->
<script>
'use strict';

// ── Application State ─────────────────────────────────────────────────────
const state = {
  dormitories: [],
  rooms:       [],
  tenants:     [],
  allocations: [],
};

// ── Live clock ────────────────────────────────────────────────────────────
(function clock() {
  const el = document.getElementById('topbar-time');
  const tick = () => {
    el.textContent = new Date().toLocaleString('en-PH', {
      weekday: 'short', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit',
    });
  };
  tick();
  setInterval(tick, 30_000);
})();

// ── API helper ────────────────────────────────────────────────────────────
/**
 * Sends a request to api.php and returns the parsed JSON response.
 * POST requests use FormData (compatible with PHP's $_POST).
 */
async function api(entity, action, method = 'GET', body = null) {
  const url  = `api.php?entity=${encodeURIComponent(entity)}&action=${encodeURIComponent(action)}`;
  const opts = { method };

  if (body && method === 'POST') {
    const fd = new FormData();
    Object.entries(body).forEach(([k, v]) => fd.append(k, v ?? ''));
    opts.body = fd;
  }

  try {
    const res  = await fetch(url, opts);
    const data = await res.json();
    return data;
  } catch (err) {
    console.error(`[DormTrack] API error [${entity}/${action}]:`, err);
    return { success: false, message: 'Could not reach the server. Ensure PHP and MySQL are running.' };
  }
}

// ── Navigation ────────────────────────────────────────────────────────────
const PAGE_META = {
  dashboard:   ['Dashboard',        'Overview'],
  dormitories: ['Dormitories',      'Manage Buildings'],
  rooms:       ['Rooms',            'Manage Rooms'],
  tenants:     ['Tenants',          'Manage Residents'],
  allocations: ['Room Allocations', 'Manage Assignments'],
};

function navigate(page) {
  document.querySelectorAll('.page-content').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  document.getElementById(`page-${page}`).classList.add('active');
  document.querySelector(`[onclick="navigate('${page}')"]`).classList.add('active');
  const [title, badge] = PAGE_META[page];
  document.getElementById('topbar-title').textContent = title;
  document.getElementById('topbar-badge').textContent = badge;
  loadPage(page);
}

async function loadPage(page) {
  if (page === 'dashboard')   await loadDashboard();
  if (page === 'dormitories') await loadDormitories();
  if (page === 'rooms')       await loadRooms();
  if (page === 'tenants')     await loadTenants();
  if (page === 'allocations') await loadAllocations();
}

// ── Dashboard ──────────────────────────────────────────────────────────────
async function loadDashboard() {
  const [statsRes, allocRes] = await Promise.all([
    api('dashboard', 'stats'),
    api('allocation', 'list'),
  ]);

  if (statsRes.success) {
    const d = statsRes.data;
    document.getElementById('stat-total-rooms').textContent = d.total_rooms;
    document.getElementById('stat-available').textContent   = d.available_rooms;
    document.getElementById('stat-tenants').textContent     = d.total_tenants;
    document.getElementById('stat-allocs').textContent      = d.active_allocations;
    const occ = d.occupancy_rate ?? 0;
    document.getElementById('stat-occupancy').textContent   = occ + '%';
    document.getElementById('stat-occ-bar').style.width     = occ + '%';
    const barColor = occ >= 90 ? 'var(--danger)' : occ >= 60 ? 'var(--warning)' : 'var(--success)';
    document.getElementById('stat-occ-bar').style.background = barColor;
  }

  const wrap = document.getElementById('dash-alloc-table');
  if (allocRes.success && allocRes.data.length) {
    wrap.innerHTML = `<table>${renderAllocTable(allocRes.data.slice(0, 8))}</table>`;
  } else {
    wrap.innerHTML = errorState(allocRes.message || 'No allocation data available.');
  }
}

// ── Dormitories ────────────────────────────────────────────────────────────
async function loadDormitories() {
  const wrap = document.getElementById('dorm-table-wrap');
  wrap.innerHTML = loadingHTML();
  const res = await api('dormitory', 'list');
  if (!res.success) { wrap.innerHTML = errorState(res.message); return; }
  state.dormitories = res.data;
  if (!res.data.length) { wrap.innerHTML = emptyState('No dormitories found. Add one to get started.'); return; }
  wrap.innerHTML = `
    <table id="dorm-table">
      <thead><tr>
        <th>Building Name</th><th>Address</th><th>Gender</th><th>Description</th><th>Actions</th>
      </tr></thead>
      <tbody>
        ${res.data.map(d => `
          <tr>
            <td>${esc(d.name)}</td>
            <td>${esc(d.address)}</td>
            <td>${genderBadge(d.gender_type)}</td>
            <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(d.description || '—')}</td>
            <td><div class="td-actions">
              <button class="btn btn-ghost btn-sm" onclick="editDormitory(${d.id})">Edit</button>
              <button class="btn btn-danger btn-sm" onclick="deleteDormitory(${d.id})">Delete</button>
            </div></td>
          </tr>`).join('')}
      </tbody>
    </table>`;
}

function genderBadge(g) {
  const map = { male: 'badge-blue', female: 'badge-purple', 'co-ed': 'badge-green' };
  return `<span class="badge ${map[g] ?? 'badge-blue'}">${g}</span>`;
}

function openModal(entity) {
  clearForm(entity);
  if (entity === 'room')       populateDormSelect();
  if (entity === 'allocation') { populateTenantSelect(); populateRoomSelect(); }
  document.getElementById(`modal-${entity}`).classList.add('open');
}

function closeModal(entity) {
  document.getElementById(`modal-${entity}`).classList.remove('open');
}

function clearForm(entity) {
  const clear = (...ids) => ids.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
  if (entity === 'dormitory') {
    clear('dorm-id', 'dorm-name', 'dorm-address', 'dorm-desc');
    document.getElementById('dorm-gender').value = 'co-ed';
    document.getElementById('dorm-modal-title').textContent = 'Add Dormitory';
  }
  if (entity === 'room') {
    clear('room-id', 'room-number', 'room-rate');
    document.getElementById('room-floor').value    = 1;
    document.getElementById('room-capacity').value = 2;
    document.getElementById('room-type').value     = 'double';
    document.getElementById('room-status').value   = 'available';
    document.getElementById('room-modal-title').textContent = 'Add Room';
  }
  if (entity === 'tenant') {
    clear('tenant-id','tenant-sid','tenant-fname','tenant-lname','tenant-email',
          'tenant-phone','tenant-course','tenant-ec-name','tenant-ec-phone');
    document.getElementById('tenant-year').value   = 1;
    document.getElementById('tenant-gender').value = 'male';
    document.getElementById('tenant-modal-title').textContent = 'Add Tenant';
  }
  if (entity === 'allocation') {
    clear('alloc-id','alloc-checkin','alloc-checkout','alloc-notes');
    document.getElementById('alloc-status').value = 'active';
    document.getElementById('alloc-modal-title').textContent = 'Assign Room';
  }
}

async function editDormitory(id) {
  const d = state.dormitories.find(x => x.id == id);
  if (!d) return;
  document.getElementById('dorm-id').value      = d.id;
  document.getElementById('dorm-name').value    = d.name;
  document.getElementById('dorm-address').value = d.address;
  document.getElementById('dorm-gender').value  = d.gender_type;
  document.getElementById('dorm-desc').value    = d.description || '';
  document.getElementById('dorm-modal-title').textContent = 'Edit Dormitory';
  document.getElementById('modal-dormitory').classList.add('open');
}

async function saveDormitory() {
  const id = document.getElementById('dorm-id').value;
  const body = {
    id,
    name:        document.getElementById('dorm-name').value,
    address:     document.getElementById('dorm-address').value,
    gender_type: document.getElementById('dorm-gender').value,
    description: document.getElementById('dorm-desc').value,
  };
  const res = await api('dormitory', id ? 'update' : 'create', 'POST', body);
  toast(res.success, res.message);
  if (res.success) { closeModal('dormitory'); await loadDormitories(); }
}

async function deleteDormitory(id) {
  if (!confirm('Delete this dormitory? All its rooms and allocations will also be deleted.')) return;
  const res = await api('dormitory', 'delete', 'POST', { id });
  toast(res.success, res.message);
  if (res.success) await loadDormitories();
}

// ── Rooms ──────────────────────────────────────────────────────────────────
async function loadRooms() {
  const wrap = document.getElementById('room-table-wrap');
  wrap.innerHTML = loadingHTML();
  const res = await api('room', 'list');
  if (!res.success) { wrap.innerHTML = errorState(res.message); return; }
  state.rooms = res.data;
  if (!res.data.length) { wrap.innerHTML = emptyState('No rooms found. Add a room to get started.'); return; }
  wrap.innerHTML = `
    <table id="room-table">
      <thead><tr>
        <th>Room No.</th><th>Dormitory</th><th>Floor</th><th>Type</th>
        <th>Capacity</th><th>Monthly Rate</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
        ${res.data.map(r => `
          <tr>
            <td>${esc(r.room_number)}</td>
            <td>${esc(r.dormitory_name)}</td>
            <td>${r.floor}<sup style="font-size:.7em;color:var(--text-mute)">${ordinal(r.floor)}</sup> Floor</td>
            <td><span class="badge badge-purple">${r.room_type}</span></td>
            <td>${r.capacity} pax</td>
            <td style="font-family:var(--mono)">₱${parseFloat(r.monthly_rate).toLocaleString('en-PH',{minimumFractionDigits:2})}</td>
            <td>${roomStatusBadge(r.status)}</td>
            <td><div class="td-actions">
              <button class="btn btn-ghost btn-sm" onclick="editRoom(${r.id})">Edit</button>
              <button class="btn btn-danger btn-sm" onclick="deleteRoom(${r.id})">Delete</button>
            </div></td>
          </tr>`).join('')}
      </tbody>
    </table>`;
}

function roomStatusBadge(s) {
  const map = { available: 'badge-green', full: 'badge-red', maintenance: 'badge-yellow' };
  return `<span class="badge ${map[s] ?? 'badge-blue'}">${s}</span>`;
}

function populateDormSelect() {
  document.getElementById('room-dorm').innerHTML =
    state.dormitories.map(d => `<option value="${d.id}">${esc(d.name)}</option>`).join('');
}

async function editRoom(id) {
  const r = state.rooms.find(x => x.id == id);
  if (!r) return;
  await ensureDormitories();
  populateDormSelect();
  document.getElementById('room-id').value       = r.id;
  document.getElementById('room-dorm').value     = r.dormitory_id;
  document.getElementById('room-number').value   = r.room_number;
  document.getElementById('room-floor').value    = r.floor;
  document.getElementById('room-capacity').value = r.capacity;
  document.getElementById('room-type').value     = r.room_type;
  document.getElementById('room-rate').value     = r.monthly_rate;
  document.getElementById('room-status').value   = r.status;
  document.getElementById('room-modal-title').textContent = 'Edit Room';
  document.getElementById('modal-room').classList.add('open');
}

async function saveRoom() {
  const id = document.getElementById('room-id').value;
  const body = {
    id,
    dormitory_id: document.getElementById('room-dorm').value,
    room_number:  document.getElementById('room-number').value,
    floor:        document.getElementById('room-floor').value,
    capacity:     document.getElementById('room-capacity').value,
    room_type:    document.getElementById('room-type').value,
    monthly_rate: document.getElementById('room-rate').value,
    status:       document.getElementById('room-status').value,
  };
  const res = await api('room', id ? 'update' : 'create', 'POST', body);
  toast(res.success, res.message);
  if (res.success) { closeModal('room'); await loadRooms(); }
}

async function deleteRoom(id) {
  if (!confirm('Delete this room? Active allocations may be affected.')) return;
  const res = await api('room', 'delete', 'POST', { id });
  toast(res.success, res.message);
  if (res.success) await loadRooms();
}

// ── Tenants ────────────────────────────────────────────────────────────────
async function loadTenants() {
  const wrap = document.getElementById('tenant-table-wrap');
  wrap.innerHTML = loadingHTML();
  const res = await api('tenant', 'list');
  if (!res.success) { wrap.innerHTML = errorState(res.message); return; }
  state.tenants = res.data;
  if (!res.data.length) { wrap.innerHTML = emptyState('No tenants registered yet.'); return; }
  wrap.innerHTML = `
    <table id="tenant-table">
      <thead><tr>
        <th>Student ID</th><th>Full Name</th><th>Gender</th><th>Course</th>
        <th>Year</th><th>Email</th><th>Phone</th><th>Actions</th>
      </tr></thead>
      <tbody>
        ${res.data.map(t => `
          <tr>
            <td style="font-family:var(--mono);font-size:.78rem">${esc(t.student_id)}</td>
            <td>${esc(t.first_name)} ${esc(t.last_name)}</td>
            <td>${genderBadge(t.gender)}</td>
            <td>${esc(t.course || '—')}</td>
            <td>${t.year_level ? `${t.year_level}${ordinal(t.year_level)} yr` : '—'}</td>
            <td style="font-size:.78rem">${esc(t.email)}</td>
            <td style="font-family:var(--mono);font-size:.78rem">${esc(t.phone || '—')}</td>
            <td><div class="td-actions">
              <button class="btn btn-ghost btn-sm" onclick="editTenant(${t.id})">Edit</button>
              <button class="btn btn-danger btn-sm" onclick="deleteTenant(${t.id})">Delete</button>
            </div></td>
          </tr>`).join('')}
      </tbody>
    </table>`;
}

async function editTenant(id) {
  const t = state.tenants.find(x => x.id == id);
  if (!t) return;
  document.getElementById('tenant-id').value       = t.id;
  document.getElementById('tenant-sid').value      = t.student_id;
  document.getElementById('tenant-fname').value    = t.first_name;
  document.getElementById('tenant-lname').value    = t.last_name;
  document.getElementById('tenant-email').value    = t.email;
  document.getElementById('tenant-phone').value    = t.phone || '';
  document.getElementById('tenant-gender').value   = t.gender;
  document.getElementById('tenant-course').value   = t.course || '';
  document.getElementById('tenant-year').value     = t.year_level || 1;
  document.getElementById('tenant-ec-name').value  = t.emergency_contact_name || '';
  document.getElementById('tenant-ec-phone').value = t.emergency_contact_phone || '';
  document.getElementById('tenant-modal-title').textContent = 'Edit Tenant';
  document.getElementById('modal-tenant').classList.add('open');
}

async function saveTenant() {
  const id = document.getElementById('tenant-id').value;
  const body = {
    id,
    student_id:              document.getElementById('tenant-sid').value,
    first_name:              document.getElementById('tenant-fname').value,
    last_name:               document.getElementById('tenant-lname').value,
    email:                   document.getElementById('tenant-email').value,
    phone:                   document.getElementById('tenant-phone').value,
    gender:                  document.getElementById('tenant-gender').value,
    course:                  document.getElementById('tenant-course').value,
    year_level:              document.getElementById('tenant-year').value,
    emergency_contact_name:  document.getElementById('tenant-ec-name').value,
    emergency_contact_phone: document.getElementById('tenant-ec-phone').value,
  };
  const res = await api('tenant', id ? 'update' : 'create', 'POST', body);
  toast(res.success, res.message);
  if (res.success) { closeModal('tenant'); await loadTenants(); }
}

async function deleteTenant(id) {
  if (!confirm('Delete this tenant? Their allocation records will also be removed.')) return;
  const res = await api('tenant', 'delete', 'POST', { id });
  toast(res.success, res.message);
  if (res.success) await loadTenants();
}

// ── Allocations ────────────────────────────────────────────────────────────
async function loadAllocations() {
  const wrap = document.getElementById('alloc-table-wrap');
  wrap.innerHTML = loadingHTML();
  const res = await api('allocation', 'list');
  if (!res.success) { wrap.innerHTML = errorState(res.message); return; }
  state.allocations = res.data;
  if (!res.data.length) { wrap.innerHTML = emptyState('No allocations yet. Assign a room to a tenant.'); return; }
  wrap.innerHTML = `<table id="alloc-table">${renderAllocTable(res.data, true)}</table>`;
}

function renderAllocTable(data, full = false) {
  const rows = data.map(a => `
    <tr>
      <td>
        ${esc(a.tenant_name)}
        <br><small style="color:var(--text-mute);font-family:var(--mono);font-size:.7rem">${esc(a.student_id || '')}</small>
      </td>
      <td>Room ${esc(a.room_number)}</td>
      <td>${esc(a.dormitory_name)}</td>
      <td style="font-family:var(--mono);font-size:.78rem">${a.check_in}</td>
      <td style="font-family:var(--mono);font-size:.78rem">${a.check_out || '—'}</td>
      <td>${allocStatusBadge(a.status)}</td>
      ${full ? `<td><div class="td-actions">
        <button class="btn btn-ghost btn-sm" onclick="editAllocation(${a.id})">Edit</button>
        <button class="btn btn-danger btn-sm" onclick="deleteAllocation(${a.id})">Delete</button>
      </div></td>` : ''}
    </tr>`).join('');

  return `
    <thead><tr>
      <th>Tenant</th><th>Room</th><th>Dormitory</th>
      <th>Check-in</th><th>Check-out</th><th>Status</th>
      ${full ? '<th>Actions</th>' : ''}
    </tr></thead>
    <tbody>${rows}</tbody>`;
}

function allocStatusBadge(s) {
  const map = { active: 'badge-green', completed: 'badge-blue', cancelled: 'badge-red' };
  return `<span class="badge ${map[s] ?? 'badge-blue'}">${s}</span>`;
}

async function populateTenantSelect() {
  await ensureTenants();
  document.getElementById('alloc-tenant').innerHTML =
    state.tenants.map(t =>
      `<option value="${t.id}">${esc(t.first_name)} ${esc(t.last_name)} (${esc(t.student_id)})</option>`
    ).join('');
}

async function populateRoomSelect() {
  await ensureRooms();
  document.getElementById('alloc-room').innerHTML =
    state.rooms.map(r =>
      `<option value="${r.id}">${esc(r.dormitory_name)} — Room ${esc(r.room_number)} · ${r.room_type} · ${r.status}</option>`
    ).join('');
}

async function editAllocation(id) {
  const a = state.allocations.find(x => x.id == id);
  if (!a) return;
  await Promise.all([populateTenantSelect(), populateRoomSelect()]);
  document.getElementById('alloc-id').value       = a.id;
  document.getElementById('alloc-tenant').value   = a.tenant_id;
  document.getElementById('alloc-room').value     = a.room_id;
  document.getElementById('alloc-checkin').value  = a.check_in;
  document.getElementById('alloc-checkout').value = a.check_out || '';
  document.getElementById('alloc-status').value   = a.status;
  document.getElementById('alloc-notes').value    = a.notes || '';
  document.getElementById('alloc-modal-title').textContent = 'Edit Allocation';
  document.getElementById('modal-allocation').classList.add('open');
}

async function saveAllocation() {
  const id = document.getElementById('alloc-id').value;
  const body = {
    id,
    tenant_id: document.getElementById('alloc-tenant').value,
    room_id:   document.getElementById('alloc-room').value,
    check_in:  document.getElementById('alloc-checkin').value,
    check_out: document.getElementById('alloc-checkout').value,
    status:    document.getElementById('alloc-status').value,
    notes:     document.getElementById('alloc-notes').value,
  };
  const res = await api('allocation', id ? 'update' : 'create', 'POST', body);
  toast(res.success, res.message);
  if (res.success) { closeModal('allocation'); await loadAllocations(); }
}

async function deleteAllocation(id) {
  if (!confirm('Remove this allocation? The room status will be updated automatically.')) return;
  const res = await api('allocation', 'delete', 'POST', { id });
  toast(res.success, res.message);
  if (res.success) await loadAllocations();
}

// ── Lazy-load helpers ─────────────────────────────────────────────────────
async function ensureDormitories() {
  if (!state.dormitories.length) {
    const r = await api('dormitory', 'list');
    if (r.success) state.dormitories = r.data;
  }
}
async function ensureTenants() {
  if (!state.tenants.length) {
    const r = await api('tenant', 'list');
    if (r.success) state.tenants = r.data;
  }
}
async function ensureRooms() {
  if (!state.rooms.length) {
    const r = await api('room', 'list');
    if (r.success) state.rooms = r.data;
  }
}

// ── Utilities ─────────────────────────────────────────────────────────────
/** Escape HTML special characters to prevent XSS in rendered output */
function esc(str) {
  if (str == null) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function ordinal(n) {
  const s = ['th','st','nd','rd'];
  const v = n % 100;
  return s[(v - 20) % 10] || s[v] || s[0];
}

function loadingHTML() {
  return `<div class="loading"><div class="spinner"></div> Loading…</div>`;
}

function emptyState(msg) {
  return `<div class="empty-state">
    <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24">
      <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/>
    </svg>
    <p>${msg}</p>
  </div>`;
}

function errorState(msg) {
  return `<div class="empty-state">
    <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" style="color:var(--danger)">
      <circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>
    </svg>
    <p style="color:var(--danger)">${esc(msg)}</p>
  </div>`;
}

function filterTable(tableId, query) {
  const table = document.getElementById(tableId);
  if (!table) return;
  const q = query.toLowerCase();
  table.querySelectorAll('tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

function toast(success, message) {
  const el = document.createElement('div');
  el.className = `toast ${success ? 'success' : 'error'}`;
  el.innerHTML = `
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
      ${success ? '<path d="M20 6L9 17l-5-5"/>' : '<path d="M18 6L6 18M6 6l12 12"/>'}
    </svg>
    ${esc(message)}`;
  document.getElementById('toasts').appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

// Close modal when clicking the backdrop
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) {
      closeModal(overlay.id.replace('modal-', ''));
    }
  });
});

// ── Init ──────────────────────────────────────────────────────────────────
(async () => {
  // Pre-fetch dormitories so dropdowns are ready immediately
  await ensureDormitories();
  await loadDashboard();
})();
</script>
</body>
</html>
