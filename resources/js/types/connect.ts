export type Member = {
    id: number;
    name: string;
    headline: string | null;
    profession: string;
    specialty: string | null;
    city: string | null;
    avatar: string | null;
    /** Label of what the member is open to, e.g. replacements. */
    availability: string | null;
};

export type Organization = {
    id: number;
    slug: string;
    name: string;
    type: string;
    city: string | null;
    logo: string | null;
    status: 'pending' | 'approved' | 'rejected' | 'suspended';
    followers_count: number | null;
};

export type PostComment = {
    id: number;
    body: string;
    created_at: string;
    author: Member;
    can_delete: boolean;
};

export type ReactionKind = 'like' | 'bravo' | 'support' | 'insightful';

export type SharedPost = {
    id: number;
    body: string;
    image: string | null;
    created_at: string;
    author: Member;
    organization: Organization | null;
};

export type Sidebar = {
    stats: {
        connections: number;
        profile_views: number;
        posts: number;
        saved: number;
    };
    suggestions: Member[];
    organizations: Organization[];
    jobs: Job[];
    trends: { tag: string; posts: number }[];
};

export type Post = {
    id: number;
    body: string;
    image: string | null;
    created_at: string;
    author: Member;
    organization: Organization | null;
    likes_count: number;
    comments_count: number;
    reposts_count: number;
    reaction: ReactionKind | null;
    saved: boolean;
    is_repost: boolean;
    /** Original of a repost; null when it is gone or this is not a repost. */
    shared: SharedPost | null;
    edited: boolean;
    can_edit: boolean;
    can_delete: boolean;
    comments: PostComment[];
};

export type Job = {
    id: number;
    title: string;
    contract_type: string;
    profession: string | null;
    city: string | null;
    description: string;
    is_open: boolean;
    closes_on: string | null;
    created_at: string;
    organization: Organization;
};

export type Experience = {
    id: number;
    title: string;
    organization_name: string;
    city: string | null;
    started_on: string;
    ended_on: string | null;
    description: string | null;
};

export type Education = {
    id: number;
    school: string;
    degree: string;
    field: string | null;
    start_year: number | null;
    end_year: number | null;
};

export type Option = { value: string; label: string };

export type Counters = {
    /** Admins only: open reports + pending verifications. */
    moderation: number;
    notifications: number;
    messages: number;
    invitations: number;
};
