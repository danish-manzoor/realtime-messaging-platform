<?php

use Livewire\Component;
use App\Models\Chat;
use App\Models\Conversation;
use App\Events\MessageSendEvent;
use App\Events\MessageReadEvent;
use App\Events\UserTypingEvent;

new class extends Component {
    public $selectedConversation;
    public $body;
    public $loadedMessages;
    public $query;
    public bool $isTyping = false;
    public $paginate_var = 10;


    public function sendMessage()
    {
        $this->validate([
            'body' => 'required|string',
        ]);

        $receiver = $this->selectedConversation->getReceiver();

        if (!$receiver) {
            return;
        }

        $createdMessage = Chat::create([
            'conversation_id' => $this->selectedConversation->id,
            'sender_id' => auth()->id(),
            'receiver_id' => $receiver->id,
            'body' => $this->body,
        ]);
        $this->loadedMessages->push($createdMessage);
        Log::info("selected conversation id: " . $this->selectedConversation->id);
        // Update conversation timestamp - touch() is Laravel's recommended method
        $this->selectedConversation->touch();

        // Reload to get the updated timestamp for broadcasting
        $this->selectedConversation->refresh();

        // Optimistic UI update
        $this->reset('body');
        $this->dispatch('scroll-bottom');


        // Refresh sidebar on both sender and receiver
        $this->dispatch('refreshChatSidebarList');

        // Broadcast to receiver
        broadcast(new MessageSendEvent(
            auth()->user(),
            $createdMessage,
            $this->selectedConversation,
            $receiver->id
        ));

        // Stop typing indicator on send
        $this->broadcastTyping(false);
    }

    public function getListeners()
    {

        $auth_id = auth()->id();
        $conversation_id = $this->selectedConversation->id;
        return [
            "echo-private:chat.{$auth_id},MessageSendEvent" => 'broadcastedNotifications',
            "echo-private:chat.{$auth_id},MessageReadEvent" => 'handleMessageRead',
            "echo-private:conversation.{$conversation_id},.UserTypingEvent" => 'handleTyping',
            'user-presence-updated' => 'refreshSelectedConversation',
        ];
    }


    public function broadcastedNotifications($event): void
    {
        if ($event['conversation_id'] == $this->selectedConversation->id) {
            $this->dispatch('scroll-bottom');

            // Fetch and update in a single query
            $newMessage = Chat::find($event['message_id']);

            if ($newMessage && auth()->id() == $newMessage->receiver_id) {
                // Batch update delivered_at and read_at
                $newMessage->update([
                    'delivered_at' => now(),
                    'read_at' => now(),
                ]);

                $this->loadedMessages->push($newMessage);

                // Refresh sidebar to show updated conversation
                $this->dispatch('refreshChatSidebarList');

                $receiver = $this->selectedConversation->getReceiver();
                if ($receiver) {
                    broadcast(new MessageReadEvent(
                        $this->selectedConversation->id,
                        $receiver->id,
                        'read'
                    ));
                }
            }
        }
    }

    public function handleMessageRead($event): void
    {
        if ($event['conversation_id'] == $this->selectedConversation->id) {
            $status = $event['status'] ?? 'read';

            $this->loadedMessages->each(function ($message) use ($status) {
                if ($message->sender_id === auth()->id()) {
                    if ($status === 'delivered' && is_null($message->delivered_at)) {
                        //  Grey double tick
                        $message->delivered_at = now();
                    }

                    if ($status === 'read') {
                        //Blue double tick
                        $message->delivered_at = $message->delivered_at ?? now();
                        $message->read_at = now();
                    }
                }
            });
        }
    }

    public function broadcastTyping(bool $typing): void
    {
        broadcast(new UserTypingEvent(
            $this->selectedConversation->id,
            auth()->id(),
            auth()->user()->name,
            $typing
        ));
    }

    public function handleTyping($event): void
    {
        Log::info("Received typing status: " . ($event['is_typing'] ? 'typing...' : 'stopped typing') . " from user ID: " . $event['sender_id']);
        // Only show indicator if it's the other person typing
        if ($event['sender_id'] !== auth()->id()) {
            $this->isTyping = $event['is_typing'];
        }
    }

    public function refreshSelectedConversation()
    {
        $this->selectedConversation = Conversation::find($this->selectedConversation->id);
    }


    public function loadMessages()
    {
        $userId = auth()->id();
        $conversationId = $this->selectedConversation->id;

        // Count messages in this conversation for current user
        $count = Chat::where('conversation_id', $conversationId)
            ->where(function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('sender_id', $userId)
                        ->whereNull('sender_deleted_at');
                })->orWhere(function ($q) use ($userId) {
                    $q->where('receiver_id', $userId)
                        ->whereNull('receiver_deleted_at');
                });
            })
            ->count();

        // Fetch only needed messages
        $this->loadedMessages = Chat::where('conversation_id', $conversationId)
            ->where(function ($query) use ($userId) {
                $query->where(function ($q) use ($userId) {
                    $q->where('sender_id', $userId)->whereNull('sender_deleted_at');
                })->orWhere(function ($q) use ($userId) {
                    $q->where('receiver_id', $userId)->whereNull('receiver_deleted_at');
                });
            })
            ->orderBy('created_at', 'asc')
            ->skip(max(0, $count - $this->paginate_var))
            ->take($this->paginate_var)
            ->get();

        return $this->loadedMessages;
    }

    public function mount($query = null): void
    {
        $this->selectedConversation = Conversation::findOrFail($query);

        $userId = auth()->id();
        $conversationId = $this->selectedConversation->id;

        // Batch update all unread messages at once (single query)
        Chat::where('conversation_id', $conversationId)
            ->where('receiver_id', $userId)
            ->whereNull('read_at')
            ->update([
                'delivered_at' => now(),
                'read_at' => now(),
            ]);

        $receiver = $this->selectedConversation->getReceiver();

        if ($receiver) {
            // Notify sender with read status
            broadcast(new MessageReadEvent(
                $conversationId,
                $receiver->id,
                'read'
            ));
        }

        $this->loadMessages();
    }

    public function loadMore(): void
    {
        #increment
        $this->paginate_var += 10;

        #call loadMessages()

        $this->loadMessages();


        #update the chat height
        // $this->dispatchBrowserEvent('update-chat-height');
    }
};
?>

