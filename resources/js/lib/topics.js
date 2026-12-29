/** Полки каталога: у каждой свой цвет обложки. Новая тема, которой здесь нет, попадёт на последнюю. */
export const SHELVES = [
    { name: 'PHP и фреймворки', color: 'green', topics: ['php', 'oop', 'patterns', 'laravel', 'symfony', 'yii'] },
    { name: 'Собеседование', color: 'red', topics: ['bug-hunt', 'interview', 'terms', 'algorithms', 'ai-agents'] },
    { name: 'Данные и очереди', color: 'blue', topics: ['db', 'rabbitmq', 'websockets'] },
    { name: 'Архитектура и качество', color: 'slate', topics: ['architecture', 'testing', 'devops'] },
    { name: 'Веб и фронтенд', color: 'violet', topics: ['http', 'security', 'vue-js', 'react-node'] },
    { name: 'Go', color: 'teal', topics: ['go', 'go-web'] },
    { name: 'Python', color: 'ochre', topics: ['python', 'python-web'] },
    { name: 'Другое', color: 'slate', topics: [] },
];

const shelfOf = (slug) => SHELVES.find((shelf) => shelf.topics.includes(slug)) ?? SHELVES.at(-1);

export const coverColor = (slug) => shelfOf(slug).color;

export const onShelves = (topics) => SHELVES
    .map((shelf) => ({
        ...shelf,
        topics: topics
            .filter((topic) => shelfOf(topic.slug) === shelf)
            .sort((a, b) => shelf.topics.indexOf(a.slug) - shelf.topics.indexOf(b.slug)),
    }))
    .filter((shelf) => shelf.topics.length);
