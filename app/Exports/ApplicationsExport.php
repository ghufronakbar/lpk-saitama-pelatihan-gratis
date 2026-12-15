<?php

namespace App\Exports;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Support\ApplicationFilters;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export pendaftar ke .xlsx, sesuai filter tabel (docs/teknis/modul/05-dashboard-admin.md#export-excel).
 *
 * - NIK & nomor WA ditulis sebagai teks, supaya 16 digit dan angka 0 di depan tidak hilang.
 * - Semua teks ditulis eksplisit sebagai teks (bukan rumus). Teks yang diawali = + - @
 *   juga diberi quote prefix, sama seperti mengetik ' di Excel (anti formula injection).
 * - Tanggal ditulis sebagai tanggal Excel, angka sebagai angka.
 *
 * @implements WithMapping<Application>
 */
class ApplicationsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithColumnWidths, WithCustomChunkSize, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /** Batas wajar export sinkron (riset/02). Di atasnya admin diminta mempersempit filter. */
    public const MAX_ROWS = 5000;

    /** Kolom tautan berkas (urut sesuai DocumentType), dimulai setelah 33 kolom data. */
    private const FIRST_LINK_COLUMN = 34;

    /** Kolom teks panjang: lebar tetap + wrap, tidak di-autosize. */
    private const WIDE_COLUMNS = ['O' => 40, 'P' => 40, 'T' => 28, 'V' => 28, 'X' => 28, 'Z' => 28, 'AE' => 28, 'AG' => 28];

    private int $rowNumber = 0;

    public function __construct(private readonly ApplicationFilters $filters) {}

    /**
     * @return Builder<Application>
     */
    public function query(): Builder
    {
        return $this->filters->apply(Application::query()->with(['user', 'documents']));
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function title(): string
    {
        return 'Pendaftar';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No', 'No. Pendaftaran', 'Status', 'Tanggal Daftar Akun', 'Tanggal Kirim',
            'Nama Lengkap', 'Email', 'No. WhatsApp', 'NIK',
            'Tempat Lahir', 'Tanggal Lahir', 'Usia', 'Jenis Kelamin', 'Pendidikan Terakhir',
            'Alamat KTP', 'Alamat Domisili',
            'TB (cm)', 'BB (kg)',
            'Luka/Tato/Tindik', 'Keterangan Luka/Tato/Tindik',
            'Keloid', 'Keterangan Keloid',
            'Skoliosis/Kaki X-O', 'Keterangan Skoliosis/Kaki X-O',
            'Riwayat Patah Tulang', 'Keterangan Patah Tulang',
            'Mata Minus', 'Mata Silinder', 'Mata Plus',
            'Penyakit Berat/Menular', 'Keterangan Penyakit',
            'Asma/TBC', 'Keterangan Asma/TBC',
            ...array_map(fn (DocumentType $type) => 'Berkas '.$type->label(), DocumentType::cases()),
        ];
    }

    /**
     * @param  Application  $application
     * @return list<string|int|float|null>
     */
    public function map($application): array
    {
        $user = $application->user;
        $documents = $application->documents->keyBy(fn (ApplicationDocument $document) => $document->type->value);

        return [
            ++$this->rowNumber,
            $application->referenceNumber(),
            $application->status->label(),
            self::excelDate($user->created_at),
            self::excelDate($application->submitted_at),
            $user->name,
            $user->email,
            $user->phone,
            $application->nik,
            $application->birth_place,
            self::excelDate($application->birth_date),
            $application->birth_date?->age,
            $application->gender?->label(),
            $application->education?->label(),
            $application->ktp_address,
            $application->domicile_same_as_ktp ? $application->ktp_address : $application->domicile_address,
            $application->height_cm,
            self::number($application->weight_kg),
            self::yesNo($application->has_scar_tattoo_piercing),
            $application->scar_tattoo_piercing_note,
            self::yesNo($application->has_keloid),
            $application->keloid_note,
            self::yesNo($application->has_scoliosis_xo_legs),
            $application->scoliosis_xo_legs_note,
            self::yesNo($application->has_fracture_history),
            $application->fracture_history_note,
            self::number($application->eye_minus),
            self::number($application->eye_cylinder),
            self::number($application->eye_plus),
            self::yesNo($application->has_serious_disease),
            $application->serious_disease_note,
            self::yesNo($application->has_asthma_tb),
            $application->asthma_tb_note,
            ...array_map(function (DocumentType $type) use ($application, $documents) {
                $document = $documents->get($type->value);

                return $document === null ? null : route('dashboard.applications.documents.show', [
                    'application' => $application->ulid,
                    'type' => $type->value,
                ]);
            }, DocumentType::cases()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'D' => 'dd/mm/yyyy hh:mm',
            'E' => 'dd/mm/yyyy hh:mm',
            'H' => '@',
            'I' => '@',
            'K' => 'dd/mm/yyyy',
            'L' => '0',
            'Q' => '0',
            'R' => '0.0',
            'AA' => '0.00',
            'AB' => '0.00',
            'AC' => '0.00',
        ];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return self::WIDE_COLUMNS;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $styles = [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '15406A']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];

        foreach (array_keys(self::WIDE_COLUMNS) as $column) {
            $styles["{$column}:{$column}"] = ['alignment' => ['wrapText' => true]];
        }

        return $styles;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            // Rata atas untuk semua sel lewat gaya default workbook (murah, tanpa iterasi sel).
            // Harus sebelum data ditulis: gaya sel lain diturunkan dari default saat dibuat.
            BeforeSheet::class => function (BeforeSheet $event) {
                $event->sheet->getDelegate()->getParent()?->getDefaultStyle()
                    ->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            },
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestDataRow());
                $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");

                // URL berkas → teks "Buka" yang bisa diklik (butuh login admin di browser).
                // Gaya diterapkan sekali per rentang; gaya per sel membuat export ribuan baris lambat.
                $firstLink = Coordinate::stringFromColumnIndex(self::FIRST_LINK_COLUMN);

                foreach (range(0, count(DocumentType::cases()) - 1) as $offset) {
                    $column = Coordinate::stringFromColumnIndex(self::FIRST_LINK_COLUMN + $offset);

                    for ($row = 2; $row <= $lastRow; $row++) {
                        $cell = $sheet->getCell("{$column}{$row}");
                        $url = $cell->getValue();

                        if (is_string($url) && $url !== '') {
                            $cell->setValueExplicit('Buka', DataType::TYPE_STRING);
                            $cell->getHyperlink()->setUrl($url);
                        }
                    }
                }

                if ($lastRow > 1) {
                    $sheet->getStyle("{$firstLink}2:{$lastColumn}{$lastRow}")->getFont()
                        ->setUnderline(true)->getColor()->setRGB('0563C1');
                }
            },
        ];
    }

    /**
     * Teks selalu ditulis sebagai teks. Angka & tanggal (float serial) tetap angka.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $cell->getStyle()->setQuotePrefix(true);
            }

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    private static function excelDate(?DateTimeInterface $date): ?float
    {
        return $date === null ? null : (float) ExcelDate::dateTimeToExcel($date);
    }

    private static function number(?string $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private static function yesNo(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'Ya' : 'Tidak');
    }
}
