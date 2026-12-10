<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.roles.index') }}" wire:navigate class="text-slate-400 hover:text-slate-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>
            <div>
                <h2 class="font-semibold text-xl text-slate-800 leading-tight">
                    Kelola Permission Menu
                </h2>
                <p class="text-sm text-slate-500 mt-0.5">
                    Role: <span class="font-semibold capitalize text-[#364e4c]">{{ $role->name }}</span>
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <livewire:admin.role-permissions :role="$role" />
    </div>
</x-app-layout>
