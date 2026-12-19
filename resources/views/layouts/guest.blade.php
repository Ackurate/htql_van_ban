<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Quản lý Văn bản — VLUTE') }}</title>

        <link rel="icon" type="image/png" href="{{ asset('images/vlute-logo.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">

        <script>
            (function () {
                try {
                    if (localStorage.getItem('qlvb-theme') === 'dark') {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-canvas text-ink antialiased">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            {{-- Left VLUTE emerald hero column --}}
            <div class="hidden lg:flex lg:col-span-5 relative overflow-hidden vlute-hero-surface text-white p-10 flex-col justify-between">
                {{-- Subtle line-art campus building silhouette inspired by htql.vlute.edu.vn --}}
                <svg
                    class="pointer-events-none select-none absolute -right-10 bottom-10 w-[440px] h-auto text-white opacity-[0.11]"
                    viewBox="0 0 460 220"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <line x1="10" y1="205" x2="450" y2="205" />
                    <rect x="34" y="62" width="110" height="143" />
                    <rect x="46" y="76" width="24" height="16" />
                    <rect x="80" y="76" width="24" height="16" />
                    <rect x="114" y="76" width="18" height="16" />
                    <rect x="46" y="102" width="24" height="16" />
                    <rect x="80" y="102" width="24" height="16" />
                    <rect x="114" y="102" width="18" height="16" />
                    <rect x="46" y="128" width="24" height="16" />
                    <rect x="80" y="128" width="24" height="16" />
                    <rect x="114" y="128" width="18" height="16" />
                    <rect x="46" y="154" width="24" height="16" />
                    <rect x="80" y="154" width="24" height="16" />
                    <rect x="114" y="154" width="18" height="16" />
                    <polygon points="89,34 102,47 89,60 76,47" />
                    <rect x="144" y="108" width="142" height="97" />
                    <line x1="144" y1="130" x2="286" y2="130" />
                    <line x1="144" y1="154" x2="286" y2="154" />
                    <line x1="144" y1="178" x2="286" y2="178" />
                    <line x1="172" y1="108" x2="172" y2="205" />
                    <line x1="201" y1="108" x2="201" y2="205" />
                    <line x1="230" y1="108" x2="230" y2="205" />
                    <line x1="259" y1="108" x2="259" y2="205" />
                    <rect x="286" y="86" width="128" height="119" />
                    <path d="M278 86 H422 L412 72 H288 Z" />
                    <line x1="306" y1="86" x2="306" y2="205" />
                    <line x1="336" y1="86" x2="336" y2="205" />
                    <line x1="366" y1="86" x2="366" y2="205" />
                    <line x1="396" y1="86" x2="396" y2="205" />
                    <rect x="336" y="158" width="30" height="47" />
                    <circle cx="430" cy="176" r="11" />
                    <line x1="430" y1="187" x2="430" y2="205" />
                </svg>

                <div class="relative z-10">
                    <a href="/" class="inline-flex items-center gap-3.5 group focus-visible:outline-none">
                        <span class="flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm">
                            <x-application-logo class="h-10 w-10" />
                        </span>
                        <div class="min-w-0">
                            <span class="block text-[13px] font-semibold tracking-wide text-white leading-snug uppercase">
                                Trường Đại học Công nghệ Kỹ thuật Vĩnh Long
                            </span>
                            <span class="block text-xs text-white/80 mt-0.5">
                                Vinh Long University of Technology and Engineering
                            </span>
                        </div>
                    </a>

                    <div class="mt-14 max-w-md">
                        <h1 class="text-[28px] font-semibold leading-tight tracking-tight text-white">
                            Hệ thống Quản lý Văn bản Nội bộ
                        </h1>
                        <p class="mt-3.5 text-sm leading-6 text-white/85">
                            Nền tảng điều hành văn bản và xử lý công việc dành cho Ban Giám hiệu, Văn thư Trường, Lãnh đạo đơn vị và Cán bộ / Giảng viên thuộc VLUTE.
                        </p>
                    </div>
                </div>

                <div class="relative z-10 space-y-5">
                    <div class="rounded-xl border border-white/15 bg-white/10 backdrop-blur-[2px] p-5 space-y-3.5">
                        <div class="flex items-start gap-3">
                            <x-icon name="shield-check" size="18" class="mt-0.5 text-white" />
                            <div>
                                <p class="text-sm font-medium text-white">Phân quyền theo đơn vị và mức độ bảo mật</p>
                                <p class="mt-0.5 text-[13px] text-white/80">Kiểm soát truy cập riêng theo Khoa, Phòng, Trung tâm và mức Thường, Hạn chế, Mật.</p>
                            </div>
                        </div>
                        <div class="border-t border-white/15 pt-3.5 flex items-start gap-3">
                            <x-icon name="paperclip" size="18" class="mt-0.5 text-white" />
                            <div>
                                <p class="text-sm font-medium text-white">Lưu trữ riêng tư và đối chiếu SHA-256</p>
                                <p class="mt-0.5 text-[13px] text-white/80">Xác thực định dạng PDF/DOCX và kiểm tra toàn vẹn tệp khi tải xuống.</p>
                            </div>
                        </div>
                        <div class="border-t border-white/15 pt-3.5 flex items-start gap-3">
                            <x-icon name="scroll-text" size="18" class="mt-0.5 text-white" />
                            <div>
                                <p class="text-sm font-medium text-white">Nhật ký kiểm toán bất biến</p>
                                <p class="mt-0.5 text-[13px] text-white/80">Ghi nhận đầy đủ phiên đăng nhập, phê duyệt, tải tệp và truy cập bị từ chối.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 text-xs text-white/80">
                        <span>Số 73, Nguyễn Huệ, phường Long Châu, tỉnh Vĩnh Long · vlute.edu.vn</span>
                    </div>
                </div>
            </div>

            {{-- Right auth form column --}}
            <div class="lg:col-span-7 flex flex-col justify-between p-6 sm:p-10">
                <div class="flex items-center justify-between gap-3">
                    <a href="/" class="inline-flex lg:hidden items-center gap-2.5 text-ink min-w-0">
                        <x-application-logo class="h-8 w-8 shrink-0" />
                        <div class="min-w-0">
                            <span class="block text-[14px] font-semibold tracking-tight leading-tight truncate">VLUTE · Quản lý Văn bản</span>
                            <span class="block text-[11px] text-ink-muted leading-tight truncate">ĐH Công nghệ Kỹ thuật Vĩnh Long</span>
                        </div>
                    </a>
                    <div class="ms-auto shrink-0">
                        <x-theme-toggle icon-only />
                    </div>
                </div>

                <div class="w-full max-w-md mx-auto my-auto py-8">
                    <div class="archival-card p-6 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>

                <div class="text-center text-xs text-ink-muted leading-5">
                    Hệ thống sử dụng nội bộ Trường ĐH Công nghệ Kỹ thuật Vĩnh Long. Tài khoản được cấp và quản lý bởi Quản trị hệ thống.
                </div>
            </div>
        </div>
    </body>
</html>
