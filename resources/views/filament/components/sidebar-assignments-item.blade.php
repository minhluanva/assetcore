@php
    $departments = \Illuminate\Support\Facades\Cache::remember(
        'sidebar_department_options',
        3600,
        fn() => \App\Models\User::whereHas('assignments')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->toArray()
    );
    $currentDept = request()->input('tableFilters.department.value') ?? '';
    $isAssignmentsRoute = request()->routeIs('filament.admin.resources.assignments.*');
    $isAllAssignmentsActive = $isAssignmentsRoute && empty($currentDept);
@endphp

<div x-data="{ open: $persist(false).as('sidebar_assignments_dept_open') }"
    class="fi-sidebar-item {{ $isAllAssignmentsActive ? 'fi-active fi-sidebar-item-active' : '' }} my-1">

    <!-- Parent Row: Text links to All Assignments, Arrow toggles dropdown -->
    <div class="flex items-center justify-between rounded-lg transition duration-75 {{ $isAllAssignmentsActive ? 'font-semibold shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-white/5' }}"
        @if($isAllAssignmentsActive)
            style="background-image: linear-gradient(to right, #06b6d4, #3b82f6); border: 1px solid #22d3ee; color: #ffffff;"
        @endif>

        <!-- Text & Icon: Click to open All Assignments -->
        <a href="{{ route('filament.admin.resources.assignments.index') }}"
            class="fi-sidebar-item-button text-gray-400  flex items-center gap-x-3.5 flex-1  py-2.5 text-[15px] font-medium leading-6"
            :class="{ 'justify-center px-0': !$store.sidebar.isOpen }" @if($isAllAssignmentsActive)
            style="color: #ffffff;" @endif title="{{ __('Assignments') }}">
            <x-heroicon-o-document-duplicate class="fi-sidebar-item-icon h-6 w-6 shrink-0"
                style="{{ $isAllAssignmentsActive ? 'color: #ffffff;' : '' }}" />
            <span x-show="$store.sidebar.isOpen" class="truncate fi-sidebar-item-label"
                style="{{ $isAllAssignmentsActive ? 'color: #fff !important;' : '' }}">
                {{ __('Assignments') }}
            </span>
        </a>

        <!-- Arrow Button: Click to expand / collapse department sub-folders -->
        <button type="button" x-show="$store.sidebar.isOpen" @click.stop="open = !open"
            class="p-2.5 transition-colors focus:outline-none rounded-r-lg fi-sidebar-group-toggle-btn"
            style="{{ $isAllAssignmentsActive ? 'color: #ffffff;' : '' }}" title="{{ __('Toggle Departments') }}">
            <svg class="h-4 w-4 transition-transform duration-200" x-bind:class="{ 'rotate-180': open }" fill="none"
                viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
        </button>
    </div>

    <!-- Department Sub-folders List -->
    <div x-show="$store.sidebar.isOpen && open" x-collapse style="display: none;"
        class="pl-4 pr-1 py-1 space-y-1 mt-0.5 fi-sidebar-sub-list">
        @foreach($departments as $dept)
            @php $isDeptActive = $isAssignmentsRoute && $currentDept === $dept; @endphp
            <a href="{{ route('filament.admin.resources.assignments.index', ['tableFilters' => ['department' => ['value' => $dept]]]) }}"
                class="flex items-center gap-x-2.5 rounded-md px-3 py-1.5 text-xs font-medium transition-all {{ $isDeptActive ? 'text-primary-600 dark:text-primary-400 font-bold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 hover:text-gray-900 dark:hover:text-white' }}"
                @if($isDeptActive) style="background-color: rgba(6, 182, 212, 0.15);" @endif>
                <span class="h-2 w-2 rounded-full transition-all"
                    style="{{ $isDeptActive ? 'background-color: #06b6d4;' : '' }}"
                    class="{{ $isDeptActive ? 'scale-110' : 'bg-gray-400 dark:bg-gray-500' }}"></span>
                <span class="truncate">{{ $dept }}</span>
            </a>
        @endforeach
    </div>
</div>