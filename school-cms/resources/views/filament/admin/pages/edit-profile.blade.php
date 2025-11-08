<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Current Avatar Display -->
        @if(auth()->user()->avatar_url)
            <div class="flex justify-center">
                <div class="relative">
                    <img 
                        src="{{ auth()->user()->avatar_url }}" 
                        alt="{{ auth()->user()->name }}" 
                        class="w-24 h-24 rounded-full object-cover border-2 border-gray-200 dark:border-gray-700"
                    >
                    <div class="absolute bottom-0 right-0 w-6 h-6 bg-green-500 border-2 border-white dark:border-gray-800 rounded-full"></div>
                </div>
            </div>
        @endif

        <!-- Profile Form -->
        <form wire:submit="save">
            {{ $this->form }}
            
            <div class="flex justify-end mt-6">
                {{ $this->getFormActions() }}
            </div>
        </form>

        <!-- Current User Info Display -->
        <x-filament::section>
            <x-slot name="heading">
                Current Profile Information
            </x-slot>
            
            <x-slot name="description">
                Your current profile information as displayed throughout the system.
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-gray-100">Name</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ auth()->user()->name }}</p>
                </div>
                
                @if(auth()->user()->designation)
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-gray-100">Designation</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ auth()->user()->designation }}</p>
                    </div>
                @endif
                
                <div>
                    <h4 class="font-medium text-gray-900 dark:text-gray-100">Email</h4>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ auth()->user()->email }}</p>
                </div>
                
                @if(auth()->user()->phone)
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-gray-100">Phone</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ auth()->user()->phone }}</p>
                    </div>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>