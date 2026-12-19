<?php

namespace App\Filament\Resources\MobileMenuOverrides\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MobileMenuOverridesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nip')->label('NIP')->searchable()->placeholder('-'),
                TextColumn::make('full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('department.name')->label('Divisi')->toggleable(),
                TextColumn::make('mobile_menu_overrides')->label('Menu Disembunyikan')->badge()->color('danger')
                    ->formatStateUsing(fn ($state): string => \App\Support\MobileMenu::options()[$state] ?? (string) $state)
                    ->placeholder('Mengikuti pengaturan global'),
            ])
            ->filters([
                Filter::make('punya_pengecualian')->label('Punya pengecualian')->toggle()
                    ->query(fn (Builder $q): Builder => $q->whereNotNull('mobile_menu_overrides')->where('mobile_menu_overrides', '!=', '[]')),
            ])
            ->defaultSort('full_name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->label('Atur Menu'),
                    Action::make('lihatKaryawan')
                        ->label('Lihat Data Karyawan')->icon(Heroicon::OutlinedUsers)
                        ->url(fn ($record): string => \App\Filament\Resources\Employees\EmployeeResource::getUrl('edit', ['record' => $record])),
                ])->tooltip('Aksi'),
            ]);
    }
}
