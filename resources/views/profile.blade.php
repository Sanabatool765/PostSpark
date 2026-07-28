<x-app-layout>
    <x-slot:title>Settings</x-slot:title>

    <div class="space-y-6">
        <x-ps.page-header icon="⚙️" title="Settings" subtitle="Manage your profile, security, and API access." />

        <x-ps.card>
            <div class="max-w-xl">
                <livewire:profile.update-profile-information-form />
            </div>
        </x-ps.card>

        <x-ps.card>
            <div class="max-w-xl">
                <livewire:profile.update-password-form />
            </div>
        </x-ps.card>

        <x-ps.card>
            <div class="max-w-xl">
                <livewire:profile.api-tokens />
            </div>
        </x-ps.card>

        <x-ps.card>
            <div class="max-w-xl">
                <livewire:profile.delete-user-form />
            </div>
        </x-ps.card>
    </div>
</x-app-layout>
