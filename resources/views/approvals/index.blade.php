<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-lg font-medium text-ink truncate">Hàng chờ Phê duyệt Văn bản</h1>
                <p class="text-xs text-ink-secondary tabular">
                    {{ number_format($documents->total()) }} văn bản thuộc phòng ban đang chờ xem xét
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        <div class="archival-card overflow-hidden">
            @if ($documents->isEmpty())
                <x-empty-state
                    icon="check-circle"
                    title="Không có văn bản nào đang chờ duyệt"
                    description="Tất cả văn bản trình duyệt thuộc phòng ban của bạn đã được xử lý."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="archival-table">
                        <thead>
                            <tr>
                                <th>Số hiệu</th>
                                <th>Trích yếu</th>
                                <th>Loại</th>
                                <th>Độ mật</th>
                                <th>Người trình</th>
                                <th>Ban hành / Hạn</th>
                                <th class="text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($documents as $doc)
                                @php
                                    $confDot = match ($doc->confidentiality?->value) {
                                        'secret' => 'bg-danger',
                                        'confidential' => 'bg-warning',
                                        default => 'bg-ink-muted/50',
                                    };
                                    $confTone = match ($doc->confidentiality?->value) {
                                        'secret' => 'danger',
                                        'confidential' => 'warning',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full {{ $confDot }}"></span>
                                            <span class="font-mono text-[13px] font-medium text-ink tabular">{{ $doc->document_number }}</span>
                                        </div>
                                    </td>
                                    <td class="max-w-md">
                                        <a href="{{ route('documents.show', $doc) }}" class="font-medium text-ink hover:text-accent-text hover:underline line-clamp-1">
                                            {{ $doc->title }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap text-ink-secondary">{{ $doc->type?->label() }}</td>
                                    <td class="whitespace-nowrap">
                                        <x-badge :tone="$confTone" dot>{{ $doc->confidentiality?->label() }}</x-badge>
                                    </td>
                                    <td class="whitespace-nowrap text-ink">{{ $doc->creator?->name }}</td>
                                    <td class="whitespace-nowrap tabular">
                                        <div class="font-mono text-xs text-ink">{{ $doc->issued_date?->format('d/m/Y') }}</div>
                                        @if ($doc->deadline)
                                            <div class="mt-0.5 font-mono text-xs text-ink-muted">Hạn: {{ $doc->deadline->format('d/m/Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <a
                                            href="{{ route('documents.show', $doc) }}"
                                            class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 rounded-lg bg-accent hover:bg-accent-hover text-accent-fg text-xs font-medium transition-colors duration-150 ease-archival"
                                        >
                                            <span>Xem và duyệt</span>
                                            <x-icon name="chevron-right" size="14" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($documents->hasPages())
                    <div class="px-4 py-3.5 border-t border-hairline">
                        {{ $documents->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
