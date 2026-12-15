<?php

use App\Enums\Education;
use App\Models\Application;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Unduh export lalu buka hasilnya dengan PhpSpreadsheet. */
function exportSheet(string $query = ''): Worksheet
{
    $response = test()->actingAs(User::factory()->admin()->create())
        ->get('/dashboard/pendaftar/export'.($query !== '' ? '?'.$query : ''))
        ->assertOk()
        ->assertDownload();

    expect($response->headers->get('Content-Disposition'))
        ->toMatch('/pendaftar-pelatihan-gratis-\d{8}-\d{4}\.xlsx/');

    // Value binder export dipasang global oleh maatwebsite; kembalikan ke default
    // supaya pembaca xlsx di proses tes yang sama tidak ikut mengubah angka jadi teks.
    Cell::setValueBinder(new DefaultValueBinder);

    return IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
}

test('export berisi header lengkap, data, dan header yang dibekukan + autofilter', function () {
    $application = Application::factory()->submitted()
        ->for(User::factory()->state(['name' => 'Budi Santoso', 'phone' => '081234567890']))
        ->create(['nik' => '3308011205030001', 'birth_date' => '2003-05-12', 'weight_kg' => '55.5', 'eye_minus' => '1.25', 'has_eye_condition' => true]);

    $sheet = exportSheet();

    expect($sheet->getTitle())->toBe('Pendaftar')
        ->and($sheet->getCell('A1')->getValue())->toBe('No')
        ->and($sheet->getCell('I1')->getValue())->toBe('NIK')
        ->and($sheet->getCell('AH1')->getValue())->toBe('Berkas KTP')
        ->and($sheet->getCell('AL1')->getValue())->toBe('Berkas Ijazah Pendidikan Terakhir')
        ->and($sheet->getCell('AM1')->getValue())->toBeNull()
        ->and($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getFreezePane())->toBe('A2')
        ->and($sheet->getAutoFilter()->getRange())->toBe('A1:AL2')
        ->and($sheet->getCell('B2')->getValue())->toBe($application->referenceNumber())
        ->and($sheet->getCell('C2')->getValue())->toBe('Menunggu Verifikasi')
        ->and($sheet->getCell('F2')->getValue())->toBe('Budi Santoso');

    // NIK & nomor: teks, utuh 16 digit dan angka 0 di depan tetap ada.
    expect($sheet->getCell('H2')->getValue())->toBe('081234567890')
        ->and($sheet->getCell('H2')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sheet->getCell('I2')->getValue())->toBe('3308011205030001')
        ->and($sheet->getCell('I2')->getDataType())->toBe(DataType::TYPE_STRING);

    // Tanggal & angka tetap bertipe angka dengan format tampilan.
    expect(ExcelDate::excelToDateTimeObject($sheet->getCell('K2')->getValue())->format('Y-m-d'))->toBe('2003-05-12')
        ->and($sheet->getStyle('K2')->getNumberFormat()->getFormatCode())->toBe('dd/mm/yyyy')
        ->and($sheet->getCell('R2')->getValue())->toBe(55.5)
        ->and($sheet->getCell('AA2')->getValue())->toBe(1.25);

    // Tautan berkas ke rute admin, tampil seperti link.
    expect($sheet->getCell('AH2')->getValue())->toBe('Buka')
        ->and($sheet->getCell('AH2')->getHyperlink()->getUrl())
        ->toBe(url("/dashboard/pendaftar/{$application->ulid}/berkas/ktp"))
        ->and($sheet->getStyle('AL2')->getFont()->getUnderline())->toBe(Font::UNDERLINE_SINGLE)
        ->and($sheet->getStyle('AL2')->getFont()->getColor()->getRGB())->toBe('0563C1');

    // Header navy tebal rata tengah; data rata atas (alamat panjang di-wrap tetap sejajar).
    expect($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue()
        ->and($sheet->getStyle('A1')->getFill()->getStartColor()->getRGB())->toBe('15406A')
        ->and($sheet->getStyle('A1')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_CENTER)
        ->and($sheet->getStyle('F2')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_TOP)
        ->and($sheet->getStyle('O2')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_TOP)
        ->and($sheet->getStyle('O2')->getAlignment()->getWrapText())->toBeTrue()
        ->and($sheet->getStyle('K2')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_TOP);
});

test('teks yang diawali = + - @ tetap teks, tidak menjadi rumus', function () {
    Application::factory()->submitted()
        ->for(User::factory()->state(['name' => '=HYPERLINK("http://jahat.test","klik")']))
        ->create(['ktp_address' => '-1+1', 'birth_place' => '@SUM(A1)']);

    $sheet = exportSheet();

    foreach (['F2', 'O2', 'J2'] as $cell) {
        expect($sheet->getCell($cell)->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getStyle($cell)->getQuotePrefix())->toBeTrue();
    }

    expect($sheet->getCell('F2')->getValue())->toBe('=HYPERLINK("http://jahat.test","klik")');
});

test('export memakai filter yang sama dengan tabel', function () {
    Application::factory()->submitted()->for(User::factory()->state(['name' => 'Anak SMK']))->create(['education' => Education::Smk]);
    Application::factory()->submitted()->for(User::factory()->state(['name' => 'Lulusan S1']))->create(['education' => Education::S1]);
    Application::factory()->for(User::factory()->state(['name' => 'Masih Draft']))->create(['education' => Education::Smk]);

    $sheet = exportSheet('pendidikan[]=smk');

    expect($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getCell('F2')->getValue())->toBe('Anak SMK');

    expect(exportSheet('status=semua&pendidikan[]=smk')->getHighestDataRow())->toBe(3);
});

test('draft yang belum lengkap tetap bisa diexport tanpa error', function () {
    Application::factory()->for(User::factory()->state(['name' => 'Baru Daftar']))->create();

    $sheet = exportSheet('status=draft');

    expect($sheet->getCell('F2')->getValue())->toBe('Baru Daftar')
        ->and($sheet->getCell('E2')->getValue())->toBeNull()
        ->and($sheet->getCell('AH2')->getValue())->toBeNull();
});