<div class="h-screen bg-gray-50">
    <div class="flex h-[calc(100vh)]">

        <!-- Sidebar - hidden on mobile when a conversation is open -->
        <div class="w-full md:w-80 lg:w-96 bg-white border-r border-gray-200 flex flex-col
                    {{ $selectedConversation ? 'hidden md:flex' : 'flex' }}">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-2xl font-bold text-gray-900">Chats</h2>
            </div>

            <livewire:pages::chat.conversation-list :selectedConversation="$selectedConversation" :query="$query" />
        </div>

        <!-- Chat Area - hidden on mobile when no conversation selected -->
        <div class="flex-1 flex-col bg-gray-50
                    {{ $selectedConversation ? 'flex' : 'hidden md:flex' }}">

            @if($selectedConversation)
                <!-- Chat Header -->
                <div class="flex items-center gap-3 p-4 bg-white border-b border-gray-200 flex-shrink-0">

                    <!-- Back button: only visible on mobile -->
                    <a href="{{ route('chat') }}" wire:navigate
                        class="md:hidden flex items-center justify-center w-9 h-9 rounded-full hover:bg-gray-100 transition flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-600" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>

                    <div class="relative">
                        <img src="{{ $selectedConversation->getReceiver()->avatar_url }}" alt=""
                            class="w-12 h-12 rounded-full">

                        @if($selectedConversation->getReceiver()->is_online)
                            <span
                                class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></span>
                        @else
                            <span
                                class="absolute bottom-0 right-0 w-3 h-3 bg-gray-300 border-2 border-white rounded-full"></span>
                        @endif
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900">
                            {{ $selectedConversation->getReceiver()->name }}
                        </h3>

                        {{-- Online/Last seen status --}}
                        @if($selectedConversation->getReceiver()->is_online)
                            <p class="text-xs text-green-500 font-medium">Online</p>
                        @elseif($selectedConversation->getReceiver()->last_seen)
                            <p class="text-xs text-gray-400">
                                {{ $selectedConversation->getReceiver()->last_seen_label }}
                            </p>
                        @else
                            <p class="text-xs text-gray-400">Offline</p>
                        @endif
                    </div>
                </div>

                <!-- Messages Area -->
                <div x-data="{
                                                                                                                                                                                                                                                                                                                                                                                                                    height: 0,
                                                                                                                                                                                                                                                                                                                                                                                                                    newHeight: 0,
                                                                                                                                                                                                                                                                                                                                                                                                                    oldHeight: 0,
                                                                                                                                                                                                                                                                                                                                                                                                                    init() {
                                                                                                                                                                                                                                                                                                                                                                                                                        this.height = this.$el.scrollHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                        this.$el.scrollTop = this.$el.scrollHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                    }
                                                                                                                                                                                                                                                                                                                                                                                                                }"
                    x-on:scroll="
                                                                                                                                                                                                                                                                                                                                                                                                                    if ($el.scrollTop <= 0) {
                                                                                                                                                                                                                                                                                                                                                                                                                        oldHeight = $el.scrollHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                        $wire.loadMore().then(() => {
                                                                                                                                                                                                                                                                                                                                                                                                                            newHeight = $el.scrollHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                            $el.scrollTop = newHeight - oldHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                            height = newHeight;
                                                                                                                                                                                                                                                                                                                                                                                                                        });
                                                                                                                                                                                                                                                                                                                                                                                                                    }
                                                                                                                                                                                                                                                                                                                                                                                                                "
                    x-on:scroll-bottom.window="$el.scrollTop = $el.scrollHeight"
                    class="flex-1 overflow-y-auto p-6 space-y-4">
                    @foreach($loadedMessages as $key => $message)
                        @if($message->sender_id === auth()->id())
                            <div class="flex justify-end">
                                <div
                                    class="max-w-[75%] bg-white border border-gray-100 px-4 py-3 rounded-2xl rounded-tl-none shadow-sm">
                                    <p class="text-gray-800 text-sm md:text-base">{{ $message->body }}</p>
                                    {{-- Timestamp + tick --}}
                                    <div class="flex items-center justify-end gap-1 mt-1">
                                        <span class="text-[10px] text-gray-400">
                                            {{ $message->created_at->format('g:i A') }}
                                        </span>
                                        @include('components.message-tick', ['message' => $message])
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="flex justify-start">
                                <div class="max-w-[75%] bg-green-500 text-white px-4 py-3 rounded-2xl rounded-tr-none shadow-sm">
                                    <p class="text-sm md:text-base">{{ $message->body }}</p>
                                    {{-- Timestamp only for received messages --}}
                                    <div class="flex items-center justify-end mt-1">
                                        <span class="text-[10px] text-green-100">
                                            {{ $message->created_at->format('g:i A') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>


                <!-- Message Input -->
                <div class="p-4 bg-white border-t border-gray-200 flex-shrink-0">
                    {{-- Typing Indicator --}}
                    @if($isTyping)
                        <div class="flex justify-start" id="typing-indicator">
                            <div class="px-4 py-3 rounded-2xl rounded-tr-none flex items-center gap-1">
                                <span class="w-2.5 h-2.5 bg-gray-400 rounded-full animate-bounce [animation-delay:0ms]"></span>
                                <span
                                    class="w-2.5 h-2.5 bg-gray-400 rounded-full animate-bounce [animation-delay:150ms]"></span>
                                <span
                                    class="w-2.5 h-2.5 bg-gray-400 rounded-full animate-bounce [animation-delay:300ms]"></span>
                            </div>
                        </div>
                    @endif
                    <form wire:submit="sendMessage" class="flex items-center gap-3">
                        <input type="text" spellcheck="true" wire:model="body" placeholder="Type a message..."
                            class="flex-1 border border-gray-300 rounded-full px-5 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            x-data="{
                                                                                                            typingTimer: null,
                                                                                                            onTyping() {
                                                                                                                $wire.broadcastTyping(true);
                                                                                                                clearTimeout(this.typingTimer);
                                                                                                                this.typingTimer = setTimeout(() => {
                                                                                                                    $wire.broadcastTyping(false);
                                                                                                                }, 2000);
                                                                                                            }
                                                                                                        }"
                            x-on:input="onTyping()" x-on:blur="
                                                                                                            clearTimeout(typingTimer);
                                                                                                            $wire.broadcastTyping(false);
                                                                                                        ">
                        <button type="submit"
                            class="bg-blue-500 hover:bg-blue-600 text-white px-8 py-3 rounded-full font-medium transition duration-200 ease-in-out transform hover:scale-105">
                            Send
                        </button>
                    </form>
                </div>

            @else
                <!-- No conversation selected - desktop only -->
                <div class="hidden md:flex flex-1 items-center justify-center">
                    <div class="text-center text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M8 10h.01M12 10h.01M16 10h.01M21 16c0 1.1-.9 2-2 2H5l-4 4V5a2 2 0 012-2h16a2 2 0 012 2v11z" />
                        </svg>
                        <h3 class="text-xl font-semibold text-gray-500 mb-1">No conversation selected</h3>
                        <p class="text-sm">Choose a conversation from the sidebar to start chatting</p>
                    </div>
                </div>
            @endif
        </div>

    </div>
</div>