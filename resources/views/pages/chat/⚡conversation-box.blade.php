<?php

use Livewire\Component;

new class extends Component {
    //
};
?>

<div>
    <!-- Chat Header -->
    <div class="flex items-center gap-3 p-4 bg-white border-b border-gray-200 flex-shrink-0">
        <div class="relative">
            <img src="{{ $selectedUser['avatar'] }}" alt="{{ $selectedUser['name'] }}" class="w-12 h-12 rounded-full">
            @if($selectedUser['status'] === 'online')
                <span class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></span>
            @endif
        </div>
        <div>
            <h3 class="font-semibold text-gray-900">{{ $selectedUser['name'] }}</h3>
            <p class="text-sm {{ $selectedUser['status'] === 'online' ? 'text-green-500' : 'text-gray-500' }}">
                {{ ucfirst($selectedUser['status']) }}
            </p>
        </div>
    </div>

    <!-- Messages Area -->
    <div class="flex-1 overflow-y-auto p-6 space-y-4">
        @foreach($messages as $msg)
            @if($msg['sender'] === 'receiver')
                <!-- Received Message -->
                <div class="flex justify-start">
                    <div class="max-w-[75%] bg-white border border-gray-100 px-4 py-3 rounded-2xl rounded-tl-none shadow-sm">
                        <p class="text-gray-800 text-sm md:text-base">{{ $msg['message'] }}</p>
                        <div class="flex items-center justify-end mt-1">
                            <span class="text-xs text-gray-400">{{ $msg['time'] }}</span>
                        </div>
                    </div>
                </div>
            @else
                <!-- Sent Message -->
                <div class="flex justify-end">
                    <div class="max-w-[75%] bg-green-500 text-white px-4 py-3 rounded-2xl rounded-tr-none shadow-sm">
                        <p class="text-sm md:text-base">{{ $msg['message'] }}</p>
                        <div class="flex items-center justify-end gap-1 mt-1">
                            <span class="text-xs text-white/90">{{ $msg['time'] }}</span>
                            @if($msg['status'] === 'sent')
                                <!-- Single Check -->
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                    class="text-white/90" viewBox="0 0 16 16">
                                    <path
                                        d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425z" />
                                </svg>
                            @elseif($msg['status'] === 'delivered')
                                <!-- Double Check -->
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                    class="text-white/90" viewBox="0 0 16 16">
                                    <path
                                        d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0z" />
                                    <path d="m5.354 7.146.896.897-.707.707-.897-.896a.5.5 0 1 1 .708-.708z" />
                                </svg>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- Message Input -->
    <div class="p-4 bg-white border-t border-gray-200 flex-shrink-0">
        <form wire:submit="sendMessage" class="flex items-center gap-3">
            <input type="text" wire:model="message" placeholder="Type a message..."
                class="flex-1 border border-gray-300 rounded-full px-5 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            <button type="submit"
                class="bg-blue-500 hover:bg-blue-600 text-white px-8 py-3 rounded-full font-medium transition duration-200 ease-in-out transform hover:scale-105">
                Send
            </button>
        </form>
    </div>
</div>
