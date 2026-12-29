import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import css from 'highlight.js/lib/languages/css';
import dockerfile from 'highlight.js/lib/languages/dockerfile';
import go from 'highlight.js/lib/languages/go';
import http from 'highlight.js/lib/languages/http';
import ini from 'highlight.js/lib/languages/ini';
import javascript from 'highlight.js/lib/languages/javascript';
import json from 'highlight.js/lib/languages/json';
import nginx from 'highlight.js/lib/languages/nginx';
import php from 'highlight.js/lib/languages/php';
import python from 'highlight.js/lib/languages/python';
import sql from 'highlight.js/lib/languages/sql';
import typescript from 'highlight.js/lib/languages/typescript';
import xml from 'highlight.js/lib/languages/xml';
import yaml from 'highlight.js/lib/languages/yaml';
import { Marked } from 'marked';

Object.entries({ bash, css, dockerfile, go, http, ini, javascript, json, nginx, php, python, sql, typescript, xml, yaml })
    .forEach(([name, language]) => hljs.registerLanguage(name, language));
hljs.registerAliases(['vue', 'blade', 'twig'], { languageName: 'xml' });

const escapeHtml = (text) => text
    .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');

export const highlight = (code, language) => (hljs.getLanguage(language)
    ? hljs.highlight(code, { language, ignoreIllegals: true }).value
    : escapeHtml(code));

/** «Строгие типы» → «строгие-типы»: на такие якоря ведут ссылки из вопросов. */
export const lessonAnchor = (heading) => heading.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-+|-+$/g, '');

const plain = (heading) => heading.replaceAll('`', '');

// Через этот же код проходят ответы и комментарии из истории, поэтому HTML внутри markdown
// показываем как текст, а ссылки разрешаем только на http(s).
const marked = new Marked({
    gfm: true,
    breaks: false,
    renderer: {
        html: ({ text }) => escapeHtml(text),
        image: ({ text }) => escapeHtml(text),
        code: ({ text, lang }) => `<pre tabindex="0"><code>${highlight(text, (lang ?? '').split(/\s/)[0])}</code></pre>\n`,
        heading({ tokens, depth, text }) {
            const id = depth === 2 ? ` id="${escapeHtml(lessonAnchor(text))}"` : '';
            return `<h${depth}${id}>${this.parser.parseInline(tokens)}</h${depth}>\n`;
        },
        table(token) {
            const cells = (row, tag) => row.map((cell) => `<${tag}>${this.parser.parseInline(cell.tokens)}</${tag}>`).join('');
            const body = token.rows.map((row) => `<tr>${cells(row, 'td')}</tr>`).join('');
            return `<div class="table-scroll"><table><thead><tr>${cells(token.header, 'th')}</tr></thead><tbody>${body}</tbody></table></div>\n`;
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

export const renderInline = (text) => marked.parseInline(text ?? '');

/** Разделы урока для оглавления. */
export const sectionsOf = (text) => marked.lexer(text ?? '')
    .filter((token) => token.type === 'heading' && token.depth === 2)
    .map((token) => ({ title: plain(token.text), anchor: lessonAnchor(token.text) }));
