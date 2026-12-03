<div class="sidebar-account mt-auto pt-3 border-top">
    <a href="{{ route('profile.edit') }}" class="sidebar-profile-card d-flex align-items-center gap-2 p-2 mb-2 rounded-3 text-decoration-none {{ request()->routeIs('profile.*') ? 'active' : '' }}">
        <span class="avatar-circle flex-shrink-0">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-grow-1">
            <div class="fw-semibold small text-dark text-truncate">{{ $currentUser->name }}</div>
            <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $currentUser->email }}</div>
            <span class="badge {{ $roleLabel['class'] }} mt-1">{{ $roleLabel['text'] }}</span>
        </div>
        <i class="bi bi-chevron-right text-muted small flex-shrink-0"></i>
    </a>

    <nav class="nav flex-column">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link text-danger w-100 text-start border-0 bg-transparent">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </button>
        </form>
    </nav>
</div>

