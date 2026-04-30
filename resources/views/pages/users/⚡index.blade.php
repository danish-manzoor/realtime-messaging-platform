<?php

use Livewire\Component;
use App\Models\User;
use App\Models\Conversation;

use App\Http\Resources\UserResouceList;
new class extends Component {
    public $users = [];
    public function mount()
    {
        // Sample users data
        $this->users = UserResouceList::collection(User::where('id', '!=', auth()->id())->get())->resolve();
        // dd($this->users);
    }

    public function message($userId)
    {
        $authenticatedUserId = auth()->id();

        //check if conversation already exist

        $existingConversation = Conversation::where(function ($query) use ($authenticatedUserId, $userId) {
            $query->where('sender_id', $authenticatedUserId)
                ->where('receiver_id', $userId);
        })->orWhere(function ($query) use ($authenticatedUserId, $userId) {
            $query->where('sender_id', $userId)
                ->where('receiver_id', $authenticatedUserId);
        })->first();


        if ($existingConversation) {
            return redirect()->route('chat.conversation', $existingConversation->id);
        }

        // Create Conversation
        $createdConversation = Conversation::create([
            'sender_id' => $authenticatedUserId,
            'receiver_id' => $userId
        ]);

        return redirect()->route('chat.conversation', $createdConversation->id);

    }
};
?>

<div>
    <div class="max-w-6xl mx-auto my-16">

        <h5 class="text-center text-5xl font-bold py-3">Users</h5>



        <div class="grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 p-2 ">

            @foreach ($users as $key => $user)



                {{-- child --}}
                <div class="w-full bg-white border border-gray-200 rounded-lg p-5 shadow">

                    <div class="flex flex-col items-center pb-10">

                        <img src="{{ $user['avatar'] }}" alt="image" class="w-24 h-24 mb-2 5 rounded-full shadow-lg">

                        <h5 class="mb-1 text-xl font-medium text-gray-900 ">
                            {{$user['name']}}
                        </h5>
                        <span class="text-sm text-gray-500">{{$user['email']}} </span>

                        <div class="flex mt-4 space-x-3 md:mt-6">


                            <button wire:click="message({{$user['id']}})"
                                class="flex items-center px-2 py-1 cursor-pointer text-sm font-medium text-white bg-blue-600 rounded-xl shadow hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">

                                <!-- Icon -->


                                Send Message
                            </button>



                        </div>

                    </div>


                </div>

            @endforeach
        </div>




    </div>
</div>
