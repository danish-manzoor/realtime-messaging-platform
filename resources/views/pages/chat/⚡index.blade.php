<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public $selectedUser = null;
    public $message = '';
    public $messages = [];
    public $users = [];

    public function mount()
    {

        // Sample users data
        $this->users = [
            [
                'id' => 1,
                'name' => 'John Doe',
                'avatar' => 'https://i.pravatar.cc/40?img=1',
                'status' => 'online',
                'last_message' => 'Hey, are you available?',
                'last_message_time' => '2:45 PM',
                'unread_count' => 3,
            ],
            [
                'id' => 2,
                'name' => 'Sarah Wilson',
                'avatar' => 'https://i.pravatar.cc/40?img=5',
                'status' => 'offline',
                'last_message' => 'Thanks for the update!',
                'last_message_time' => 'Yesterday',
                'unread_count' => 0,
            ],
            [
                'id' => 3,
                'name' => 'Mike Johnson',
                'avatar' => 'https://i.pravatar.cc/40?img=8',
                'status' => 'online',
                'last_message' => 'See you tomorrow!',
                'last_message_time' => '11:30 AM',
                'unread_count' => 1,
            ],
        ];

        // Select first user by default
        $this->selectedUser = $this->users[0];
        $this->loadMessages();
    }

    public function selectUser($userId)
    {
        $this->selectedUser = collect($this->users)->firstWhere('id', $userId);
        $this->loadMessages();
    }

    public function loadMessages()
    {
        // Sample messages
        $this->messages = [
            [
                'id' => 1,
                'sender' => 'receiver',
                'message' => 'Hey! How are you doing?',
                'time' => '2:40 pm',
                'status' => null,
            ],
            [
                'id' => 2,
                'sender' => 'me',
                'message' => "I'm good! What about you?",
                'time' => '2:42 pm',
                'status' => 'sent',
            ],
            [
                'id' => 3,
                'sender' => 'me',
                'message' => "Let me know when you're free",
                'time' => '2:43 pm',
                'status' => 'delivered',
            ],
            [
                'id' => 4,
                'sender' => 'receiver',
                'message' => "Doing great! Let's schedule a call.",
                'time' => '2:44 pm',
                'status' => null,
            ],
        ];
    }

    public function sendMessage()
    {
        if (trim($this->message) === '') {
            return;
        }

        $this->messages[] = [
            'id' => count($this->messages) + 1,
            'sender' => 'me',
            'message' => $this->message,
            'time' => now()->format('g:i a'),
            'status' => 'sent',
        ];

        $this->message = '';
        $this->dispatch('message-sent');
    }
};
?>

<div class="h-screen bg-gray-50">


    <!-- Chat Container -->
    <div class="flex h-[calc(100vh-6rem)]">
        <!-- Sidebar - Conversations List -->
        <div class="w-full md:w-80 lg:w-96 bg-white border-r border-gray-200 flex flex-col">
            <!-- Sidebar Header -->
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-2xl font-bold text-gray-900">Chats</h2>
            </div>

            <!-- Conversations List -->
            <livewire:pages::chat.conversation-list />
        </div>

        <!-- Chat Area -->
        <div class="hidden md:flex flex-1 items-center justify-center">
            <!-- No Chat Selected -->
            <div class="flex-1 flex items-center justify-center">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z">
                        </path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No conversation selected</h3>
                    <p class="mt-1 text-sm text-gray-500">Choose a conversation from the sidebar to start chatting</p>
                </div>
            </div>
        </div>
    </div>
</div>