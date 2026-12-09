<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($validated, $this->remember)) {
            $this->addError('email', 'The provided credentials are incorrect.');

            return;
        }

        request()->session()->regenerate();

        $this->redirectIntended(default: route('game.dashboard'), navigate: true);
    }
};
?>

<div class="auth-page">
    <section class="auth-card">
        <header class="auth-brand">
            <h1>SHADOWFALL</h1>
            <p>Your legend begins in the darkness.</p>
        </header>

        <h2 class="auth-heading">Welcome back</h2>

        <form wire:submit="login">
            <div class="auth-field">
                <label for="email" class="auth-label">Email address</label>
                <input id="email" type="email" wire:model="email" autocomplete="email" class="auth-input"
                    placeholder="you@example.com" required>

                @error('email')
                    <p class="auth-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="auth-field">
                <label for="password" class="auth-label">Password</label>
                <input id="password" type="password" wire:model="password" autocomplete="current-password"
                    class="auth-input" placeholder="Enter your password" required>

                @error('password')
                    <p class="auth-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-stone-400">
                <input type="checkbox" wire:model="remember"
                    class="rounded border-shadow-700 bg-shadow-950 text-gold-400 focus:ring-gold-400">
                Remember me
            </label>

            <button type="submit" class="auth-button">
                Enter the realm
            </button>
        </form>

        <p class="auth-footer">
            New to Shadowfall?
            <a href="{{ route('register') }}" class="auth-link" wire:navigate>Create an account</a>
        </p>
    </section>
</div>
