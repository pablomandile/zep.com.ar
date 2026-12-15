export type ShortLink = {
    id: number;
    user_id: number;
    code: string;
    short_url: string;
    original_url: string;
    title: string | null;
    is_custom: boolean;
    is_active: boolean;
    expires_at: string | null;
    clicks_count: number;
    last_clicked_at: string | null;
    created_at: string;
    updated_at: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};

export type StatRow = { label: string; clicks: number };

export type LinkStats = {
    from: string;
    to: string;
    total_clicks: number;
    period_clicks: number;
    unique_visitors: number;
    last_clicked_at: string | null;
    per_day: { date: string; clicks: number }[];
    referers: StatRow[];
    devices: StatRow[];
    browsers: StatRow[];
    os: StatRow[];
    countries: StatRow[];
};

export type AppStatsSummary = {
    period_clicks: number;
    total_clicks: number;
    unique_visitors: number;
    links: number;
    new_links: number;
    users: number;
    new_users: number;
    pending_users: number;
    per_day: { date: string; clicks: number }[];
};

export type LinkUsage = ShortLink & {
    period_clicks: number;
    user: { id: number; name: string; email: string };
};

export type UserUsage = {
    id: number;
    name: string;
    email: string;
    links_count: number;
    clicked_links_count: number;
    period_clicks: number;
    /** null si nunca creó un link. */
    total_clicks: number | null;
    last_link_at: string | null;
};

export type StatsFilters = {
    days: number;
    tab: 'links' | 'users';
    sort: 'period' | 'total' | 'recent';
    search: string;
};
