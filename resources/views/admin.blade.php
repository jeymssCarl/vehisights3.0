<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>VehiSights — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
@vite(['resources/css/pages/admin.css', 'resources/js/ui-enhancements.js'])
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand"><div class="brand-row"><div class="brand-icon"><svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div><div><div class="brand-name">VehiSights</div><div class="brand-tag">Traffic Intelligence</div></div></div></div>
    <nav class="nav">
      <div class="nav-section-label">Monitor</div>
      <a href="{{ route('dashboard') }}" class="nav-item"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></a>
      <div class="nav-section-label">Manual Counting</div>
      <a href="{{ route('manual-count') }}" class="nav-item"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 6h18M8 6V4h8v2M10 11v6M14 11v6"/></svg><span>Manual Sessions</span></a>
      <a href="{{ route('manual-records') }}" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg><span>Manual Records</span></a>
      <div class="nav-section-label">Auto Counting</div>
      <a href="{{ route('schedules') }}" class="nav-item"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>Scheduling</span></a>
      <a href="{{ route('auto-records') }}" class="nav-item"><svg viewBox="0 0 24 24"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg><span>Auto Records</span></a>
      <div class="nav-section-label">Analysis</div>
      <a href="{{ route('predictions') }}" class="nav-item"><svg viewBox="0 0 24 24"><path d="M3 3v18h18M7 16l4-5 4 3 5-7"/></svg><span>Predictions</span></a>
      <a href="{{ route('reports') }}" class="nav-item"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><span>Reports</span></a>
      <a href="{{ route('admin') }}" class="nav-item active"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span>Admin</span></a>
    </nav>
    <div class="sidebar-footer"><div class="user-card"><div class="user-avatar">{{ strtoupper(substr(Auth::user()->first_name ?? 'A', 0, 1)) }}{{ strtoupper(substr(Auth::user()->last_name ?? '', 0, 1)) }}</div><div><div class="user-name">{{ Auth::user()->name ?: Auth::user()->email }}</div><div class="user-role">{{ ucfirst(Auth::user()->role) }}</div></div></div></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div class="topbar-left"><h1>Admin Panel</h1><div class="subtitle">User roles and administrator access requests</div></div>
      <div class="topbar-right">
        <div class="icon-btn"><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><div class="notif-dot"></div></div>
        <div class="theme-toggle" id="themeToggle"><svg class="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M1 12h2M21 12h2"/></svg><svg class="icon-moon" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></div>
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button type="submit" class="logout-btn" title="Logout"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></button></form>
      </div>
    </div>

    <div class="content">
      @if (session('status'))<div class="admin-flash success">{{ session('status') }}</div>@endif
      <div class="tab-bar">
        <button type="button" class="tab {{ request('tab') !== 'requests' ? 'active' : '' }}" data-tab="users">Users</button>
        <button type="button" class="tab {{ request('tab') === 'requests' ? 'active' : '' }}" data-tab="requests">Admin Requests <span class="request-count">{{ $accessRequests->where('status', 'pending')->count() }}</span></button>
      </div>

      <section id="tab-users" class="tab-content {{ request('tab') !== 'requests' ? 'active' : '' }}">
        <div class="page-header"><div><h2>System Users</h2><p>Every active account can sign in. Viewers have read-only access.</p></div></div>
        <div class="table-wrapper"><table class="admin-table">
          <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Account</th><th>Admin Request</th></tr></thead>
          <tbody>
          @forelse ($users as $user)
            <tr><td>{{ $user->name ?: trim($user->first_name.' '.$user->last_name) }}</td><td>{{ $user->email }}</td><td><span class="role-badge role-{{ $user->role }}">{{ ucfirst($user->role) }}</span></td><td><span class="status-badge {{ $user->is_active ? 'online' : 'offline' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span></td><td>{{ $user->isAdmin() ? 'Not required' : ucfirst($user->adminAccessRequest?->status ?? 'Not requested') }}</td></tr>
          @empty
            <tr><td colspan="5" class="empty-cell">No users found.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </section>

      <section id="tab-requests" class="tab-content {{ request('tab') === 'requests' ? 'active' : '' }}">
        <div class="page-header"><div><h2>Administrator Access Requests</h2><p>Approve only users who should create, update, and delete system records.</p></div></div>
        <div class="table-wrapper"><table class="admin-table">
          <thead><tr><th>User</th><th>Email</th><th>Requested</th><th>Status</th><th>Reviewed By</th><th>Actions</th></tr></thead>
          <tbody>
          @forelse ($accessRequests as $accessRequest)
            <tr>
              <td>{{ $accessRequest->user->name ?: $accessRequest->user->email }}</td><td>{{ $accessRequest->user->email }}</td><td>{{ $accessRequest->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td><span class="request-status {{ $accessRequest->status }}">{{ ucfirst($accessRequest->status) }}</span></td><td>{{ $accessRequest->reviewer?->name ?? '—' }}</td>
              <td>@if ($accessRequest->status === 'pending')<div class="request-actions"><form method="POST" action="{{ route('admin.access-requests.approve', $accessRequest) }}">@csrf @method('PATCH')<button class="btn-primary" type="submit">Approve</button></form><form method="POST" action="{{ route('admin.access-requests.reject', $accessRequest) }}">@csrf @method('PATCH')<button class="btn-secondary" type="submit">Reject</button></form></div>@else<span class="reviewed-label">Reviewed</span>@endif</td>
            </tr>
          @empty
            <tr><td colspan="6" class="empty-cell">No administrator access requests yet.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </section>
    </div>
  </main>
</div>
@vite('resources/js/pages/admin.js')
</body>
</html>
