import { marked } from 'marked';

marked.setOptions({ gfm: true, breaks: false });

// Ответы пишутся только владельцем сайта в файлах сидера, поэтому HTML из markdown доверенный.
export const renderMarkdown = (text) => marked.parse(text ?? '');
