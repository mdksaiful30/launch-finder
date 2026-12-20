@extends('layouts.app')
@section('title', 'অ্যাডমিন লগইন')

@section('content')
    <div class="lf-container flex justify-center py-16">
        <form method="POST" action="{{ route('login') }}" class="lf-card-accent w-full max-w-sm p-6">
            @csrf
            <h1 class="mb-1 text-xl font-bold">অ্যাডমিন লগইন</h1>
            <p class="mb-5 text-sm text-deep-500">ড্যাশবোর্ড থেকে সব তথ্য পরিবর্তন করা যাবে।</p>
            <div class="space-y-4">
                <div>
                    <label class="lf-label" for="email">ইমেইল</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="lf-input" required autofocus autocomplete="username">
                </div>
                <div>
                    <label class="lf-label" for="password">পাসওয়ার্ড</label>
                    <input id="password" name="password" type="password" class="lf-input" required autocomplete="current-password">
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-sand-300"> মনে রাখুন</label>
                @error('email')<p class="rounded bg-red-50 px-3 py-2 text-sm text-red-800">{{ $message }}</p>@enderror
                <button class="lf-btn-deep w-full">প্রবেশ করুন</button>
            </div>
        </form>
    </div>
@endsection
