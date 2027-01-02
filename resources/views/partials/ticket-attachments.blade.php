@if ($attachments->isNotEmpty())
    @php
        $publicToken = $publicToken ?? null;
    @endphp
    <div class="mt-4 flex flex-wrap gap-3">
        @foreach ($attachments as $attachment)
            <a href="{{ $attachment->downloadUrl($publicToken) }}"
               class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
               target="_blank" rel="noopener noreferrer">
                @if ($attachment->isImage())
                    <img src="{{ $attachment->previewUrl($publicToken) }}" alt="{{ $attachment->original_name }}" class="h-10 w-10 rounded object-cover" />
                @endif
                <span>{{ $attachment->original_name }}</span>
            </a>
        @endforeach
    </div>
@endif
