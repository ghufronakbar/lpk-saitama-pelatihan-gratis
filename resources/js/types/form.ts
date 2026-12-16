export type ApplicationStatus =
    | 'draft'
    | 'submitted'
    | 'in_review'
    | 'selection'
    | 'accepted'
    | 'rejected';

export type YesNo = boolean | null;

/** Nilai isian formulir, sesuai ApplicationPresenter::formData (PHP). */
export type ApplicationFormData = {
    nik: string;
    birth_place: string;
    birth_date: string;
    gender: string;
    education: string;
    school_name: string;
    ktp_province_code: string;
    ktp_city_code: string;
    ktp_district_code: string;
    ktp_village_code: string;
    ktp_rt: string;
    ktp_rw: string;
    /** Detail alamat KTP: jalan, dusun, nomor rumah. */
    ktp_address: string;
    domicile_same_as_ktp: boolean;
    domicile_province_code: string;
    domicile_city_code: string;
    domicile_district_code: string;
    domicile_village_code: string;
    domicile_rt: string;
    domicile_rw: string;
    domicile_address: string;
    height_cm: string;
    weight_kg: string;
    has_scar_tattoo_piercing: YesNo;
    scar_tattoo_piercing_note: string;
    has_keloid: YesNo;
    keloid_note: string;
    has_scoliosis_xo_legs: YesNo;
    scoliosis_xo_legs_note: string;
    has_fracture_history: YesNo;
    fracture_history_note: string;
    has_eye_condition: YesNo;
    eye_minus: string;
    eye_cylinder: string;
    eye_plus: string;
    has_serious_disease: YesNo;
    serious_disease_note: string;
    has_asthma_tb: YesNo;
    asthma_tb_note: string;
    bpjs_number: string;
};

/** Awalan kolom alamat: KTP dan domisili. */
export type AddressPrefix = 'ktp' | 'domicile';

export type FieldName = keyof ApplicationFormData;

export type ApplicationProps = {
    status: ApplicationStatus;
    status_label: string;
    current_step: number;
    reference: string;
    submitted_at: string | null;
    updated_at: string | null;
    data: ApplicationFormData;
};

export type DocumentFile = {
    name: string;
    mime: string;
    size: number;
    /** Rute pratinjau milik peserta (`/form/berkas/{type}?v=…`). */
    url: string;
};

export type DocumentSlot = {
    type: string;
    label: string;
    hint: string;
    file: DocumentFile | null;
};

export type Option = { value: string; label: string };

/** Referral ringkas, sesuai Referral::summary (PHP). */
export type ReferralSummary = {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
};

/** Tempat + jadwal seleksi, sesuai SelectionSchedule::summary (PHP). */
export type SelectionSchedule = {
    id: number;
    /** "Magelang, 25 Desember 2026" (+ ", pukul 09.00" jika ada waktunya). */
    label: string;
    place: string;
    /** "2026-12-25" */
    date: string;
    /** "09:00" */
    time: string | null;
    /** Keterangan, terlihat oleh peserta. */
    description: string | null;
    is_past: boolean;
};

export type FormOptions = {
    education: Option[];
    gender: Option[];
    /** Nama wilayah yang sudah dipilih, kode → nama (mis. "3308" → "Kabupaten Magelang"). */
    regionNames: Record<string, string>;
    /** Referral akun peserta (diisi saat register, read-only di formulir). */
    referral: ReferralSummary | null;
};

export type FormErrors = Partial<Record<string, string>>;
