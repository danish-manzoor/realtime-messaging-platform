<?php

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatar = null;
    public ?string $avatarPreview = null;
    public bool $isDragging = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->avatarPreview = Auth::user()->avatar_url ?? null;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $rules = $this->profileRules($user->id);
        $rules['avatar'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'];

        $validated = $this->validate($rules);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($this->avatar) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $this->avatar->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->save();

        $this->avatar = null;
        $this->avatarPreview = $user->avatar ? Storage::url($user->avatar) : null;

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Handle avatar file upload and generate preview.
     */
    public function updatedAvatar(): void
    {
        $this->validate([
            'avatar' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);

        $this->avatarPreview = $this->avatar->temporaryUrl();
    }

    /**
     * Remove the current avatar.
     */
    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = null;
        $user->save();

        $this->avatar = null;
        $this->avatarPreview = null;
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));
            return;
        }

        $user->sendEmailVerificationNotification();
        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && !Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return !Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Profile Settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Avatar Upload --}}
            <div>
                <flux:label>{{ __('Avatar') }}</flux:label>

                <div class="mt-2 flex items-start gap-5">
                    {{-- Current Avatar Preview --}}
                    <div class="shrink-0">
                        @if ($avatarPreview)
                            <div class="relative group w-20 h-20">
                                <img src="{{ $avatarPreview }}" alt="{{ __('Avatar preview') }}"
                                    class="w-20 h-20 rounded-full object-cover ring-2 ring-zinc-200 dark:ring-zinc-700" />
                                <button type="button" wire:click="removeAvatar"
                                    class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-red-500 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-150 hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-400"
                                    title="{{ __('Remove avatar') }}">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @else
                            <div
                                class="w-20 h-20 rounded-full bg-zinc-100 dark:bg-zinc-800 ring-2 ring-zinc-200 dark:ring-zinc-700 flex items-center justify-center">
                                <svg class="w-9 h-9 text-zinc-400 dark:text-zinc-500" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    {{-- Drag & Drop Zone --}}
                    <div class="flex-1" x-data="{
                            isDragging: false,
                            handleDrop(e) {
                                this.isDragging = false;
                                const files = e.dataTransfer.files;
                                if (files.length === 0) return;
                                const file = files[0];
                                if (!file.type.startsWith('image/')) return;
                                // Assign to Livewire file input
                                const input = $refs.fileInput;
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                input.files = dt.files;
                                input.dispatchEvent(new Event('change'));
                            }
                        }" @dragover.prevent="isDragging = true" @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop($event)">
                        <label for="avatar-upload"
                            :class="isDragging
                                ? 'border-blue-400 bg-blue-50 dark:bg-blue-950/30 dark:border-blue-500'
                                : 'border-zinc-300 dark:border-zinc-600 hover:border-zinc-400 dark:hover:border-zinc-500 bg-white dark:bg-zinc-900'"
                            class="flex flex-col items-center justify-center w-full min-h-[7rem] border-2 border-dashed rounded-xl cursor-pointer transition-colors duration-150 px-4 py-5">
                            <div class="flex flex-col items-center gap-2 pointer-events-none select-none">
                                <svg class="w-8 h-8 text-zinc-400 dark:text-zinc-500" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                                <div class="text-center">
                                    <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">
                                        {{ __('Drop your image here, or') }}
                                        <span
                                            class="text-blue-600 dark:text-blue-400 underline underline-offset-2">{{ __('browse') }}</span>
                                    </span>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                        {{ __('JPG, PNG, GIF or WebP — max 2 MB') }}
                                    </p>
                                </div>
                            </div>

                            <input id="avatar-upload" type="file" class="sr-only"
                                accept="image/jpeg,image/png,image/gif,image/webp" wire:model="avatar" x-ref="fileInput"
                                data-test="avatar-upload-input" />
                        </label>

                        @error('avatar')
                            <flux:text class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</flux:text>
                        @enderror

                        <div wire:loading wire:target="avatar"
                            class="mt-2 flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 14 0 14 5.373c0 5.373-.12 10.236-3.11 13.31z"></path>
                            </svg>
                            {{ __('Uploading…') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

                <x-action-message class="me-3" on="profile-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
