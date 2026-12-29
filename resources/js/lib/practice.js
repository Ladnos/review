import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { questionUrl, url } from './site';

const STORAGE_KEY = 'prep:practice';

/** Тренировка: перемешанная очередь ключей. Живёт в этой вкладке и переживает перезагрузку. */
export const practice = ref(readSaved());

function readSaved() {
    try {
        return JSON.parse(sessionStorage.getItem(STORAGE_KEY));
    } catch {
        return null;
    }
}

function save(value) {
    practice.value = value;
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(value));
}

function shuffle(list) {
    const result = [...list];
    for (let i = result.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [result[i], result[j]] = [result[j], result[i]];
    }
    return result;
}

export function startPractice(keys) {
    const queue = shuffle(keys);
    save({ queue, index: 0, known: 0, repeat: 0 });
    router.visit(questionUrl(queue[0]));
}

/** result: known, repeat или null, если вопрос пропущен. */
export function nextInPractice(result) {
    const { queue, index } = practice.value;
    save({ ...practice.value, index: index + 1, ...(result && { [result]: practice.value[result] + 1 }) });
    router.visit(index + 1 < queue.length ? questionUrl(queue[index + 1]) : url('/questions'));
}

export function stopPractice() {
    save(null);
}
