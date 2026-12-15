export type UserRole = 'admin' | 'participant';

/** Kolom user yang dibagikan ke frontend (lihat HandleInertiaRequests). */
export type User = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: UserRole;
    avatar?: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};
