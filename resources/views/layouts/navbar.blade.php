<nav class="main-header navbar navbar-expand navbar-white navbar-light border-bottom-0 shadow-sm">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
        @if(auth()->check() && auth()->user()->isManager())
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-emerald ml-2 text-white">
                    <i class="fas fa-file-invoice mr-1"></i> + Input Faktur PBF
                </a>
            </li>
        @endif
        <li class="nav-item d-none d-sm-inline-block">
            <a href="{{ route('sales.create') }}" class="btn btn-sm btn-info ml-2 text-white">
                <i class="fas fa-cash-register mr-1"></i> Kasir Penjualan (POS)
            </a>
        </li>
        @if(auth()->check())
            <li class="nav-item d-none d-md-inline-block">
                @if($userActiveShift = auth()->user()->activeShift())
                    <a href="{{ route('shifts.show', $userActiveShift->id) }}" class="btn btn-sm btn-outline-success ml-2 font-weight-bold">
                        <i class="fas fa-clock text-success mr-1"></i> Shift #{{ $userActiveShift->id }} Aktif
                    </a>
                @else
                    <a href="{{ route('shifts.open') }}" class="btn btn-sm btn-outline-warning ml-2 font-weight-bold">
                        <i class="fas fa-key text-warning mr-1"></i> Buka Shift Kasir
                    </a>
                @endif
            </li>
        @endif
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto align-items-center">
        <!-- Date Badge -->
        <li class="nav-item d-none d-md-block mr-3">
            <span class="badge badge-light border px-3 py-2 text-muted" style="font-size: 0.85rem;">
                <i class="far fa-calendar-alt text-success mr-1"></i> {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </span>
        </li>

        @if(auth()->check())
            <!-- User Profile Dropdown -->
            <li class="nav-item dropdown mr-2">
                <a class="nav-link d-flex align-items-center" data-toggle="dropdown" href="#">
                    <div class="text-right mr-2 d-none d-sm-block">
                        <span class="d-block font-weight-bold text-dark text-sm">{{ auth()->user()->name }}</span>
                        <span class="badge {{ auth()->user()->isManager() ? 'badge-warning' : 'badge-info' }} text-xs">
                            {{ auth()->user()->role_label }}
                        </span>
                    </div>
                    <span class="btn btn-sm {{ auth()->user()->isManager() ? 'btn-warning' : 'btn-info' }} rounded-circle text-white font-weight-bold" style="width: 34px; height: 34px; line-height: 22px;">
                        <i class="fas {{ auth()->user()->isManager() ? 'fa-user-shield' : 'fa-user' }}"></i>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow border-0 mt-2 p-2" style="min-width: 220px; border-radius: 12px;">
                    <div class="text-center py-2 border-bottom mb-2">
                        <h6 class="font-weight-bold mb-0 text-dark">{{ auth()->user()->name }}</h6>
                        <small class="text-muted">{{ auth()->user()->email }}</small>
                        <div class="mt-1">
                            <span class="badge {{ auth()->user()->isManager() ? 'badge-warning' : 'badge-info' }}">
                                {{ auth()->user()->role_label }}
                            </span>
                        </div>
                    </div>
                    @if(auth()->user()->isManager())
                        <a href="{{ route('users.index') }}" class="dropdown-item py-2">
                            <i class="fas fa-users-cog mr-2 text-secondary"></i> Kelola User Kasir
                        </a>
                        <a href="{{ route('settings.index') }}" class="dropdown-item py-2">
                            <i class="fas fa-cog mr-2 text-secondary"></i> Pengaturan Apotek
                        </a>
                        <div class="dropdown-divider"></div>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="mb-0">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger py-2">
                            <i class="fas fa-sign-out-alt mr-2"></i> Keluar (Logout)
                        </button>
                    </form>
                </div>
            </li>
        @endif
    </ul>
</nav>
