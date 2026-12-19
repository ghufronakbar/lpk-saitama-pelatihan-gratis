/** Isi popup pengumuman, sesuai Announcement::content() (PHP). */
export type AnnouncementContent = {
    revision: number;
    title: string;
    body: string | null;
    image: {
        url: string;
        width: number | null;
        height: number | null;
    } | null;
    cta: { label: string; url: string } | null;
};

/** Posisi peserta di formulir, untuk checklist "belum dilengkapi". */
export type AnnouncementProgress = {
    current_step: number;
    documents_uploaded: number;
    documents_total: number;
};

/** Props bersama `announcement` untuk peserta (AnnouncementPresenter). */
export type ParticipantAnnouncement = AnnouncementContent & {
    /** Revisi + penanda sesi login; popup yang sudah ditutup dicatat dengan kunci ini. */
    key: string;
    /** Null jika formulir sudah dikirim. */
    progress: AnnouncementProgress | null;
};

/** Pengumuman di halaman admin (AnnouncementController::edit). */
export type AdminAnnouncement = AnnouncementContent & {
    is_active: boolean;
    updated_at: string | null;
    updated_by: string | null;
};
