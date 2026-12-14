<aside class="main-sidebar sidebar-dark-emerald elevation-4" style="background-color: #0f172a;">
    <!-- Brand Logo -->
    <a href="{{ auth()->check() && auth()->user()->isKasir() ? route('sales.create') : route('dashboard') }}"
        class="brand-link d-flex align-items-center justify-content-center py-3"
        style="border-bottom: 1px solid #1e293b;">
        <img src="{{ asset(\App\Models\Setting::get('pharmacy_logo', 'img/logo.png')) }}" alt="Logo Apotek"
            class="brand-image img-circle elevation-2 mr-2"
            style="max-height: 34px; width: auto; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));">
        <span class="brand-text font-weight-bold text-white" style="font-size: 1.2rem;">
            APOTEK <span class="text-success">SYSTEM</span>
        </span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar px-3">
        <!-- Logged User Info Panel -->
        @if(auth()->check())
            <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center" style="border-bottom: 1px solid #1e293b;">
                <div class="image">
                    <span
                        class="btn btn-sm {{ auth()->user()->isManager() ? 'btn-warning' : 'btn-info' }} rounded-circle text-white font-weight-bold"
                        style="width: 38px; height: 38px; line-height: 26px;">
                        <i class="fas {{ auth()->user()->isManager() ? 'fa-user-shield' : 'fa-user' }}"></i>
                    </span>
                </div>
                <div class="info ml-2">
                    <span class="d-block font-weight-bold text-white"
                        style="font-size: 0.95rem;">{{ auth()->user()->name }}</span>
                    <span class="badge {{ auth()->user()->isManager() ? 'badge-warning' : 'badge-info' }} text-xs">
                        {{ auth()->user()->role_label }}
                    </span>
                </div>
            </div>
        @endif

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu"
                data-accordion="false">

                @if(auth()->check() && auth()->user()->isKasir())
                    <!-- MENU KHUSUS KASIR (DASHBOARD DIHILANGKAN) -->
                    <li class="nav-header text-uppercase text-xs font-weight-bold text-success mt-1">
                        <i class="fas fa-cash-register mr-1"></i> MENU UTAMA KASIR
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('sales.create') }}"
                            class="nav-link {{ request()->routeIs('sales.create') ? 'active' : '' }}"
                            style="{{ request()->routeIs('sales.create') ? 'background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; color: white !important; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.4);' : '' }}">
                            <i class="nav-icon fas fa-cash-register {{ request()->routeIs('sales.create') ? 'text-white' : 'text-success' }}"></i>
                            <p class="font-weight-bold">
                                Kasir POS (Transaksi)
                                <span class="badge badge-success right">Aktif</span>
                            </p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('sales.index') }}"
                            class="nav-link {{ request()->routeIs('sales.index') || request()->routeIs('sales.show') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-receipt text-cyan"></i>
                            <p>Riwayat Penjualan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('shifts.index') }}"
                            class="nav-link {{ request()->routeIs('shifts.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-clock text-warning"></i>
                            <p>
                                Shift Kasir
                                @if(auth()->user()->activeShift())
                                    <span class="badge badge-success right">Aktif</span>
                                @else
                                    <span class="badge badge-secondary right">Tutup</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('stock-opnames.index') }}"
                            class="nav-link {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-check text-teal"></i>
                            <p>
                                Stok Opname
                                @php
                                    $activeDraftCount = \App\Models\StockOpname::where('status', 'draft')->count();
                                @endphp
                                @if($activeDraftCount > 0)
                                    <span class="badge badge-warning right">{{ $activeDraftCount }} Draft</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    <li class="nav-item">
                                <a href="{{ route('purchases.create') }}"
                                    class="nav-link {{ request()->routeIs('purchases.create') ? 'active' : '' }}">
                                    <i class="fas fa-plus-circle nav-icon text-success"></i>
                                    <p>Input Faktur Baru</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('purchases.index') }}"
                                    class="nav-link {{ request()->routeIs('purchases.index') || request()->routeIs('purchases.show') ? 'active' : '' }}">
                                    <i class="fas fa-history nav-icon"></i>
                                    <p>Riwayat Faktur PBF</p>
                                </a>
                            </li>


                    <!-- TOMBOL LOGOUT KHUSUS KASIR -->
                    <li class="nav-header text-uppercase text-xs font-weight-bold text-muted mt-3">AKUN KASIR</li>
                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST" id="sidebarLogoutFormKasir">
                            @csrf
                            <a href="javascript:void(0)" class="nav-link text-danger font-weight-bold"
                                onclick="document.getElementById('sidebarLogoutFormKasir').submit();"
                                style="background: rgba(239, 68, 68, 0.12); border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.25);">
                                <i class="nav-icon fas fa-sign-out-alt text-danger"></i>
                                <p>Keluar (Logout)</p>
                            </a>
                        </form>
                    </li>
                @else
                    <!-- MENU MANAGER (DENGAN DASHBOARD EKSEKUTIF) -->
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}"
                            class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-pie"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <!-- MENU TRANSAKSI POS & KASIR (UNTUK MANAGER) -->
                    <li class="nav-header text-uppercase text-xs font-weight-bold text-muted mt-2">KASIR & TRANSAKSI</li>

                    <li class="nav-item">
                        <a href="{{ route('shifts.index') }}"
                            class="nav-link {{ request()->routeIs('shifts.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-clock text-warning"></i>
                            <p>
                                Shift Kasir (Buka/Tutup)
                                @if(auth()->check() && auth()->user()->activeShift())
                                    <span class="badge badge-success right">Aktif</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    <li class="nav-item {{ request()->routeIs('sales.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cash-register text-cyan"></i>
                            <p>
                                Kasir Penjualan (POS)
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('sales.create') }}"
                                    class="nav-link {{ request()->routeIs('sales.create') ? 'active' : '' }}">
                                    <i class="fas fa-desktop nav-icon text-info"></i>
                                    <p>Kasir Transaksi</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('sales.index') }}"
                                    class="nav-link {{ request()->routeIs('sales.index') || request()->routeIs('sales.show') ? 'active' : '' }}">
                                    <i class="fas fa-list nav-icon"></i>
                                    <p>Riwayat Penjualan</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('products.index') }}"
                            class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-pills text-primary"></i>
                            <p>Katalog & Stok Obat</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('stock-opnames.index') }}"
                            class="nav-link {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-check text-teal"></i>
                            <p>
                                Stok Opname
                                @php
                                    $activeDraftCount = \App\Models\StockOpname::where('status', 'draft')->count();
                                @endphp
                                @if($activeDraftCount > 0)
                                    <span class="badge badge-warning right">{{ $activeDraftCount }} Draft</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="{{ route('stock-movements.index') }}"
                            class="nav-link {{ request()->routeIs('stock-movements.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-exchange-alt text-info"></i>
                            <p>Mutasi & Kartu Stok</p>
                        </a>
                    </li>
                @endif

                <!-- MENU KHUSUS LEVEL MANAGER SAJA -->
                @if(auth()->check() && auth()->user()->isManager())
                    <li class="nav-header text-uppercase text-xs font-weight-bold text-warning mt-2">
                        <i class="fas fa-shield-alt mr-1"></i> MENU KHUSUS MANAGER
                    </li>

                    <!-- BEP (Break Even Point) -->
                    <li class="nav-item">
                        <a href="{{ route('bep.index') }}"
                            class="nav-link {{ request()->routeIs('bep.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-balance-scale text-warning"></i>
                            <p class="font-weight-bold">
                                Analisis BEP
                                <span class="badge badge-warning right">Grafik</span>
                            </p>
                        </a>
                    </li>

                    <!-- Laba Rugi -->
                    <li class="nav-item">
                        <a href="{{ route('reports.profit-loss.index') }}"
                            class="nav-link {{ request()->routeIs('reports.profit-loss.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-invoice-dollar text-success"></i>
                            <p class="font-weight-bold">
                                Laporan Laba Rugi
                                <span class="badge badge-success right">Export</span>
                            </p>
                        </a>
                    </li>

                    <!-- Faktur Pembelian & PBF -->
                    <li
                        class="nav-item {{ request()->routeIs('purchases.*') || request()->routeIs('pbf.*') || request()->routeIs('reports.consignment-billing.*') ? 'menu-open' : '' }}">
                        <a href="#"
                            class="nav-link {{ request()->routeIs('purchases.*') || request()->routeIs('pbf.*') || request()->routeIs('reports.consignment-billing.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-invoice text-emerald"></i>
                            <p>
                                Faktur & Data PBF
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('pbf.index') }}"
                                    class="nav-link {{ request()->routeIs('pbf.*') ? 'active' : '' }}">
                                    <i class="fas fa-truck-medical nav-icon text-warning"></i>
                                    <p>Data PBF / Supplier</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('purchases.create') }}"
                                    class="nav-link {{ request()->routeIs('purchases.create') ? 'active' : '' }}">
                                    <i class="fas fa-plus-circle nav-icon text-success"></i>
                                    <p>Input Faktur Baru</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('purchases.index') }}"
                                    class="nav-link {{ request()->routeIs('purchases.index') || request()->routeIs('purchases.show') ? 'active' : '' }}">
                                    <i class="fas fa-history nav-icon"></i>
                                    <p>Riwayat Faktur PBF</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('reports.consignment-billing.index') }}"
                                    class="nav-link {{ request()->routeIs('reports.consignment-billing.*') ? 'active' : '' }}">
                                    <i class="fas fa-handshake nav-icon text-info"></i>
                                    <p class="font-weight-bold">
                                        Tagihan Konsinyasi
                                        <span class="badge badge-info right">PBF</span>
                                    </p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- Kategori & Margin Kategori -->
                    <li class="nav-item">
                        <a href="{{ route('categories.index') }}"
                            class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tags text-secondary"></i>
                            <p>Kategori & Margin</p>
                        </a>
                    </li>

                    <!-- Biaya & Pengeluaran -->
                    <li class="nav-item">
                        <a href="{{ route('expenses.index') }}"
                            class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-receipt text-danger"></i>
                            <p>Biaya Operasional & Tetap</p>
                        </a>
                    </li>

                    <!-- Kelola User Kasir & Manager -->
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}"
                            class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users-cog text-light"></i>
                            <p>Kelola User (Kasir/Manager)</p>
                        </a>
                    </li>

                    <!-- Settings -->
                    <li class="nav-item">
                        <a href="{{ route('settings.index') }}"
                            class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Pengaturan & Margin Apotek</p>
                        </a>
                    </li>
                @endif

                @if(!auth()->check() || auth()->user()->isManager())
                    <li class="nav-header text-uppercase text-xs font-weight-bold text-muted mt-2">AKUN</li>

                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST" id="sidebarLogoutForm">
                            @csrf
                            <a href="javascript:void(0)" class="nav-link text-danger"
                                onclick="document.getElementById('sidebarLogoutForm').submit();">
                                <i class="nav-icon fas fa-sign-out-alt"></i>
                                <p>Keluar (Logout)</p>
                            </a>
                        </form>
                    </li>
                @endif

            </ul>
        </nav>
    </div>
</aside>