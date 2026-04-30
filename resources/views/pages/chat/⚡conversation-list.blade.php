<?php

use Livewire\Component;
use App\Models\User;
use App\Models\Conversation;
use App\Http\Resources\UserResouceList;
use Livewire\Attributes\On;



new class extends Component {
    public $selectedConversation;
    public $query;
    public $conversations;

    public function getListeners()
    {
        $auth_id = auth()->id();
        return [
            'refreshChatSidebarList' => 'refreshSidebarConversation',
            "echo-private:chat.{$auth_id},MessageSendEvent" => 'onMessageReceived',
            'user-presence-updated' => 'handlePresenceUpdate',
        ];
    }

    #[On('refreshChatSidebarList')]
    public function refreshSidebarConversation()
    {
        $this->loadConversations();
    }

    public function onMessageReceived($event)
    {
        // Refresh sidebar when a message is received
        $this->loadConversations();
    }

    public function handlePresenceUpdate()
    {
        $this->loadConversations();
    }


    public function loadConversations()
    {
        $userId = auth()->id();

        $this->conversations = Conversation::where(function ($query) use ($userId) {
            $query->where('sender_id', $userId)
                ->orWhere('receiver_id', $userId);
        })
            ->with([
                'sender',
                'receiver',
                'messages' => function ($query) {
                    $query->latest()->take(1);
                }
            ])
            ->orderBy('updated_at', 'desc')
            ->get();
    }

    public function mount()
    {
        $this->loadConversations();
    }

    public function selectUser($id)
    {
        // dd($this->loadConversations());
        $this->redirect(route('chat.conversation', $id));
    }
};
?>


<!-- Conversations List -->
<div class="flex-1 overflow-y-auto" x-data x-init="
    setTimeout(() => {
        const conversationElement = document.getElementById('conversation-{{ $selectedConversation?->id }}');
        if (conversationElement) {
            conversationElement.scrollIntoView({ behavior: 'smooth' });
        }
    }, 200)
">
    @foreach($conversations as $key => $conversation)
        <?php    $receiver = $conversation->getReceiver(); ?>
        <a id="conversation-{{ $conversation->id }}" href="{{ route('chat.conversation', $conversation->id) }}"
            wire:navigate
            class="flex items-center gap-3 p-4 border-b border-gray-100 hover:bg-gray-50 cursor-pointer transition {{ $selectedConversation && $selectedConversation->id === $conversation->id ? 'bg-gray-50' : '' }}">
            <div class="relative flex-shrink-0">
                <img src="{{ $receiver->avatar_url }}" alt="" class="w-14 h-14 rounded-full">
                {{-- Real online/offline status --}}
                @if($receiver->is_online)
                    <span class="absolute bottom-0 right-0 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                @else
                    <span class="absolute bottom-0 right-0 w-4 h-4 bg-gray-300 border-2 border-white rounded-full"></span>
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-center mb-1">
                    <h4 class="font-semibold text-gray-900 truncate">{{ $receiver->name }}</h4>
                    @if ($conversation->unreadMessagesCount() > 0)
                        <span class="bg-blue-500 text-white text-xs font-medium px-2 py-1 rounded-full">
                            {{ $conversation->unreadMessagesCount() }}
                        </span>
                    @endif
                </div>
                <div class="flex justify-between items-center">
                    <p class="text-sm text-gray-500 truncate">{{ $conversation->messages?->first()?->body ?? ' ' }}</p>
                    <span
                        class="text-xs text-gray-400 ml-2 flex-shrink-0">{{ $conversation->messages?->first()?->created_at?->shortAbsoluteDiffForHumans() }}</span>

                </div>
            </div>
        </a>
    @endforeach
</div>