export type ApplicationStatus =
    | 'draft'
    | 'submitted'
    | 'in_review'
    | 'accepted'
    | 'rejected';

export type YesNo = boolean | null;

/** Nilai isian formulir, sesuai ApplicationPresenter::formData (PHP). */
export type ApplicationFormData = {
    nik: string;
    birth_place: string;
    birth_date: string;
    ktp_address: string;
    domicile_same_as_ktp: boolean;
    domicile_address: string;
    gender: string;
    education: string;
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
};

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

export type FormOptions = {
    education: Option[];
    gender: Option[];
};

export type FormErrors = Partial<Record<string, string>>;
