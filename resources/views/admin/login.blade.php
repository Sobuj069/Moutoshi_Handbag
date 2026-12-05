<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Moutoshi Handbag BD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-neutral-900 min-h-screen flex items-center justify-center p-4 selection:bg-[#c9a66b] selection:text-white">
    <div class="bg-white w-full max-w-md p-8 sm:p-10 shadow-2xl border border-neutral-800">
        
        <div class="text-center mb-8">
            <a href="/" class="inline-block mb-3">
                <img src="{{ asset('assets/images/logo.png') }}" alt="Moutoshi Handbag" class="h-14 mx-auto object-contain">
            </a>
            <span class="block text-[11px] tracking-[0.25em] uppercase text-neutral-500 font-bold">
                ADMINISTRATION PORTAL
            </span>
        </div>

        @if($errors->any())
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                    Email Address
                </label>
                <input type="email" name="email" required value="{{ old('email') }}"
                       placeholder="Enter your admin email"
                       autocomplete="username"
                       class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                    Password
                </label>
                <div class="relative">
                    <input type="password" id="admin_password_input" name="password" required
                           placeholder="Enter your password"
                           autocomplete="current-password"
                           class="w-full text-xs pl-4 pr-11 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                    <button type="button" id="toggleAdminPasswordBtn"
                            aria-label="Show or hide password"
                            onclick="toggleAdminPassword()"
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-neutral-500 hover:text-black cursor-pointer focus:outline-none">
                        <svg id="eyeIconShow" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg id="eyeIconHide" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 text-neutral-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="text-black">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit" 
                    class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-black transition shadow-md cursor-pointer">
                SECURE SIGN IN
            </button>
        </form>

        <script>
            function toggleAdminPassword() {
                const input = document.getElementById('admin_password_input');
                const showIcon = document.getElementById('eyeIconShow');
                const hideIcon = document.getElementById('eyeIconHide');
                if (!input) return;

                if (input.type === 'password') {
                    input.type = 'text';
                    showIcon?.classList.add('hidden');
                    hideIcon?.classList.remove('hidden');
                } else {
                    input.type = 'password';
                    showIcon?.classList.remove('hidden');
                    hideIcon?.classList.add('hidden');
                }
            }
        </script>

        <div class="mt-8 pt-6 border-t border-neutral-200 text-center">
            <a href="{{ route('home') }}" class="text-xs text-neutral-500 hover:text-black uppercase tracking-wider">
                ← Return to Storefront
            </a>
        </div>
    </div>
</body>
</html>
