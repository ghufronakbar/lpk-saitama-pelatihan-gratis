<?php

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Exports\ApplicationsExport;
use App\Models\Application;
use App\Models\Referral;
use App\Models\SelectionSchedule;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Alamat sel berdasarkan judul kolom, mis. cell('NIK', 2) = 'N2'. */
function cell(string $heading, int $row): string
{
    return ApplicationsExport::column($heading).$row;
}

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
    $application = Application::factory()->submitted()->livingElsewhere()
        ->for(User::factory()->state(['name' => 'Budi Santoso', 'phone' => '081234567890']))
        ->create([
            'nik' => '3308011205030001', 'bpjs_number' => '0001234567890', 'birth_date' => '2003-05-12',
            'weight_kg' => '55.5', 'eye_minus' => '1.25', 'has_eye_condition' => true,
            'school_name' => 'SMK Negeri 1 Magelang', 'ktp_address' => 'Jl. Melati No. 12', 'ktp_rt' => '001', 'ktp_rw' => '002',
        ]);

    $sheet = exportSheet();
    $lastColumn = ApplicationsExport::column('Berkas Ijazah Pendidikan Terakhir');

    expect($sheet->getTitle())->toBe('Pendaftar')
        ->and($sheet->getCell('A1')->getValue())->toBe('No')
        ->and($sheet->getCell('I1')->getValue())->toBe('Kode Referral')
        ->and($sheet->getCell('J1')->getValue())->toBe('Nama Referral')
        ->and($sheet->getCell('K1')->getValue())->toBe('Tempat Seleksi')
        ->and($sheet->getCell('N1')->getValue())->toBe('NIK')
        ->and($sheet->getCell(cell('Berkas KTP', 1))->getValue())->toBe('Berkas KTP')
        ->and($sheet->getCell($lastColumn.'1')->getValue())->toBe('Berkas Ijazah Pendidikan Terakhir')
        // 48 kolom data + 5 kolom berkas.
        ->and($lastColumn)->toBe('BA')
        ->and($sheet->getCell('BB1')->getValue())->toBeNull()
        ->and($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getFreezePane())->toBe('A2')
        ->and($sheet->getAutoFilter()->getRange())->toBe("A1:{$lastColumn}2")
        ->and($sheet->getCell('B2')->getValue())->toBe($application->referenceNumber())
        ->and($sheet->getCell('C2')->getValue())->toBe('Menunggu Verifikasi')
        ->and($sheet->getCell('F2')->getValue())->toBe('Budi Santoso')
        ->and($sheet->getCell(cell('Asal Sekolah', 2))->getValue())->toBe('SMK Negeri 1 Magelang');

    // Alamat dipecah per tingkat wilayah, nama dirapikan dari data Laravolt.
    expect($sheet->getCell(cell('Alamat KTP', 2))->getValue())->toBe('Jl. Melati No. 12, RT 001/RW 002')
        ->and($sheet->getCell(cell('Desa/Kelurahan KTP', 2))->getValue())->toBe('Sumberrejo')
        ->and($sheet->getCell(cell('Kecamatan KTP', 2))->getValue())->toBe('Mertoyudan')
        ->and($sheet->getCell(cell('Kabupaten/Kota KTP', 2))->getValue())->toBe('Kabupaten Magelang')
        ->and($sheet->getCell(cell('Provinsi KTP', 2))->getValue())->toBe('Jawa Tengah')
        ->and($sheet->getCell(cell('Kabupaten/Kota Domisili', 2))->getValue())->toBe('Kota Yogyakarta')
        ->and($sheet->getCell(cell('Provinsi Domisili', 2))->getValue())->toBe('Daerah Istimewa Yogyakarta');

    // NIK, BPJS & nomor: teks, utuh dan angka 0 di depan tetap ada.
    foreach (['No. WhatsApp' => '081234567890', 'NIK' => '3308011205030001', 'No. BPJS Kesehatan' => '0001234567890'] as $heading => $value) {
        expect($sheet->getCell(cell($heading, 2))->getValue())->toBe($value)
            ->and($sheet->getCell(cell($heading, 2))->getDataType())->toBe(DataType::TYPE_STRING);
    }

    // Tanggal & angka tetap bertipe angka dengan format tampilan.
    expect(ExcelDate::excelToDateTimeObject($sheet->getCell(cell('Tanggal Lahir', 2))->getValue())->format('Y-m-d'))->toBe('2003-05-12')
        ->and($sheet->getStyle(cell('Tanggal Lahir', 2))->getNumberFormat()->getFormatCode())->toBe('dd/mm/yyyy')
        ->and($sheet->getCell(cell('BB (kg)', 2))->getValue())->toBe(55.5)
        ->and($sheet->getStyle(cell('BB (kg)', 2))->getNumberFormat()->getFormatCode())->toBe('0.0')
        ->and($sheet->getCell(cell('Mata Minus', 2))->getValue())->toBe(1.25);

    // Tautan berkas ke rute admin, tampil seperti link.
    $ktpLink = cell('Berkas KTP', 2);
    expect($sheet->getCell($ktpLink)->getValue())->toBe('Buka')
        ->and($sheet->getCell($ktpLink)->getHyperlink()->getUrl())
        ->toBe(url("/dashboard/pendaftar/{$application->ulid}/berkas/ktp"))
        ->and($sheet->getStyle("{$lastColumn}2")->getFont()->getUnderline())->toBe(Font::UNDERLINE_SINGLE)
        ->and($sheet->getStyle("{$lastColumn}2")->getFont()->getColor()->getRGB())->toBe('0563C1');

    // Header navy tebal rata tengah; data rata atas (alamat panjang di-wrap tetap sejajar).
    $address = cell('Alamat KTP', 2);
    expect($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue()
        ->and($sheet->getStyle('A1')->getFill()->getStartColor()->getRGB())->toBe('15406A')
        ->and($sheet->getStyle('A1')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_CENTER)
        ->and($sheet->getStyle('F2')->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_TOP)
        ->and($sheet->getStyle($address)->getAlignment()->getVertical())->toBe(Alignment::VERTICAL_TOP)
        ->and($sheet->getStyle($address)->getAlignment()->getWrapText())->toBeTrue()
        ->and($sheet->getColumnDimension(ApplicationsExport::column('Alamat KTP'))->getWidth())->toBe(36.0);
});

