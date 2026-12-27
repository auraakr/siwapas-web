<?php

namespace App\Filament\Actions;

use App\Filament\Support\TableExporter;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

/**
 * "Ekspor" for the rows ticked in a table. Adding any bulk action is also what makes Filament show the
 * checkbox on every row, so this is the one that gives all admin tables their selection column.
 */
class ExportSelectedBulkAction extends BulkAction
{
    public static function getDefaultName(): ?string
    {
        return 'export';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Ekspor ke Excel/CSV')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->modalHeading('Ekspor baris yang dipilih')
            ->modalDescription('Yang diekspor adalah kolom yang sedang tampil di tabel ini. Kolom yang disembunyikan tidak ikut.')
            ->modalSubmitActionLabel('Unduh')
            ->form([
                Select::make('format')
                    ->label('Format file')
                    ->options(TableExporter::formats())
                    ->default(TableExporter::FORMAT_XLSX)
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->required(),
            ])
            ->action(fn (Collection $records, array $data, Table $table) => app(TableExporter::class)->download($table, $records, (string) $data['format']))
            ->deselectRecordsAfterCompletion();
    }
}
