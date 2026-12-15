import type {
    AddressPrefix,
    ApplicationFormData,
    FieldName,
    FormErrors,
} from '@/types';

export const STEPS = [
    { number: 1, title: 'Data Pribadi', short: 'Pribadi' },
    { number: 2, title: 'Fisik', short: 'Fisik' },
    { number: 3, title: 'Berkas', short: 'Berkas' },
    { number: 4, title: 'Periksa & Kirim', short: 'Kirim' },
] as const;

export const LAST_STEP = 4;

/** Tingkat wilayah alamat, dari atas ke bawah (K-29). */
export const REGION_LEVELS = [
    {
        part: 'province_code',
        label: 'Provinsi',
        placeholder: 'Pilih provinsi',
        search: 'Cari provinsi…',
    },
    {
        part: 'city_code',
        label: 'Kabupaten/Kota',
        placeholder: 'Pilih kabupaten/kota',
        search: 'Cari kabupaten/kota…',
    },
    {
        part: 'district_code',
        label: 'Kecamatan',
        placeholder: 'Pilih kecamatan',
        search: 'Cari kecamatan…',
    },
    {
        part: 'village_code',
        label: 'Desa/Kelurahan',
        placeholder: 'Pilih desa/kelurahan',
        search: 'Cari desa/kelurahan…',
    },
] as const;

/** Field alamat satu awalan, sama dengan Application::ADDRESS_PARTS (PHP). */
export function addressFields(prefix: AddressPrefix): FieldName[] {
    return [
        ...REGION_LEVELS.map(
            (level) => `${prefix}_${level.part}` as const satisfies FieldName,
        ),
        `${prefix}_rt`,
        `${prefix}_rw`,
        `${prefix}_address`,
    ];
}

/** Sama dengan Application::PERSONAL_FIELDS (PHP). */
export const PERSONAL_FIELDS: FieldName[] = [
    'nik',
    'birth_place',
    'birth_date',
    'gender',
    'education',
    'school_name',
    ...addressFields('ktp'),
    'domicile_same_as_ktp',
    ...addressFields('domicile'),
];

/** Sama dengan Application::PHYSICAL_FIELDS (PHP). */
export const PHYSICAL_FIELDS: FieldName[] = [
    'height_cm',
    'weight_kg',
    'has_scar_tattoo_piercing',
    'scar_tattoo_piercing_note',
    'has_keloid',
    'keloid_note',
    'has_scoliosis_xo_legs',
    'scoliosis_xo_legs_note',
    'has_fracture_history',
    'fracture_history_note',
    'has_eye_condition',
    'eye_minus',
    'eye_cylinder',
    'eye_plus',
    'has_serious_disease',
    'serious_disease_note',
    'has_asthma_tb',
    'asthma_tb_note',
];

/** Sama dengan Application::DOCUMENT_FIELDS (PHP). */
export const DOCUMENT_FIELDS: FieldName[] = ['bpjs_number'];

export function fieldsForStep(step: number): FieldName[] {
    if (step === 1) {
        return PERSONAL_FIELDS;
    }

    if (step === 2) {
        return PHYSICAL_FIELDS;
    }

    return step === 3 ? DOCUMENT_FIELDS : [];
}

export function pick(
    data: ApplicationFormData,
    fields: FieldName[],
): Partial<ApplicationFormData> {
    return Object.fromEntries(fields.map((field) => [field, data[field]]));
}

/** Langkah pertama yang punya error (untuk diarahkan ke sana setelah gagal kirim). */
export function firstStepWithError(errors: FormErrors): number {
    const keys = Object.keys(errors);

    if (keys.some((key) => PERSONAL_FIELDS.includes(key as FieldName))) {
        return 1;
    }

    if (keys.some((key) => PHYSICAL_FIELDS.includes(key as FieldName))) {
        return 2;
    }

    return keys.some(
        (key) =>
            key === 'documents' || DOCUMENT_FIELDS.includes(key as FieldName),
    )
        ? 3
        : LAST_STEP;
}

/** Pertanyaan Ya/Tidak di langkah Fisik, dipakai di form & ringkasan. */
export const CONDITIONS = [
    {
        name: 'has_scar_tattoo_piercing',
        note: 'scar_tattoo_piercing_note',
        question: 'Memiliki bekas luka, tato, atau tindik?',
        summary: 'Bekas luka, tato, tindik',
        hint: 'Termasuk bekas tindik yang sudah tertutup.',
        noteRequired: true,
        placeholder: 'Contoh: bekas luka 3 cm di lutut kanan',
    },
    {
        name: 'has_keloid',
        note: 'keloid_note',
        question: 'Memiliki keloid?',
        summary: 'Keloid',
        hint: 'Bekas luka yang menebal dan menonjol.',
        noteRequired: false,
        placeholder: 'Contoh: di bahu kiri',
    },
    {
        name: 'has_scoliosis_xo_legs',
        note: 'scoliosis_xo_legs_note',
        question: 'Memiliki skoliosis, kaki X, atau kaki O?',
        summary: 'Skoliosis, kaki X/O',
        hint: undefined,
        noteRequired: true,
        placeholder: 'Contoh: skoliosis ringan',
    },
    {
        name: 'has_fracture_history',
        note: 'fracture_history_note',
        question: 'Pernah patah tulang?',
        summary: 'Riwayat patah tulang',
        hint: undefined,
        noteRequired: false,
        placeholder: 'Contoh: tangan kiri, tahun 2018, sudah sembuh',
    },
    {
        name: 'has_serious_disease',
        note: 'serious_disease_note',
        question: 'Memiliki penyakit berat atau menular?',
        summary: 'Penyakit berat/menular',
        hint: undefined,
        noteRequired: false,
        placeholder: 'Sebutkan penyakitnya',
    },
    {
        name: 'has_asthma_tb',
        note: 'asthma_tb_note',
        question: 'Memiliki riwayat asma atau TBC?',
        summary: 'Riwayat asma/TBC',
        hint: undefined,
        noteRequired: false,
        placeholder: 'Contoh: asma ringan, terakhir kambuh 2020',
    },
] as const satisfies ReadonlyArray<{
    name: FieldName;
    note: FieldName;
    question: string;
    summary: string;
    hint: string | undefined;
    noteRequired: boolean;
    placeholder: string;
}>;
