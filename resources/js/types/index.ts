export type User = {
    id: number;
    name: string;
    email: string;
    role: 'engineer' | 'lead';
};

export type Paginated<T> = {
    data: T[];
    links: { prev: string | null; next: string | null; first: string; last: string };
    meta: {
        current_page: number;
        from: number | null;
        to: number | null;
        per_page: number;
        total: number;
        last_page: number;
    };
};
