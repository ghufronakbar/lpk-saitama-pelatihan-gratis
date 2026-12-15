import type {
    ApplicationFormData,
    ApplicationStatus,
    DocumentSlot,
    FormOptions,
    Option,
    ReferralSummary,
} from './form';

/** Satu baris tabel pendaftar, sesuai AdminApplicationPresenter::row (PHP). */
export type ApplicationRow = {
    id: string;
    reference: string;
    name: string;
    phone: string | null;
    whatsapp_url: string | null;
    education: string | null;
    gender: 'L' | 'P' | null;
    age: number | null;
    status: ApplicationStatus;
    status_label: string;
    submitted_at: string | null;
    created_at: string | null;
    referral_code: string | null;
};

/** Paginator Laravel (LengthAwarePaginator::toArray). */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: { url: string | null; label: string; active: boolean }[];
};

/** Nilai filter aktif, sesuai ApplicationFilters::toArray (PHP). */
export type ApplicationFilterValues = {
    q: string;
    status: string;
    pendidikan: string[];
    jk: string;
    dari: string;
    sampai: string;
    urut: string;
    /** '' = semua, 'tanpa' = tanpa referral, selain itu ID referral. */
    referral: string;
};

export type ApplicationFilterOptions = {
    status: Option[];
    education: Option[];
    gender: Option[];
    referral: Option[];
};

export type DashboardStats = {
    participants: number;
    sent: number;
    statuses: Record<ApplicationStatus, number>;
};

export type DailyTotal = { date: string; total: number };

export type CompositionItem = { value: string; label: string; total: number };

export type StatusLog = {
    id: number;
    at: string | null;
    from_label: string | null;
    to: ApplicationStatus;
    to_label: string;
    by: string | null;
    by_participant: boolean;
    note: string | null;
};

export type Applicant = {
    name: string;
    email: string;
    phone: string | null;
    whatsapp_url: string | null;
    registered_at: string | null;
};

export type AdminApplication = {
    id: string;
    reference: string;
    status: ApplicationStatus;
    status_label: string;
    current_step: number;
    submitted_at: string | null;
    status_changed_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    age: number | null;
    data: ApplicationFormData;
};

export type AdminApplicationDetail = {
    application: AdminApplication;
    applicant: Applicant;
    documents: DocumentSlot[];
    options: FormOptions;
    warnings: string[];
    transitions: Option[];
    logs: StatusLog[];
    /** Semua referral (termasuk nonaktif) untuk dropdown ubah referral. */
    referrals: ReferralSummary[];
};

export type ReferralCounts = {
    /** Akun peserta yang memakai referral ini. */
    users_count: number;
    /** Yang sudah mengirim formulir (status selain draft). */
    submitted_count: number;
    accepted_count: number;
};

/** Satu baris halaman Referral, sesuai ReferralController::index (PHP). */
export type ReferralRow = ReferralSummary &
    ReferralCounts & {
        /** Tautan untuk dibagikan: /?ref=KODE */
        link: string;
        created_at: string | null;
    };
