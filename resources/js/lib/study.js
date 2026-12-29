import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { url } from './site';

export const saveFailed = ref(false);

/** Отметки «выучено» и пройденные дни: общие для всех страниц, меняются сразу, до ответа сервера. */
export function useStudy() {
    const page = usePage();
    const study = computed(() => page.props.study);
    const learned = computed(() => new Set(study.value?.learned));
    const answered = computed(() => new Set(study.value?.answered));
    const completedDays = computed(() => new Set(study.value?.completedDays));

    const toggled = (list, item, done) => (done ? [...new Set([...list, item])] : list.filter((i) => i !== item));

    function save(path, method, data, change) {
        saveFailed.value = false;
        router
            .optimistic((props) => ({ study: { ...props.study, ...change(props.study) } }))
            .visit(url(path), {
                method,
                data,
                only: ['study'],
                preserveScroll: true,
                preserveState: true,
                onHttpException: () => { saveFailed.value = true; return false; },
                onNetworkError: () => { saveFailed.value = true; return false; },
            });
    }

    return {
        study,
        learned,
        answered,
        completedDays,
        markQuestion: (key, done) => save(`/study/questions/${key}`, 'put', { done }, (s) => ({ learned: toggled(s.learned, key, done) })),
        markDay: (week, day, done) => save(`/study/days/${week}/${day}`, 'put', { done }, (s) => ({ completedDays: toggled(s.completedDays, `${week}-${day}`, done) })),
        resetQuestions: () => save('/study/questions', 'delete', {}, () => ({ learned: [], answered: [] })),
    };
}
