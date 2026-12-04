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

export type Mention = { id: number; name: string };

export type PostDocument = { name: string; url: string; size: number };

export type Poll = {
    id: number;
    closes_at: string;
    closed: boolean;
    total: number;
    voted_option_id: number | null;
    /** Results are hidden until the member votes or the poll closes. */
    show_results: boolean;
    options: {
        id: number;
        label: string;
        votes: number | null;
        percent: number | null;
    }[];
};

export type PostCommentBase = {
    id: number;
    body: string;
    image: string | null;
    mentions: Mention[];
    created_at: string;
    author: Member;
    likes_count: number;
    liked: boolean;
    can_delete: boolean;
};

export type PostComment = PostCommentBase & { replies: PostCommentBase[] };

export type GroupRef = { slug: string; name: string };

export type Group = {
    id: number;
    slug: string;
    name: string;
    description: string;
    visibility: 'open' | 'closed';
    members_count: number;
};

export type EventItem = {
    id: number;
    title: string;
    description: string;
    format: 'in_person' | 'online';
    location: string | null;
    city: string | null;
    starts_at: string;
    ends_at: string | null;
    cancelled: boolean;
    past: boolean;
    attendees_count: number;
    /** Set for a training session that gives a certificate. */
    training_hours: number | null;
    organizer: Member;
    organization: Organization | null;
    group: GroupRef | null;
};

export type ReactionKind = 'like' | 'bravo' | 'support' | 'insightful';

export type SharedPost = {
    id: number;
    body: string;
    images: string[];
    document: PostDocument | null;
    mentions: Mention[];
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
    completion: { percent: number; next: string | null };
    /** Pages the member administers. */
    pages: { slug: string; name: string }[];
    suggestions: Member[];
    organizations: Organization[];
    jobs: Job[];
    trends: { tag: string; posts: number }[];
    followed_tags: string[];
    groups: Group[];
    events: EventItem[];
};

export type PostSubject = {
    kind: 'event' | 'job' | 'listing' | 'replacement';
    title: string;
    details: string[];
    url: string;
    action: string;
    image: string | null;
    closed: boolean;
};

export type Post = {
    id: number;
    body: string;
    images: string[];
    document: PostDocument | null;
    mentions: Mention[];
    poll: Poll | null;
    created_at: string;
    author: Member;
    organization: Organization | null;
    /** Set for a post published inside a group. */
    group: GroupRef | null;
    likes_count: number;
    comments_count: number;
    reposts_count: number;
    reaction: ReactionKind | null;
    saved: boolean;
    is_repost: boolean;
    /** Original of a repost; null when it is gone or this is not a repost. */
    shared: SharedPost | null;
    /** Event, job offer, classified or replacement announced by the post. */
    subject: PostSubject | null;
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

export type ProfileCompletion = {
    percent: number;
    next: string | null;
    steps: { key: string; label: string; done: boolean; weight: number }[];
};

export type AdviceItem = {
    id: number;
    title: string;
    body: string;
    profession: string | null;
    specialty: string | null;
    closed: boolean;
    created_at: string;
    author: Member;
};

export type ReplacementItem = {
    id: number;
    kind: string;
    profession: string;
    specialty: string | null;
    city: string;
    starts_on: string;
    ends_on: string;
    details: string | null;
    filled: boolean;
    open: boolean;
    author: Member;
};

export type ListingItem = {
    id: number;
    category: string;
    title: string;
    description: string;
    price: number | null;
    city: string;
    image: string | null;
    contact_phone: string | null;
    closed: boolean;
    created_at: string;
    author: Member;
    mine: boolean;
    can_delete: boolean;
};
