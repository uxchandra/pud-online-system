<?php

namespace App\Livewire;

use App\Models\StoEvent;
use App\Models\Token;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Form login tanpa reload: dikirim lewat Livewire, lalu pindah ke dashboard lewat wire:navigate.
 * Aturannya sama dengan AuthenticatedSessionController@store + LoginRequest
 * (token sistem expired, blokir STO, batas 5x percobaan, remember me, intended URL).
 */
class LoginForm extends Component
{
    public $username = '';
    public $password = '';
    public $remember = false;

    public function login()
    {
        $this->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Sistem expired / diblokir STO: tampilkan modal di halaman login
        if (Token::systemExpired()) {
            $this->dispatch('login-modal', jenis: 'token');
            return;
        }
        if ($sto = self::stoBlockingEventFor($this->username)) {
            $this->dispatch('login-modal', jenis: 'sto', namaEvent: $sto->nama_event);
            return;
        }

        $kunci = Str::transliterate(Str::lower($this->username) . '|' . request()->ip());
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            event(new Lockout(request()));
            $detik = RateLimiter::availableIn($kunci);
            $this->addError('username', trans('auth.throttle', ['seconds' => $detik, 'minutes' => ceil($detik / 60)]));
            return;
        }

        if (!Auth::attempt(['username' => $this->username, 'password' => $this->password], (bool) $this->remember)) {
            RateLimiter::hit($kunci);
            $this->reset('password');
            $this->addError('username', 'Username atau password salah');
            return;
        }

        RateLimiter::clear($kunci);
        session()->regenerate();

        $this->arahkan($this->tujuanSetelahLogin());
    }

    private function tujuanSetelahLogin(): string
    {
        if (Auth::user()?->role?->role === 'admin scanner') {
            return route('mobile.dashboard');
        }

        $tujuan = session()->pull('url.intended', route('dashboard'));

        // Cegah redirect loop ke halaman login/register
        return str_contains($tujuan, '/login') || str_contains($tujuan, '/register') ? route('dashboard') : $tujuan;
    }

    // Halaman yang terdaftar di config/navigasi.php dibuka tanpa reload; selain itu redirect biasa
    private function arahkan(string $url): void
    {
        $path = '/' . ltrim(parse_url($url, PHP_URL_PATH) ?? '/', '/');
        $bolehNavigate = in_array($path, config('navigasi.tabler.halaman'), true)
            || collect(config('navigasi.tabler.awalan'))->contains(fn ($awalan) => str_starts_with($path, rtrim($awalan, '/') . '/'));

        $this->redirect($url, navigate: $bolehNavigate);
    }

    /**
     * Event STO aktif yang memblokir user ini (hanya admin divisi & kepala divisi), atau null.
     */
    public static function stoBlockingEventFor(?string $username): ?StoEvent
    {
        if (!$username) {
            return null;
        }

        $role = User::with('role')->where('username', $username)->first()?->role?->role;

        if (!\in_array($role, ['admin divisi', 'kepala divisi'], true)) {
            return null;
        }

        return StoEvent::where('status', 'active')
            ->where('is_blocking', true)
            ->first();
    }

    public function render()
    {
        return view('livewire.login-form');
    }
}
