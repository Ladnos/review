import { Marked } from 'marked';

const escapeHtml = (text) => text
    .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');

/** «Строгие типы» → «строгие-типы»: на такие якоря ведут ссылки из вопросов. */
export const lessonAnchor = (heading) => heading.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-+|-+$/g, '');

// Через этот же код проходят ответы и комментарии из истории, поэтому HTML внутри markdown
// показываем как текст, а ссылки разрешаем только на http(s).
const marked = new Marked({
    gfm: true,
    breaks: false,
    renderer: {
        html: ({ text }) => escapeHtml(text),
        image: ({ text }) => escapeHtml(text),
        heading({ tokens, depth, text }) {
            const id = depth === 2 ? ` id="${escapeHtml(lessonAnchor(text))}"` : '';
            return `<h${depth}${id}>${this.parser.parseInline(tokens)}</h${depth}>\n`;
        },
        link({ href, tokens }) {
            const label = this.parser.parseInline(tokens);
            return /^https?:\/\//i.test(href)
                ? `<a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer">${label}</a>`
                : label;
        },
    },
});

export const renderMarkdown = (text) => marked.parse(text ?? '');
