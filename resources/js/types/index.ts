export type Locale = 'pt-BR' | 'en-US';
export type Theme = 'light' | 'dark';
export type SharePermission = 'viewer' | 'commenter' | 'editor' | 'owner';
export type DriveItemType = 'folder' | 'file' | 'symlink';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'user' | 'superadmin';
    status: 'active' | 'suspended';
    is_demo: boolean;
    locale: Locale;
    theme: Theme;
    is_superadmin: boolean;
}

export interface QuotaSummary {
    plan_slug: string;
    plan_name_pt: string;
    plan_name_en: string;
    plan_bytes: number;
    lifetime_bytes: number;
    courtesy_bytes: number;
    total_bytes: number;
    used_bytes: number;
    available_bytes: number;
    usage_percent: number;
}

export interface Plan {
    id: number;
    slug: string;
    name_pt: string;
    name_en: string;
    description_pt: string | null;
    description_en: string | null;
    storage_bytes: number;
    monthly_price_cents: number;
    currency: string;
    max_teams: number | null;
    max_team_members: number | null;
    features_pt: string[];
    features_en: string[];
    is_featured: boolean;
    is_active: boolean;
    sort_order: number;
    subscriptions_count?: number;
}

export interface DriveItemTarget {
    uuid: string | null;
    name: string | null;
    type: DriveItemType | null;
    mime_type: string | null;
    extension: string | null;
    is_missing: boolean;
}

export interface DriveItem {
    id: number;
    uuid: string;
    owner_id: number;
    owner_name?: string;
    parent_id: number | null;
    type: DriveItemType;
    name: string;
    mime_type: string | null;
    extension: string | null;
    size_bytes: number;
    icon: string | null;
    color: string | null;
    is_pinned: boolean;
    virus_status: 'pending' | 'clean' | 'infected' | 'error';
    is_quarantined: boolean;
    permission: SharePermission;
    has_public_link: boolean;
    shares_count: number;
    comments_count: number;
    target: DriveItemTarget | null;
    updated_at: string;
}

export interface BreadcrumbItem {
    id: number;
    uuid: string;
    name: string;
    icon: string | null;
    color: string | null;
}

export interface DriveShare {
    id: number;
    share_type: 'user' | 'team' | 'public_link';
    permission: 'viewer' | 'commenter' | 'editor';
    token: string | null;
    public_url: string | null;
    expires_at: string | null;
    grantee_email: string | null;
    grantee_name: string | null;
    team_id: number | null;
    team_name: string | null;
}

export interface DriveComment {
    id: number;
    body: string;
    author_name: string;
    user_id?: number | null;
    created_at: string;
    edited_at?: string | null;
    is_hidden?: boolean;
    can_edit?: boolean;
    can_delete?: boolean;
    can_toggle_hidden?: boolean;
}

export interface TeamMember {
    id: number;
    name: string;
    email: string;
    role: 'member' | 'maintainer';
}

export interface Team {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_owner: boolean;
    owner_name: string;
    shares_count: number;
    members_count: number;
    members: TeamMember[];
}

export interface LifetimeQuote {
    megabytes: number;
    gigabytes: number;
    bytes: number;
    unit_price_cents: number;
    subtotal_cents: number;
    discount_percent: number;
    discount_cents: number;
    total_cents: number;
    currency: string;
}

export interface DemoPolicy {
    max_upload_size_mb: number;
    allowed_extensions: string[];
}

export interface PageProps {
    locale: Locale;
    supportedLocales: Locale[];
    theme: Theme;
    auth: {
        user: AuthUser | null;
    };
    demoPolicy: DemoPolicy | null;
    quota: QuotaSummary | null;
    flash: {
        success: string | null;
        error: string | null;
    };
    [key: string]: unknown;
}