test('draft dengan domisili sama dengan KTP: kolom domisili diisi dari KTP', function () {
    Application::factory()->filled()->create(['domicile_same_as_ktp' => true]);

    $sheet = exportSheet('status=draft');

    expect($sheet->getCell(cell('Desa/Kelurahan Domisili', 2))->getValue())->toBe('Sumberrejo')
        ->and($sheet->getCell(cell('Alamat Domisili', 2))->getValue())
        ->toBe($sheet->getCell(cell('Alamat KTP', 2))->getValue());
});

test('teks yang diawali = + - @ tetap teks, tidak menjadi rumus', function () {
    Application::factory()->submitted()
        ->for(User::factory()->state(['name' => '=HYPERLINK("http://jahat.test","klik")']))
        ->create(['ktp_address' => '-1+1', 'birth_place' => '@SUM(A1)']);

    $sheet = exportSheet();

    foreach (['F2', cell('Alamat KTP', 2), cell('Tempat Lahir', 2)] as $coordinate) {
        expect($sheet->getCell($coordinate)->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getStyle($coordinate)->getQuotePrefix())->toBeTrue();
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
        ->and($sheet->getCell(cell('Berkas KTP', 2))->getValue())->toBeNull()
        ->and($sheet->getCell(cell('Provinsi KTP', 2))->getValue())->toBeNull();
});

test('export mencatat kode dan nama referral, dan ikut filter referral', function () {
    $referral = Referral::factory()->create(['name' => 'Budi Santoso', 'code' => 'BUDI01']);
    Application::factory()->submitted()->for(User::factory()->for($referral)->state(['name' => 'Dari Budi']))->create();
    $siti = Referral::factory()->create(['name' => 'Siti Aminah', 'code' => 'SITI02']);
    Application::factory()->submitted()->for(User::factory()->for($siti)->state(['name' => 'Dari Siti']))->create(['submitted_at' => now()->subDay()]);

    $sheet = exportSheet();

    expect($sheet->getCell(cell('Kode Referral', 2))->getValue())->toBe('BUDI01')
        ->and($sheet->getCell(cell('Nama Referral', 2))->getValue())->toBe('Budi Santoso')
        ->and($sheet->getCell(cell('Kode Referral', 3))->getValue())->toBe('SITI02');

    $filtered = exportSheet("referral={$siti->id}");

    expect($filtered->getHighestDataRow())->toBe(2)
        ->and($filtered->getCell('F2')->getValue())->toBe('Dari Siti');
});

test('export mencatat tempat, tanggal, dan waktu seleksi, dan ikut filter jadwal', function () {
    $schedule = SelectionSchedule::factory()->create(['place' => 'Magelang', 'date' => '2026-12-25', 'time' => '09:00']);
    Application::factory()->submitted()->create(['status' => ApplicationStatus::Selection, 'selection_schedule_id' => $schedule->id]);
    Application::factory()->submitted()->create();

    $sheet = exportSheet("seleksi={$schedule->id}");

    expect($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getCell('C2')->getValue())->toBe('Seleksi')
        ->and($sheet->getCell(cell('Tempat Seleksi', 2))->getValue())->toBe('Magelang')
        ->and($sheet->getCell(cell('Tanggal Seleksi', 2))->getFormattedValue())->toBe('25/12/2026')
        ->and($sheet->getCell(cell('Waktu Seleksi', 2))->getValue())->toBe('09.00');

    expect(exportSheet()->getHighestDataRow())->toBe(3);
});
