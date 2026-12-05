@extends('layouts.app')

@section('title', 'Customer Login | Moutoshi Handbag BD')
@section('meta_robots', 'noindex, nofollow')

@section('content')

    <div class="max-w-md mx-auto px-4 py-14 sm:py-20" x-data="{ showPasswordLogin: false }">
        <div class="text-center mb-8">
            <span class="text-xs font-bold tracking-[0.25em] uppercase text-[#c9a66b] block mb-2">CUSTOMER ACCOUNT</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold uppercase tracking-[0.15em] text-neutral-900 font-sans">
                SIGN IN
            </h1>
            <p class="text-xs text-neutral-500 mt-1.5">
                Verify your Gmail with a 6-digit code to view orders &amp; submit product reviews
            </p>
        </div>

        <div class="bg-white border border-neutral-200 p-7 sm:p-8 shadow-xs space-y-6">
            @if($errors->any())
                <div class="p-3.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xs space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            @endif

            @if(!empty($pendingEmail))
                <!-- STEP 2: ENTER 6-DIGIT GMAIL VERIFICATION CODE -->
                <div class="space-y-5">
                    <div class="p-4 bg-[#faf8f5] border border-[#c9a66b]/40 text-xs space-y-1">
                        <span class="font-bold uppercase tracking-wider text-[#1c1c1c] block">Verification Code Sent!</span>
                        <p class="text-neutral-600">
                            We emailed a 6-digit code to <strong class="text-neutral-900">{{ $pendingEmail }}</strong>.
                        </p>
                        <form action="{{ route('customer.otp.reset') }}" method="POST" class="pt-1">
                            @csrf
                            <button type="submit" class="text-[11px] font-bold uppercase text-[#c9a66b] hover:underline cursor-pointer">
                                ← Use a different Gmail address
                            </button>
                        </form>
                    </div>

                    <form action="{{ route('customer.otp.verify') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="email" value="{{ $pendingEmail }}">
                        @if(!empty($pendingName))
                            <input type="hidden" name="name" value="{{ $pendingName }}">
                        @endif

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                Enter 6-Digit Verification Code *
                            </label>
                            <input type="text"
                                   name="code"
                                   required
                                   inputmode="numeric"
                                   pattern="[0-9]{6}"
                                   maxlength="6"
                                   autocomplete="one-time-code"
                                   autofocus
                                   placeholder="123456"
                                   class="w-full text-center text-2xl font-extrabold tracking-[0.45em] px-4 py-3.5 border border-neutral-300 focus:outline-none focus:border-black transition">
                        </div>

                        <button type="submit"
                                class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-black transition shadow-sm cursor-pointer">
                            VERIFY CODE &amp; SIGN IN
                        </button>
                    </form>

                    <form action="{{ route('customer.otp.send') }}" method="POST" class="text-center">
                        @csrf
                        <input type="hidden" name="email" value="{{ $pendingEmail }}">
                        @if(!empty($pendingName))
                            <input type="hidden" name="name" value="{{ $pendingName }}">
                        @endif
                        <button type="submit" class="text-xs font-semibold text-neutral-600 hover:text-black underline cursor-pointer">
                            Didn't receive the email? Resend Code
                        </button>
                    </form>
                </div>
            @else
                <!-- STEP 1: ENTER GMAIL / EMAIL ADDRESS -->
                <div x-show="!showPasswordLogin" class="space-y-5">
                    <div class="flex items-center gap-3 p-3.5 bg-[#faf8f5] border border-neutral-200 text-xs">
                        <div class="w-8 h-8 rounded-full bg-[#1c1c1c] text-[#c9a66b] flex items-center justify-center shrink-0 font-bold">
                            ✉
                        </div>
                        <p class="text-neutral-600 leading-relaxed">
                            <strong class="text-neutral-900">Instant Gmail Login:</strong> No password needed. Enter your Gmail and verify with a 6-digit code.
                        </p>
                    </div>

                    <form action="{{ route('customer.otp.send') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                Your Full Name (আপনার নাম)
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}"
                                   placeholder="e.g. Nusrat Jahan"
                                   class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1.5">
                                Gmail / Email Address *
                            </label>
                            <input type="email" name="email" required value="{{ old('email') }}"
                                   placeholder="yourname@gmail.com"
                                   class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                        </div>

                        <button type="submit"
                                class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-black transition shadow-sm cursor-pointer">
                            SEND VERIFICATION CODE
                        </button>
                    </form>
                </div>

                <!-- Optional Password Sign-In Fallback -->
                <div x-show="showPasswordLogin" x-cloak class="space-y-4">
                    <form action="{{ route('customer.login.submit') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Email Address *</label>
                            <input type="email" name="email" required value="{{ old('email') }}"
                                   placeholder="you@gmail.com"
                                   class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700 mb-1">Password *</label>
                            <input type="password" name="password" required
                                   class="w-full text-xs px-4 py-3 border border-neutral-300 focus:outline-none focus:border-black transition">
                        </div>

                        <label class="flex items-center gap-2 text-xs text-neutral-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="text-black">
                            <span>Remember me</span>
                        </label>

                        <button type="submit"
                                class="w-full bg-[#1c1c1c] text-white py-3.5 px-6 text-xs font-bold tracking-[0.2em] uppercase hover:bg-black transition shadow-sm cursor-pointer">
                            SIGN IN WITH PASSWORD
                        </button>
                    </form>
                </div>

                <div class="pt-4 border-t border-neutral-200 flex items-center justify-between text-xs text-neutral-600">
                    <button type="button" @click="showPasswordLogin = !showPasswordLogin"
                            class="font-semibold text-neutral-700 hover:text-black underline cursor-pointer"
                            x-text="showPasswordLogin ? '← Use Gmail Verification Code' : 'Sign in with password instead'">
                    </button>
                    <a href="{{ route('customer.register') }}" class="font-bold text-black hover:text-[#c9a66b] uppercase tracking-wider underline">
                        Register
                    </a>
                </div>
            @endif
        </div>
    </div>

@endsection
