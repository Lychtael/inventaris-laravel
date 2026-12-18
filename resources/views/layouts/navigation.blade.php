<nav x-data="{ open: false }" class="bg-blue-700 border-b border-blue-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-white" />
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>
                    <x-nav-link :href="route('barang.index')" :active="request()->routeIs('barang.*')">
                        Daftar Aset
                    </x-nav-link>
                    @php
                        $menuKegiatan = [
                            'peminjaman' => 'Peminjaman', 'kendaraan' => 'Kendaraan', 'sensus' => 'Sensus',
                            'mutasi' => 'Mutasi', 'label' => 'Cetak Label', 'scan' => 'Scan QR',
                        ];
                        $kegiatanAktif = collect(array_keys($menuKegiatan))->contains(fn ($r) => request()->routeIs($r . '.*'));
                    @endphp
                    <div class="flex items-center">
                        <x-dropdown align="left" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-1 pt-1 text-sm font-medium leading-5 focus:outline-none transition {{ $kegiatanAktif ? 'text-white' : 'text-blue-100 hover:text-white' }}">
                                    Kegiatan
                                    <svg class="ms-1 fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                @foreach ($menuKegiatan as $rute => $nama)
                                    <x-dropdown-link :href="route($rute . '.index')">{{ $nama }}</x-dropdown-link>
                                @endforeach
                            </x-slot>
                        </x-dropdown>
                    </div>
                    <x-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">
                        Laporan
                    </x-nav-link>
                    @if (Auth::user()->isAdmin())
                        @php
                            $menuMaster = [
                                'dinas' => 'Dinas', 'bidang' => 'Bidang', 'pegawai' => 'Pegawai', 'lokasi' => 'Lokasi',
                                'kode-barang' => 'Kode Barang', 'masa-manfaat' => 'Masa Manfaat', 'jenisbarang' => 'Jenis Barang', 'sumberbarang' => 'Sumber Barang',
                                'kondisi' => 'Kondisi', 'status-aset' => 'Status Aset', 'users' => 'User',
                            ];
                            $masterAktif = collect(array_keys($menuMaster))->contains(fn ($r) => request()->routeIs($r . '.*'))
                                || request()->routeIs('log.index');
                        @endphp
                        <div class="flex items-center">
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center px-1 pt-1 text-sm font-medium leading-5 focus:outline-none transition {{ $masterAktif ? 'text-white' : 'text-blue-100 hover:text-white' }}">
                                        Master Data
                                        <svg class="ms-1 fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @foreach ($menuMaster as $rute => $nama)
                                        <x-dropdown-link :href="route($rute . '.index')">{{ $nama }}</x-dropdown-link>
                                    @endforeach
                                    <x-dropdown-link :href="route('log.index')">Log Aktivitas</x-dropdown-link>
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-100 bg-transparent hover:text-white focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>
                    
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" ...>
                                    <path ... />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('barang.index')" :active="request()->routeIs('barang.*')">
                Daftar Aset
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('kendaraan.index')" :active="request()->routeIs('kendaraan.*')">
                Kendaraan
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('scan.index')" :active="request()->routeIs('scan.*')">
                Scan Aset
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('mutasi.index')" :active="request()->routeIs('mutasi.*')">
                Mutasi
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('sensus.index')" :active="request()->routeIs('sensus.*')">
                Sensus
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">
                Laporan
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
