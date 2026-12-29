import { base } from './site';

/**
 * Замена сервера для GitHub Pages. Inertia делает обычные запросы, а этот клиент отвечает на них сам:
 * содержание берёт из <адрес>/page.json (их выгружает php artisan site:export), отметки — из localStorage.
 */
const LEARNED_KEY = 'prep:learned';
const DAYS_KEY = 'prep:days';

function read(key, fallback) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? fallback;
    } catch {
        return fallback;
    }
}

const write = (key, value) => localStorage.setItem(key, JSON.stringify(value));

const readStudy = () => ({
    learned: Object.keys(read(LEARNED_KEY, {})),
    answered: [],
    completedDays: read(DAYS_KEY, []),
    due: 0,
});

const pathOf = (address) => new URL(address, location.origin).pathname.slice(base.length).replace(/\/+$/, '');

async function fetchPage(path) {
    const response = await fetch(`${base}${path}/page.json`);
    if (response.status === 404) {
        return { component: 'NotFoundPage', props: { errors: {} }, version: null };
    }
    if (!response.ok) throw new Error(`${path}: ${response.status}`);
    return response.json();
}

/** Главная показывает первый непройденный день, как DayController::today на сервере. */
async function fetchToday() {
    const plan = await fetchPage('/plan');
    const completed = readStudy().completedDays;
    const day = plan.props.weeks
        .flatMap((week) => week.days.map((d) => `${week.number}-${d.day}`))
        .find((id) => !completed.includes(id));
    return fetchPage(day ? `/plan/${day.replace('-', '/')}` : '/plan/finished');
}

async function loadPage(address) {
    const path = pathOf(address);
    const page = await (path === '' ? fetchToday() : fetchPage(path));
    const { pathname, search } = new URL(address, location.origin);
    return { ...page, url: pathname + search, props: { ...page.props, study: readStudy() } };
}

function saveMark(method, path, done) {
    if (method === 'delete' && path === '/study/questions') {
        write(LEARNED_KEY, {});
        return;
    }
    const [, kind, id] = path.match(/^\/study\/(days|questions)\/(.+)$/);
    if (kind === 'days') {
        const day = id.replace('/', '-');
        const rest = read(DAYS_KEY, []).filter((d) => d !== day);
        write(DAYS_KEY, done ? [...rest, day] : rest);
        return;
    }
    const { [id]: _, ...rest } = read(LEARNED_KEY, {});
    write(LEARNED_KEY, done ? { ...rest, [id]: Date.now() } : rest);
}

let current = null;

async function visit(address) {
    current = await loadPage(address);
    return current;
}

const http = {
    async request({ method, url, data }) {
        let page;
        if (method.toLowerCase() === 'get') {
            page = await visit(url);
        } else {
            // Отметка меняет только study, сама страница остаётся на месте.
            saveMark(method.toLowerCase(), decodeURIComponent(pathOf(url)), data?.done);
            page = { ...current, props: { ...current.props, study: readStudy() } };
        }
        return { status: 200, headers: { 'x-inertia': 'true', 'content-type': 'application/json' }, data: JSON.stringify(page) };
    },
};

export const staticOptions = async () => ({ http, page: await visit(location.href) });
