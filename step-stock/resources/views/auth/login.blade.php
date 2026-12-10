<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Step Warehouse</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/poppins-orbitron.css') }}">
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/png">
    <style id="login-css">
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body, html {
            height: 100%;
            overflow: auto;
            -webkit-overflow-scrolling: touch;
        }

        .bg-image {
            background-image: linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)), url('{{ asset('images/bg-4.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 15px;
            position: relative;
        }

        .home-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            z-index: 100;
        }

        .home-button:hover {
            transform: translateY(-3px);
            background-color: #ffffff;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }

        .home-icon {
            width: 24px;
            height: 24px;
            fill: #00b4d8;
            transition: fill 0.3s ease;
        }

        .home-button:hover .home-icon {
            fill: #0077b6;
        }

        /* System Expiry Label */
        .system-expiry {
            position: absolute;
            bottom: 20px;
            right: 20px;
            font-size: 12px;
            color: #fff;
            background: rgba(0, 0, 0, 0.6);
            padding: 8px 12px;
            border-radius: 8px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-family: 'Poppins', sans-serif;
        }

        .login-container {
            background: #ffffff;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 350px;
            margin: auto;
        }

        .logo-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .logo img {
            height: 50px;
            width: auto;
            margin-bottom: 0.5rem;
        }

        .logo-text {
            text-align: center;
            position: relative;
        }

        .logo-subtitle {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.2rem;
            font-weight: 900;
            color: #1a1a1a;
            letter-spacing: 2px;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .logo-subtitle span {
            display: block;
        }

        .logo-subtitle .system-text {
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 3px;
            color: #00b4d8;
            margin-top: 0.3rem;
        }

        .input-group {
            margin-bottom: 1rem;
        }

        .input-label {
            display: block;
            margin-bottom: 0.4rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            color: #333;
            font-size: 0.9rem;
        }

        .text-input {
            width: 100%;
            padding: 0.55rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: #f9fafb;
            color: #333;
            font-family: 'Poppins', sans-serif;
            font-size: 0.90rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .text-input:focus {
            outline: none;
            border-color: #00b4d8;
            box-shadow: 0 0 0 3px rgba(0, 180, 216, 0.1);
        }

        .primary-button {
            background: linear-gradient(90deg, #00b4d8, #0077b6);
            color: white;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1rem;
            transition: transform 0.2s ease, background 0.3s ease;
        }

        .primary-button:hover {
            transform: translateY(-2px);
            background: linear-gradient(90deg, #0096c7, #005f8c);
        }

        .primary-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .notification {
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.8rem;
            display: flex;
            align-items: flex-start;
        }

        .error-notification {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #dc2626;
        }

        .success-notification {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            color: #15803d;
        }

        .notification-icon {
            margin-right: 0.5rem;
            min-width: 16px;
            height: 16px;
            margin-top: 2px;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            margin-bottom: 0.2rem;
            font-size: 0.85rem;
        }

        .error-title {
            color: #ef4444;
        }

        .success-title {
            color: #22c55e;
        }

        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .remember-me input {
            margin-right: 0.5rem;
            width: 16px;
            height: 16px;
            accent-color: #00b4d8;
        }

        .remember-me span {
            font-family: 'Poppins', sans-serif;
            font-size: 0.85rem;
            color: #555;
        }

        .has-error {
            border-color: #ef4444;
        }

        /* Token Modal Styling */
        .token-modal {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background: rgba(0, 0, 0, 0.8) !important;
            backdrop-filter: blur(5px) !important;
            z-index: 9999 !important;
            display: none !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 20px;
        }
        
        .token-modal.show {
            display: flex !important;
        }
        
        .token-modal-content {
            background: #ffffff !important;
            border-radius: 16px !important;
            padding: 2rem !important;
            max-width: 450px !important;
            width: 100% !important;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.3) !important;
            text-align: center !important;
            position: relative !important;
            z-index: 10000 !important;
            font-family: 'Poppins', sans-serif;
        }

        .token-modal h3 {
            color: #1a1a1a !important;
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            margin-bottom: 1rem !important;
            font-family: 'Poppins', sans-serif;
        }

        .token-modal p {
            color: #666 !important;
            margin-bottom: 1.5rem !important;
            line-height: 1.6 !important;
            font-size: 0.9rem;
        }

        .token-input {
            width: 100% !important;
            padding: 0.75rem !important;
            border: 2px solid #e0e0e0 !important;
            border-radius: 8px !important;
            background: #f9fafb !important;
            color: #333 !important;
            font-size: 1rem !important;
            text-align: center !important;
            letter-spacing: 2px !important;
            margin-bottom: 1.5rem !important;
            transition: all 0.3s ease !important;
            outline: none !important;
            box-sizing: border-box !important;
            font-family: 'Poppins', sans-serif;
        }

        .token-input:focus {
            border-color: #00b4d8 !important;
            box-shadow: 0 0 0 3px rgba(0, 180, 216, 0.1) !important;
        }

        .token-buttons {
            display: flex !important;
            gap: 15px !important;
            justify-content: center !important;
        }

        .token-btn {
            padding: 0.75rem 1.5rem !important;
            border: none !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            cursor: pointer !important;
            transition: all 0.3s ease !important;
            outline: none !important;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
        }

        .token-btn-primary {
            background: linear-gradient(90deg, #00b4d8, #0077b6) !important;
            color: white !important;
        }

        .token-btn-primary:hover {
            background: linear-gradient(90deg, #0096c7, #005f8c) !important;
            transform: translateY(-2px) !important;
        }

        .token-btn-primary:disabled {
            opacity: 0.6 !important;
            cursor: not-allowed !important;
            transform: none !important;
        }

        .token-btn-secondary {
            background: #f3f4f6 !important;
            color: #374151 !important;
            border: 1px solid #d1d5db !important;
        }

        .token-btn-secondary:hover {
            background: #e5e7eb !important;
            transform: translateY(-2px) !important;
        }

        /* Loading spinner */
        .loading-spinner {
            border: 2px solid rgba(255, 255, 255, 0.3) !important;
            border-radius: 50% !important;
            border-top: 2px solid #ffffff !important;
            width: 16px !important;
            height: 16px !important;
            animation: spin 1s linear infinite !important;
            display: inline-block !important;
            margin-right: 8px !important;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Message styling */
        .token-message {
            margin-top: 1rem !important;
            padding: 0.75rem !important;
            border-radius: 8px !important;
            font-weight: 500 !important;
            font-size: 0.85rem;
        }

        .token-success {
            color: #15803d !important;
            background: #f0fdf4 !important;
            border: 1px solid #22c55e !important;
        }

        .token-error {
            color: #dc2626 !important;
            background: #fef2f2 !important;
            border: 1px solid #ef4444 !important;
        }

        @media screen and (max-height: 600px) {
            .login-container {
                padding: 1.5rem;
            }
            
            .logo img {
                height: 40px;
            }
            
            .logo-subtitle {
                font-size: 1rem;
            }
            
            .input-group {
                margin-bottom: 0.8rem;
            }

            .notification {
                padding: 0.6rem;
                margin-bottom: 0.8rem;
            }
            
            .home-button {
                width: 40px;
                height: 40px;
                top: 15px;
                left: 15px;
            }
            
            .home-icon {
                width: 20px;
                height: 20px;
            }

            .system-expiry {
                bottom: 15px;
                right: 15px;
                font-size: 11px;
                padding: 6px 10px;
            }
        }

        @media screen and (max-height: 480px) {
            .bg-image {
                padding: 8px;
            }

            .login-container {
                padding: 1rem;
                max-width: 300px;
            }
            
            .logo-container {
                margin-bottom: 1rem;
            }
            
            .logo img {
                height: 35px;
            }
            
            .logo-subtitle {
                font-size: 0.9rem;
            }
            
            .logo-subtitle .system-text {
                font-size: 0.75rem;
            }

            .input-label {
                font-size: 0.8rem;
                margin-bottom: 0.3rem;
            }

            .text-input {
                padding: 0.6rem;
                font-size: 0.9rem;
            }

            .primary-button {
                padding: 0.6rem;
                font-size: 0.9rem;
            }

            .notification {
                padding: 0.5rem;
                margin-bottom: 0.6rem;
                font-size: 0.75rem;
            }
            
            .notification-title {
                font-size: 0.8rem;
            }
            
            .home-button {
                width: 36px;
                height: 36px;
                top: 10px;
                left: 10px;
            }
            
            .home-icon {
                width: 18px;
                height: 18px;
            }

            .system-expiry {
                bottom: 10px;
                right: 10px;
                font-size: 10px;
                padding: 5px 8px;
            }

            .token-modal-content {
                padding: 1.5rem !important;
                max-width: 320px !important;
            }

            .token-buttons {
                flex-direction: column !important;
            }

            .token-btn {
                width: 100% !important;
            }
        }

        /* Prevent any potential conflicts */
        .token-modal * {
            box-sizing: border-box !important;
        }
    </style>
</head>
<body>
    <div class="bg-image">
        <a href="{{ url('/') }}" class="home-button" title="Kembali ke Halaman Utama">
            <svg class="home-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                <path d="M12 2.1L1 12h3v9h7v-6h2v6h7v-9h3L12 2.1zm0 2.691l6 5.4V19h-3v-6H9v6H6v-8.809l6-5.4z"/>
            </svg>
        </a>

        <!-- System Expiry Label -->
        <div class="system-expiry" id="systemExpiryLabel">
            Masa berlaku sistem hingga: <span id="expiryDate">{{ $expiryDate }}</span>
        </div>
        
        <div class="login-container">
            <div class="logo-container">
                <div class="logo">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Warehouse">
                </div>
                <div class="logo-text">
                    <p class="logo-subtitle">
                        <span>Warehouse</span>
                        <span class="system-text">SYSTEM</span>
                    </p>
                </div>
            </div>

            <livewire:login-form />
        </div>

        <!-- Token Modal -->
        <div class="token-modal {{ session('login_modal') === 'token' ? 'show' : '' }}" id="tokenModal">
            <div class="token-modal-content">
                <h3>Sistem Expired</h3>
                <p>Masa berlaku sistem telah habis. Silakan masukkan token baru untuk melanjutkan.</p>
                
                <form id="tokenForm">
                    <input 
                        type="text" 
                        id="tokenInput" 
                        class="token-input" 
                        placeholder="Masukkan token 32 digit"
                        maxlength="32"
                        required
                    >
                    
                    <div class="token-buttons">
                        <button type="submit" class="token-btn token-btn-primary" id="validateTokenBtn">
                            Validasi Token
                        </button>
                        <button type="button" class="token-btn token-btn-secondary" onclick="location.reload()">
                            Batal
                        </button>
                    </div>
                </form>
                
                <div id="tokenMessage" class="token-message" style="display: none;"></div>
            </div>
        </div>

        <!-- STO Blocking Modal -->
        <div class="token-modal {{ session('login_modal') === 'sto' ? 'show' : '' }}" id="stoModal">
            <div class="token-modal-content">
                <h3>Sistem Sedang Ditutup Sementara</h3>
                <p id="stoMessage" style="line-height: 1.8;">Sistem sedang ditutup sementara untuk proses STO.</p>

                <div style="background: #f0f9ff; padding: 1rem; border-radius: 8px; margin: 1.5rem 0; border-left: 4px solid #0ea5e9;">
                    <div style="font-size: 0.85rem; color: #0369a1; margin-bottom: 0.5rem;">
                        <strong>📅 Event:</strong> <span id="stoEventName">{{ session('sto_event_name', '-') }}</span>
                    </div>
                    <div style="font-size: 0.85rem; color: #0369a1;">
                        <strong>🕐 Dapat Diakses Kembali:</strong> <span> Pukul 13:00</span>
                    </div>
                </div>

                <div class="token-buttons" style="margin-top: 1.5rem;">
                    <button type="button" class="token-btn token-btn-secondary" onclick="location.reload()" style="width: 100%;">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form login (komponen Livewire) meminta modal token expired / blokir STO
        window.addEventListener('login-modal', (e) => {
            const { jenis, namaEvent } = e.detail;
            if (jenis === 'sto') document.getElementById('stoEventName').textContent = namaEvent || '-';
            document.getElementById(jenis === 'sto' ? 'stoModal' : 'tokenModal').classList.add('show');
        });

        // Setelah login berhasil, dashboard dibuka lewat wire:navigate (tanpa reload). Livewire tidak membuang
        // <style> halaman lama, padahal CSS login berisi aturan global (*, .input-group, ...) yang merusak tampilan
        // Tabler; jadi dihapus tepat saat halaman diganti.
        document.addEventListener('livewire:navigating', (e) => {
            e.detail.onSwap(() => document.getElementById('login-css')?.remove());
        }, { once: true });

        // Token System JavaScript
        (function() {
            'use strict';
            
            // Wait for DOM to be fully loaded
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTokenSystem);
            } else {
                initTokenSystem();
            }

            function initTokenSystem() {
                const tokenModal = document.getElementById('tokenModal');
                const tokenForm = document.getElementById('tokenForm');
                const tokenInput = document.getElementById('tokenInput');
                const validateTokenBtn = document.getElementById('validateTokenBtn');
                const tokenMessage = document.getElementById('tokenMessage');
                const expiryDateSpan = document.getElementById('expiryDate');

                // Handle token form submission
                if (tokenForm) {
                    tokenForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const token = tokenInput ? tokenInput.value.trim() : '';
                        
                        if (token.length !== 32) {
                            showTokenMessage('Token harus 32 karakter', 'error');
                            return;
                        }

                        // Show loading
                        if (validateTokenBtn) {
                            validateTokenBtn.innerHTML = '<span class="loading-spinner"></span>Memvalidasi...';
                            validateTokenBtn.disabled = true;
                        }

                        // Validate token
                        fetch('/system/validate-token', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ token: token })
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                showTokenMessage('Token berhasil divalidasi! Silakan login kembali.', 'success');
                                
                                // Update expiry date
                                if (expiryDateSpan && data.expired_at) {
                                    expiryDateSpan.textContent = data.expired_at;
                                }
                                
                                // Close modal after 2 seconds
                                setTimeout(() => {
                                    if (tokenModal) {
                                        tokenModal.classList.remove('show');
                                    }
                                    if (tokenInput) {
                                        tokenInput.value = '';
                                    }
                                    hideTokenMessage();
                                }, 2000);
                            } else {
                                showTokenMessage(data.message || 'Token tidak valid', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error validating token:', error);
                            showTokenMessage('Terjadi kesalahan. Silakan coba lagi.', 'error');
                        })
                        .finally(() => {
                            // Reset button
                            if (validateTokenBtn) {
                                validateTokenBtn.innerHTML = 'Validasi Token';
                                validateTokenBtn.disabled = false;
                            }
                        });
                    });
                }

                // Show token message
                function showTokenMessage(message, type) {
                    if (tokenMessage) {
                        tokenMessage.textContent = message;
                        tokenMessage.style.display = 'block';
                        tokenMessage.className = 'token-message ' + (type === 'success' ? 'token-success' : 'token-error');
                    }
                }

                // Hide token message
                function hideTokenMessage() {
                    if (tokenMessage) {
                        tokenMessage.style.display = 'none';
                    }
                }

                // Format token input
                if (tokenInput) {
                    tokenInput.addEventListener('input', function(e) {
                        let value = e.target.value.replace(/\s/g, ''); // Remove spaces
                        if (value.length > 32) {
                            value = value.substring(0, 32);
                        }
                        e.target.value = value;
                    });
                }

                // Close modal when clicking outside (disabled for this modal)
                if (tokenModal) {
                    tokenModal.addEventListener('click', function(e) {
                        if (e.target === tokenModal) {
                            // Don't allow closing by clicking outside for this modal
                            // tokenModal.classList.remove('show');
                        }
                    });
                }
            }
        })();
    </script>
</body>
</html>