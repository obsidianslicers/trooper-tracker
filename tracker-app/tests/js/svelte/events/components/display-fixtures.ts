import type {
    DisplayShift,
    GuestRow,
    SignUpForm,
    SignUpStatus,
    TrooperRow,
} from '../../../../../resources/svelte/pages/events/models/display-types';

export const status = (value: string, label = value): SignUpStatus => ({ value, label, color: 'text-success' });

export const trooperRow = (
    id: number,
    overrides: Partial<TrooperRow> = {},
    actions: Partial<TrooperRow['actions']> = {},
): TrooperRow => ({
    id,
    number: id,
    trooper: { name: `TK-${id}`, legal_name: `Trooper ${id}`, url: `/troopers/${id}` },
    is_mine: false,
    needs_verification: false,
    added_by: null,
    status: status('going', 'Going'),
    costume: null,
    station: null,
    approved_by: null,
    actions: {
        update_url: `/events/update/${id}/trooper`,
        approve: false,
        reject: false,
        needs_costume_to_approve: null,
        sign_up_again: null,
        overlap_warning: null,
        attendance: null,
        ...actions,
    },
    editor: null,
    opens_itself: false,
    ...overrides,
});

export const guestRow = (id: number, overrides: Partial<GuestRow> = {}): GuestRow => ({
    id,
    name: `Guest ${id}`,
    added_by: null,
    status: status('going', 'Going'),
    update_url: `/events/update/${id}/guest`,
    approve: false,
    reject: false,
    sign_up_again: null,
    can_cancel: false,
    cancel_confirm: 'Cancel their sign-up for this shift?',
    approved_by: null,
    ...overrides,
});

export const signUpForm = (overrides: Partial<SignUpForm> = {}): SignUpForm => ({
    needs_mission_brief: false,
    url: '/events/1/sign-up',
    is_full: false,
    hint: null,
    overlap_warning: null,
    organizations: [],
    stations: [],
    requires_costume: false,
    costumes: [],
    default_costume: 'none',
    plans: [{ value: 'going', label: 'Going' }],
    ...overrides,
});

export const shift = (id: number, overrides: Partial<DisplayShift> = {}): DisplayShift => ({
    id,
    label: `Shift ${id}`,
    is_open: true,
    is_mine: false,
    status_label: null,
    fullness: null,
    stations: [],
    same_day: null,
    going: [],
    stand_by: [],
    cancelled: [],
    guests: [],
    sign_up: null,
    links: {
        friend_form_url: '/events/friend-form',
        can_add_friend: false,
        can_add_guest: false,
        guest_url: '/events/guests',
        signup_url: '/events/sign-up-friend',
        calendar: null,
        csv_url: null,
    },
    ...overrides,
});
