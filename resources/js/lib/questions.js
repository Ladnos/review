// Общие подписи и тексты для вопросов и заданий.
export const TYPES = {
    theory: 'Вопрос',
    code: 'Задача на код',
    review: 'Поиск ошибок',
    design: 'Проектирование',
};

export const titleOf = (question) => question.title ?? question.question;

/** Привязка «php/01-modern#Строгие типы»: урок и заголовок раздела. */
export function lessonRef(question) {
    if (!question.lesson) return null;
    const [slug, ...heading] = question.lesson.split('#');
    return { slug, heading: heading.join('#') };
}

export const LEVELS = { junior: 'Junior', middle: 'Middle', senior: 'Senior' };

export function plural(count, one, few, many) {
    const tens = count % 100;
    const units = count % 10;
    if (tens > 10 && tens < 20) return `${count} ${many}`;
    if (units === 1) return `${count} ${one}`;
    return `${count} ${units > 1 && units < 5 ? few : many}`;
}

export const duration = (minutes) => (minutes < 120 ? `${minutes} мин` : `${minutes / 60} ч`);

const RUBRIC = { critical: 'обязательно', middle: 'для middle', plus: 'плюс' };

export const rubricLabel = (level) => RUBRIC[level];

const EXAMINER = 'Ты интервьюер, проверяешь мою подготовку до уровня middle. Говори по-русски. Не показывай ключ, пока я не отвечу. '
    + 'После ответа скажи, что верно, что я упустил и как сказать это на собеседовании, и поставь оценку от 1 до 5, где 4 — уровень middle. '
    + 'Если ключ кажется тебе неверным, скажи об этом прямо.';

function withKey(question) {
    const rubric = question.rubric?.map((point) => `- (${rubricLabel(point.level)}) ${point.text}`).join('\n');
    return [
        `ВОПРОС: ${question.title ? `${question.title}\n` : ''}${question.question}`,
        `КЛЮЧ (не показывай сразу): ${question.answer}`,
        rubric && `КРИТЕРИИ:\n${rubric}`,
    ].filter(Boolean).join('\n\n');
}

/** Текст для обычного AI-чата (ChatGPT, Claude, Gemini): работает и без тренажёра на компьютере, например с телефона. */
export function promptFor(questions) {
    const intro = questions.length > 1 ? `${EXAMINER}\n\nЗадавай вопросы по одному и жди ответа.` : EXAMINER;
    return [intro, ...questions.map(withKey)].join('\n\n---\n\n');
}

export const TRAINER_PROMPT = 'Проведи со мной занятие через тренажёр (MCP-сервер trainer): начни с get_today, '
    + 'задавай вопросы по одному, проверяй ответы и сохраняй оценки.';
