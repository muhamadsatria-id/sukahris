<x-filament-widgets::widget>
    <x-filament::section heading="Kalender Karyawan" description="Hari libur, izin & cuti, kontrak berakhir, dan ulang tahun">
        @livewire(\App\Livewire\HrCalendar::class, ['mode' => 'all'], key('dashboard-calendar'))
    </x-filament::section>
</x-filament-widgets::widget>
