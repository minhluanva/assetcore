@php
    $currentPanel = filament()->getCurrentPanel()->getId();
    $user = auth()->user();
    
    // Check if user has access to admin panel
    $hasAdminAccess = false;
    if ($user) {
        $hasAdminAccess = $user->roles->count() > 0 && !($user->roles->count() === 1 && $user->hasRole('employee'));
    }
@endphp

@if ($currentPanel === 'admin')
    <a href="{{ url('/user') }}" 
       class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-500/10 hover:text-gray-600 dark:text-gray-400 dark:hover:bg-gray-400/10 dark:hover:text-gray-300 focus:outline-none transition-all duration-200 hover:scale-110 active:scale-95" 
       title="{{ __('Switch to App Portal') }}">
        <x-heroicon-m-computer-desktop class="w-5 h-5 text-gray-500 dark:text-gray-400" />
    </a>
@elseif ($currentPanel === 'app' && $hasAdminAccess)
    <a href="{{ url('/admin') }}" 
       class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-500/10 hover:text-gray-600 dark:text-gray-400 dark:hover:bg-gray-400/10 dark:hover:text-gray-300 focus:outline-none transition-all duration-200 hover:scale-110 active:scale-95" 
       title="{{ __('Switch to Admin Panel') }}">
        <x-heroicon-m-shield-check class="w-5 h-5 text-primary-500 dark:text-primary-400" />
    </a>
@endif
