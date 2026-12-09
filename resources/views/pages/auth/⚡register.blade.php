<?php

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component {
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(CreateNewUser $creator): void
    {
        $user = $creator->create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ]);

        Auth::login($user);

        request()->session()->regenerate();

        $this->redirectRoute('game.hero.create', navigate: true);
    }
};
?>

<div class="auth-page">
    <section class="auth-card">
        <header class="auth-brand">
            <h1>SHADOWFALL</h1>
            <p>A new adventure awaits.</p>
        </header>

        <h2 class="auth-heading">Create your account</h2>

        <form wire:submit="register">
            <div class="auth-field">
                <label for="name" class="auth-label">Adventurer name</label>
                <input id="name" type="text" wire:model="name" autocomplete="name" class="auth-input"
                    placeholder="Your name" required>

                @error('name')
                    <p class="auth-error">{{ $message }}</p>
                @enderror
            </div>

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
                <input id="password" type="password" wire:model="password" autocomplete="new-password"
                    class="auth-input" placeholder="Create a password" required>

                @error('password')
                    <p class="auth-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="auth-field">
                <label for="password_confirmation" class="auth-label">Confirm password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation"
                    autocomplete="new-password" class="auth-input" placeholder="Repeat your password" required>
            </div>

            <button type="submit" class="auth-button">
                Begin your journey
            </button>
        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="{{ route('login') }}" class="auth-link" wire:navigate>Sign in</a>
        </p>
    </section>
</div>
