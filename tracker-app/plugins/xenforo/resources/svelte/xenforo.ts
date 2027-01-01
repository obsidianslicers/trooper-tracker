// The XenForo plugin's front end, loaded on every page for signed-in troopers (page.scripts).
// The event page's forum comments are plugin slot HTML, re-rendered as Inertia reloads the page,
// so everything here listens on the document instead of binding to elements.
import { insertMention, mentionAt, type ForumMember } from './reply/mentions';
import { quoteBbCode } from './reply/quote';
import './reply/mentions.css';

const BOX = 'textarea[data-forum-mentions]';

let menu: HTMLDivElement | null = null;
let members: ForumMember[] = [];
let active = 0;
let pending: ReturnType<typeof setTimeout> | undefined;
let request = 0;

function box(target: EventTarget | null): HTMLTextAreaElement | null {
    return target instanceof HTMLTextAreaElement && target.matches(BOX) ? target : null;
}

function closeMenu(): void {
    menu?.remove();
    menu = null;
    members = [];
}

function choose(textarea: HTMLTextAreaElement, member: ForumMember): void {
    const at = mentionAt(textarea.value, textarea.selectionStart);

    if (at) {
        const result = insertMention(textarea.value, at.start, textarea.selectionStart, member.username);
        textarea.value = result.text;
        textarea.setSelectionRange(result.caret, result.caret);
    }

    closeMenu();
    textarea.focus();
}

function showMenu(textarea: HTMLTextAreaElement, found: ForumMember[]): void {
    closeMenu();

    if (found.length === 0) {
        return;
    }

    members = found;
    active = 0;
    menu = document.createElement('div');
    menu.className = 'dropdown-menu show w-100 forum-mentions-menu';
    menu.setAttribute('data-bs-popper', 'static');
    menu.setAttribute('role', 'listbox');

    found.forEach((member, index) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'dropdown-item d-flex align-items-center' + (index === 0 ? ' active' : '');
        item.setAttribute('role', 'option');

        if (member.avatar_url) {
            const avatar = document.createElement('img');
            avatar.src = member.avatar_url;
            avatar.alt = '';
            avatar.width = 24;
            avatar.height = 24;
            avatar.className = 'rounded-circle me-2';
            item.append(avatar);
        } else {
            const letter = document.createElement('span');
            letter.className = 'forum-mentions-letter rounded-circle me-2';
            letter.setAttribute('aria-hidden', 'true');
            letter.textContent = member.username.charAt(0).toUpperCase();
            item.append(letter);
        }

        item.append(document.createTextNode(member.username));

        if (member.name) {
            const name = document.createElement('small');
            name.className = 'forum-mentions-name ms-2';
            name.textContent = member.name;
            item.append(name);
        }

        // mousedown, so the box keeps its focus and caret
        item.addEventListener('mousedown', (event) => {
            event.preventDefault();
            choose(textarea, member);
        });
        menu?.append(item);
    });

    textarea.parentElement?.append(menu);
}

function highlight(index: number): void {
    if (!menu) {
        return;
    }

    active = (index + members.length) % members.length;
    [...menu.children].forEach((item, i) => item.classList.toggle('active', i === active));
}

async function search(textarea: HTMLTextAreaElement, query: string): Promise<void> {
    const mine = ++request;
    const url = new URL(textarea.dataset.forumMentions ?? '', window.location.origin);
    url.searchParams.set('q', query);

    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const found = response.ok ? ((await response.json()).members as ForumMember[]) : [];

        if (mine === request && document.activeElement === textarea) {
            showMenu(textarea, found);
        }
    } catch {
        closeMenu();
    }
}

document.addEventListener('input', (event) => {
    const textarea = box(event.target);

    if (!textarea) {
        return;
    }

    clearTimeout(pending);
    const at = mentionAt(textarea.value, textarea.selectionStart);

    if (!at) {
        closeMenu();

        return;
    }

    pending = setTimeout(() => void search(textarea, at.query), 200);
});

document.addEventListener('keydown', (event) => {
    const textarea = box(event.target);

    if (!textarea || !menu) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        highlight(active + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();
        choose(textarea, members[active]);
    } else if (event.key === 'Escape') {
        closeMenu();
    }
});

document.addEventListener('focusout', (event) => {
    if (box(event.target)) {
        closeMenu();
    }
});

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-forum-quote]') : null;
    const textarea = document.querySelector<HTMLTextAreaElement>(BOX);

    if (!button || !textarea) {
        return;
    }

    const message = button.parentElement?.querySelector('template')?.content.textContent ?? '';
    const quote = quoteBbCode(
        button.dataset.username ?? '',
        Number(button.dataset.postId),
        button.dataset.memberId ? Number(button.dataset.memberId) : null,
        message,
    );
    const before = textarea.value.slice(0, textarea.selectionStart);
    const joined = (before === '' || before.endsWith('\n') ? '' : '\n') + quote;

    textarea.setRangeText(joined, textarea.selectionStart, textarea.selectionEnd, 'end');
    textarea.focus();
    textarea.scrollIntoView({ block: 'center', behavior: 'smooth' });
});
