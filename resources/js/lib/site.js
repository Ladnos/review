/** Адреса страниц. В статической версии сайт лежит в подпапке, поэтому к каждому адресу добавляется base. */
export const isStatic = import.meta.env.VITE_STATIC === 'true';
export const base = import.meta.env.VITE_SITE_BASE ?? '';

export const url = (path) => `${base}${path}`;
export const topicUrl = (slug) => url(`/topics/${slug}`);
export const lessonUrl = (slug, anchor) => url(`/lessons/${slug}${anchor ? `#${anchor}` : ''}`);
export const dayUrl = (week, day) => url(`/plan/${week}/${day}`);

/** Ключ «php:0a1b» — вопрос, «task:php/money» — задание. */
export const questionUrl = (key) => url(key.startsWith('task:') ? `/tasks/${key.slice(5)}` : `/questions/${key.replace(':', '/')}`);
export const topicOf = (key) => (key.startsWith('task:') ? key.slice(5).split('/')[0] : key.split(':')[0]);

/** Адрес новой страницы для ссылки старой версии сайта или null. */
export function modernUrl(hash) {
    if (!hash.startsWith('#/')) return null;
    const [view, ...rest] = hash.slice(2).split('/');
    const param = decodeURIComponent(rest.join('/'));
    if (view === 'question' && param) return questionUrl(param);
    if (view === 'lessons') return param ? lessonUrl(param) : url('/topics');
    return ['plan', 'questions', 'progress', 'connect'].includes(view) ? url(`/${view}`) : url('/');
}
