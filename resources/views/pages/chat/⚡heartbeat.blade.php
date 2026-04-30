<?php

use Livewire\Component;

new class extends Component {
    public function ping(): void
    {
        auth()->user()->update([
            'is_online' => true,
            'last_seen' => now(),
        ]);
    }
};
?>

<div x-data x-init="
        Echo.join('online')
            .here((users) => {
                console.log('Users currently online:', users)
            })
            .joining((user) => {
                console.log('User joined:', user)
                $dispatch('user-presence-updated')
            })
            .leaving((user) => {
                console.log('User left:', user)
                $dispatch('user-presence-updated')
            });

        setInterval(() => {
            $wire.ping()
        }, 30000)
    "></div>
