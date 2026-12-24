import type { ValueColor } from '@eduksx/ui';

export type Choice = { value: string; label: string };
export type CategoryChoice = Choice & { color: ValueColor };
export type Category = { name: string; color: ValueColor };

export type ConfirmationState = {
    expected: boolean;
    confirmed_at: string | null;
    people: {
        confirmed: { name: string; at: string }[];
        missing: string[];
    } | null;
};

export type Announcement = {
    id: string;
    title: string;
    excerpt: string;
    category: Category | null;
    audience: string[];
    is_pinned: boolean;
    needs_confirmation: boolean;
    to_confirm?: boolean;
    published_at: string | null;
    expires_on: string | null;
    state: 'draft' | 'planned' | 'published' | 'expired';
};

export type AnnouncementDetail = Announcement & {
    body: string;
    category_id: string | null;
    author: string | null;
    editable: boolean;
    confirmation: ConfirmationState | null;
    lock_version: number;
};

export type SchoolEvent = {
    id: string;
    title: string;
    description: string | null;
    place: string | null;
    category: Category | null;
    category_id: string | null;
    audience: string[];
    starts_on: string;
    ends_on: string;
    start_time: string | null;
    end_time: string | null;
    read_only: boolean;
    lock_version: number;
};

export type PinEntry = {
    id: string;
    title: string;
    body: string;
    category: Category | null;
    category_id: string | null;
    location: string | null;
    location_id: string | null;
    author: string;
    own: boolean;
    created_at: string;
    expires_on: string;
    lock_version: number;
    comments: {
        id: string;
        body: string;
        author: string;
        own: boolean;
        created_at: string;
    }[];
};

export type Poll = {
    id: string;
    title: string;
    description: string | null;
    audience: string[];
    is_multiple: boolean;
    is_anonymous: boolean;
    closes_on: string;
    open: boolean;
    voted: boolean;
    participants: number;
};

export type PollDetail = Poll & {
    options: { id: string; label: string }[];
    mine: string[] | null;
    results:
        | { hidden: string }
        | {
              options: {
                  label: string;
                  votes: number;
                  names: string[] | null;
              }[];
          };
};

export type DocumentEntry = {
    id: string;
    title: string;
    description: string | null;
    category: Category | null;
    category_id: string | null;
    audience: string[];
    kind: 'file' | 'link';
    is_template: boolean;
    url: string;
    file_name: string | null;
    file_type: string | null;
    file_size: number | null;
    updated_at: string;
    lock_version: number;
};

export type Contact = {
    id: string;
    kind: 'person' | 'service' | 'emergency';
    name: string;
    function_title: string | null;
    email: string | null;
    phone: string | null;
    mobile: string | null;
    note: string | null;
    groups: string[];
    location: string | null;
    location_id: string | null;
    position: number;
    lock_version: number;
};

export type Bookable = {
    id: string;
    kind: 'room' | 'device';
    name: string;
    description: string | null;
    capacity: number | null;
    location: string | null;
    location_id: string | null;
    needs_approval: boolean;
    is_active: boolean;
    lock_version: number;
};

export type Reservation = {
    id: string;
    resource_id: string;
    resource: string;
    starts_at: string;
    ends_at: string;
    person: string;
    status: 'requested' | 'approved' | 'declined' | 'cancelled';
    own: boolean;
    in_series: boolean;
    purpose: string | null;
    decision_note: string | null;
};

export type AppEntry = {
    id: string;
    name: string;
    description: string | null;
    url: string;
    category: Category | null;
    category_id: string | null;
    audience: string[];
    open_mode: 'tab' | 'embed' | 'both';
    is_active: boolean;
    position: number;
    lock_version: number;
};
