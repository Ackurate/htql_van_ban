<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-gray-800">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                        <span class="hidden md:inline text-sm">Quản lý Văn bản</span>
                    </a>
                </div>

                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Bảng điều khiển
                    </x-nav-link>

                    @if (! Auth::user()->isAdmin() && Route::has('documents.index'))
                        <x-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                            Văn bản
                        </x-nav-link>
                    @endif

                    @if (Auth::user()->isLeader() && Route::has('approvals.index'))
                        <x-nav-link :href="route('approvals.index')" :active="request()->routeIs('approvals.*')">
                            Chờ duyệt
                        </x-nav-link>
                    @endif

                    @if (Auth::user()->isAdmin())
                        @if (Route::has('admin.audit-logs.index'))
                            <x-nav-link :href="route('admin.audit-logs.index')" :active="request()->routeIs('admin.audit-logs.*')">
                                Nhật ký (Audit Log)
                            </x-nav-link>
                        @endif
                        @if (Route::has('admin.users.index'))
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                                Người dùng
                            </x-nav-link>
                        @endif
                        @if (Route::has('admin.departments.index'))
                            <x-nav-link :href="route('admin.departments.index')" :active="request()->routeIs('admin.departments.*')">
                                Phòng ban
                            </x-nav-link>
                        @endif
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <span class="me-3 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">
                    {{ Auth::user()->role?->label() ?? 'Người dùng' }}
                    @if (Auth::user()->department)
                        · {{ Auth::user()->department->code }}
                    @endif
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Hồ sơ cá nhân
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Đăng xuất
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Bảng điều khiển
            </x-responsive-nav-link>

            @if (! Auth::user()->isAdmin() && Route::has('documents.index'))
                <x-responsive-nav-link :href="route('documents.index')" :active="request()->routeIs('documents.*')">
                    Văn bản
                </x-responsive-nav-link>
            @endif

            @if (Auth::user()->isLeader() && Route::has('approvals.index'))
                <x-responsive-nav-link :href="route('approvals.index')" :active="request()->routeIs('approvals.*')">
                    Chờ duyệt
                </x-responsive-nav-link>
            @endif

            @if (Auth::user()->isAdmin())
                @if (Route::has('admin.audit-logs.index'))
                    <x-responsive-nav-link :href="route('admin.audit-logs.index')" :active="request()->routeIs('admin.audit-logs.*')">
                        Nhật ký (Audit Log)
                    </x-responsive-nav-link>
                @endif
                @if (Route::has('admin.users.index'))
                    <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                        Người dùng
                    </x-responsive-nav-link>
                @endif
                @if (Route::has('admin.departments.index'))
                    <x-responsive-nav-link :href="route('admin.departments.index')" :active="request()->routeIs('admin.departments.*')">
                        Phòng ban
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Hồ sơ cá nhân
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        Đăng xuất
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
