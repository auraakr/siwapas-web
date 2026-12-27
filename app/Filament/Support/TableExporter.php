<?php

namespace App\Filament\Support;

use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns the rows picked in an admin table into a spreadsheet: the same columns the table shows right
 * now (hidden ones left out), in the same words. Excel (.xlsx) or CSV; no extra package, the writer
 * ships with Filament.
 */
class TableExporter
{
    public const FORMAT_XLSX = 'xlsx';

    public const FORMAT_CSV = 'csv';

    /**
     * @return array<string, string>
     */
    public static function formats(): array
    {
        return [
            self::FORMAT_XLSX => 'Excel (.xlsx)',
            self::FORMAT_CSV => 'CSV (.csv, untuk Excel berbahasa Indonesia)',
        ];
    }

    /**
     * @param  Collection<int, Model>  $records
     */
    public function download(Table $table, Collection $records, string $format): StreamedResponse
    {
        $format = $format === self::FORMAT_CSV ? self::FORMAT_CSV : self::FORMAT_XLSX;
        $rows = $this->rows($table, $records);
        $filename = Str::slug($table->getPluralModelLabel() ?: 'data').'-'.now(config('siwapas.display_timezone'))->format('Ymd-His').'.'.$format;
        $path = $this->write($rows, $format);

        return response()->streamDownload(function () use ($path): void {
            readfile($path);
            @unlink($path);
        }, $filename);
    }

    /**
     * The header row followed by one row per record.
     *
     * @param  Collection<int, Model>  $records
     * @return list<list<string>>
     */
    public function rows(Table $table, Collection $records): array
    {
        $columns = $this->columns($table);
        $rows = [array_map(fn (Column $column): string => $this->text($column->getLabel()), $columns)];

        foreach ($records as $record) {
            $rows[] = array_map(fn (Column $column): string => $this->cell($column, $record), $columns);
        }

        return $rows;
    }

    /**
     * @return list<Column>
     */
    private function columns(Table $table): array
    {
        return array_values(array_filter(
            $table->getVisibleColumns(),
            fn (Column $column): bool => ! $column instanceof ImageColumn,
        ));
    }

    private function cell(Column $column, Model $record): string
    {
        $state = $column->record($record)->getState();

        if ($column instanceof IconColumn || $column instanceof ToggleColumn) {
            return $state ? 'Ya' : 'Tidak';
        }

        $items = is_iterable($state) && ! $state instanceof Htmlable ? collect($state)->all() : [$state];

        return collect($items)
            ->map(fn (mixed $item): string => $this->text($column instanceof TextColumn ? $column->formatState($item) : $item))
            ->filter(fn (string $text): bool => $text !== '')
            ->implode("\n");
    }

    private function text(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            $value instanceof CarbonInterface => $value->copy()->setTimezone(config('siwapas.display_timezone'))->format('d M Y H:i'),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof Htmlable => trim(html_entity_decode(strip_tags($value->toHtml()))),
            is_scalar($value) => trim(html_entity_decode(strip_tags((string) $value))),
            default => '',
        };
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function write(array $rows, string $format): string
    {
        $path = tempnam(sys_get_temp_dir(), 'siwapas-export-');

        if ($format === self::FORMAT_CSV) {
            $options = new CsvOptions;
            $options->FIELD_DELIMITER = ';';
            $options->SHOULD_ADD_BOM = true;
            $writer = new CsvWriter($options);
        } else {
            $writer = new XlsxWriter;
        }

        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(
                fn (string $value): Cell => Cell::fromValue($format === self::FORMAT_CSV ? $this->neutralizeFormula($value) : $value),
                $row,
            )));
        }

        $writer->close();

        return $path;
    }

    /**
     * A spreadsheet runs text that starts with = + - or @ as a formula, so a visitor could plant one in a
     * form field and have it run on the admin's computer. A leading apostrophe makes it plain text.
     */
    private function neutralizeFormula(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }
}
