<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Hệ thống Quản lý Văn bản') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">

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
            {{-- Left archival brief column --}}
            <div class="hidden lg:flex lg:col-span-5 bg-sidebar border-r border-hairline p-10 flex-col justify-between">
                <div>
                    <a href="/" class="inline-flex items-center gap-3 text-ink">
                        <x-application-logo class="h-8 w-8 text-accent-text" />
                        <span class="text-base font-semibold tracking-tight">Hệ thống Quản lý Văn bản</span>
                    </a>

                    <div class="mt-14 max-w-md">
                        <h1 class="text-2xl font-medium leading-snug text-ink">
                            Điều hành văn bản và xử lý công việc theo phòng ban
                        </h1>
                        <p class="mt-3 text-sm leading-6 text-ink-secondary">
                            Môi trường làm việc nội bộ dành cho Văn thư, Lãnh đạo phòng ban, Chuyên viên và Quản trị viên hệ thống.
                        </p>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-xl border border-hairline bg-surface p-5 space-y-3.5">
                        <div class="flex items-start gap-3">
                            <x-icon name="shield-check" size="18" class="mt-0.5 text-accent-text" />
                            <div>
                                <p class="text-sm font-medium text-ink">Phân quyền theo vai trò và độ mật</p>
                                <p class="mt-0.5 text-[13px] text-ink-secondary">Kiểm soát truy cập riêng theo phòng ban và mức độ Thường, Mật, Tối mật.</p>
                            </div>
                        </div>
                        <div class="border-t border-hairline pt-3.5 flex items-start gap-3">
                            <x-icon name="paperclip" size="18" class="mt-0.5 text-accent-text" />
                            <div>
                                <p class="text-sm font-medium text-ink">Lưu trữ riêng tư và đối chiếu SHA-256</p>
                                <p class="mt-0.5 text-[13px] text-ink-secondary">Xác thực định dạng PDF/DOCX và kiểm tra toàn vẹn tệp khi tải xuống.</p>
                            </div>
                        </div>
                        <div class="border-t border-hairline pt-3.5 flex items-start gap-3">
                            <x-icon name="scroll-text" size="18" class="mt-0.5 text-accent-text" />
                            <div>
                                <p class="text-sm font-medium text-ink">Nhật ký kiểm toán bất biến</p>
                                <p class="mt-0.5 text-[13px] text-ink-secondary">Ghi nhận đầy đủ phiên đăng nhập, phê duyệt, tải tệp và truy cập bị từ chối.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Quy trình 4 bước: Tiếp nhận · Trình duyệt · Phân công · Lưu trữ</span>
                    </div>
                </div>
            </div>

            {{-- Right auth form column --}}
            <div class="lg:col-span-7 flex flex-col justify-between p-6 sm:p-10">
                <div class="flex items-center justify-between">
                    <a href="/" class="inline-flex lg:hidden items-center gap-2.5 text-ink">
                        <x-application-logo class="h-7 w-7 text-accent-text" />
                        <span class="text-[15px] font-semibold">Quản lý Văn bản</span>
                    </a>
                    <div class="ms-auto">
                        <x-theme-toggle compact />
                    </div>
                </div>

                <div class="w-full max-w-md mx-auto my-auto py-8">
                    <div class="archival-card p-6 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>

                <div class="text-center text-xs text-ink-muted">
                    Tài khoản truy cập được cấp và quản lý bởi Quản trị viên hệ thống.
                </div>
            </div>
        </div>
    </body>
</html>
