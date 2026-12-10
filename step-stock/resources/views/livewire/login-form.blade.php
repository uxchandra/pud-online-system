<div>
    @if (session('status'))
        <div class="notification success-notification">
            <svg class="notification-icon" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
            </svg>
            <div class="notification-content">
                <div class="notification-title success-title">Berhasil</div>
                <div>{{ session('status') }}</div>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="notification error-notification">
            <svg class="notification-icon" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
            </svg>
            <div class="notification-content">
                <div class="notification-title error-title">Login Gagal</div>
                <div>{{ $errors->first() }}</div>
            </div>
        </div>
    @endif

    {{-- Dikirim lewat Livewire (tanpa reload); action/method tetap ada sebagai cadangan bila JavaScript tidak jalan --}}
    <form method="POST" action="{{ route('login') }}" id="loginForm" wire:submit="login">
        @csrf
        <div class="input-group">
            <label for="username" class="input-label">Username</label>
            <input id="username" class="text-input {{ $errors->has('username') ? 'has-error' : '' }}" type="text" name="username"
                wire:model="username" required autocomplete="username" autofocus>
        </div>

        <div class="input-group">
            <label for="password" class="input-label">Password</label>
            <input id="password" class="text-input {{ $errors->has('password') ? 'has-error' : '' }}" type="password" name="password"
                wire:model="password" required autocomplete="current-password">
        </div>

        <div class="remember-me">
            <input id="remember_me" type="checkbox" name="remember" wire:model="remember">
            <span>Remember me</span>
        </div>

        <div>
            <button type="submit" class="primary-button" wire:loading.attr="disabled" wire:target="login">
                <span wire:loading.remove wire:target="login">Login</span>
                <span wire:loading wire:target="login"><span class="loading-spinner"></span>Memproses...</span>
            </button>
        </div>
    </form>
</div>
