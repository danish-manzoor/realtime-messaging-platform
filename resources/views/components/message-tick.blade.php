@if($message->sender_id === auth()->id())
    <span class="inline-flex items-center ml-1">
        @if($message->isRead())
            {{-- Blue double tick --}}
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1 13L6 18L14 6" stroke="#3B82F6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M9 13L14 18L23 6" stroke="#3B82F6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @elseif($message->isDelivered())
            {{-- Grey double tick --}}
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1 13L6 18L14 6" stroke="#9CA3AF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M9 13L14 18L23 6" stroke="#9CA3AF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @else
            {{-- Grey single tick --}}
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 13L10 18L19 6" stroke="#9CA3AF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @endif
    </span>
@endif
