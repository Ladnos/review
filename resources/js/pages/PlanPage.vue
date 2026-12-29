<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppIcon from '../components/AppIcon.vue';
import MarkBox from '../components/MarkBox.vue';
import { dayUrl, lessonUrl, questionUrl } from '../lib/site';
import { useStudy } from '../lib/study';

const props = defineProps({ weeks: Array });
const { completedDays, learned, markDay } = useStudy();

const isDone = (week, day) => completedDays.value.has(`${week.number}-${day.day}`);
const doneIn = (week) => week.days.filter((day) => isDone(week, day)).length;
const currentWeek = () => props.weeks.find((week) => doneIn(week) < week.days.length) ?? props.weeks.at(-1);

const selected = ref(currentWeek().number);
const week = computed(() => props.weeks[selected.value - 1]);
const totalDays = computed(() => props.weeks.reduce((sum, w) => sum + w.days.length, 0));
const entryUrl = (entry) => (entry.kind === 'lesson' ? lessonUrl(entry.slug) : questionUrl(`task:${entry.slug}`));
</script>

<template>
    <Head title="План" />
    <div class="page py-8 sm:py-10">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-2">
            <h1 class="page-title">План на {{ weeks.length }} недель</h1>
            <p class="text-muted tabular-nums">Пройдено {{ completedDays.size }} из {{ totalDays }} дней</p>
        </div>
        <p class="mt-3 max-w-[70ch] text-muted">Шесть дней в неделю по 5 часов. Пропустили день — продолжайте с того же места, план не привязан к датам.</p>

        <div class="mt-7 gap-8 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
            <div class="-mx-4 flex gap-1 overflow-x-auto px-4 pb-3 lg:mx-0 lg:block lg:px-0" role="group" aria-label="Недели">
                <button
                    v-for="w in weeks"
                    :key="w.number"
                    type="button"
                    class="flex min-h-11 shrink-0 items-center gap-3 rounded-md px-3 py-2 text-left text-[15px] leading-snug lg:w-full"
                    :class="w.number === selected ? 'bg-accent font-semibold text-on-accent' : 'hover:bg-sheet'"
                    :aria-pressed="w.number === selected"
                    :aria-label="`Неделя ${w.number}. ${w.title}`"
                    @click="selected = w.number"
                >
                    <span class="w-5 text-center tabular-nums lg:text-right">{{ w.number }}</span>
                    <span class="hidden flex-1 lg:block">{{ w.title }}</span>
                    <AppIcon v-if="doneIn(w) === w.days.length" name="check" class="size-4 shrink-0 [stroke-width:3]" />
                </button>
            </div>

            <section :aria-label="`Неделя ${week.number}`">
                <h2 class="text-2xl font-bold tracking-tight"><span class="lg:hidden">Неделя {{ week.number }}. </span>{{ week.title }}</h2>
                <dl class="mt-3 grid gap-x-8 gap-y-2 text-[15px] md:grid-cols-3">
                    <div><dt class="font-semibold">Цель</dt><dd class="text-muted">{{ week.goal }}</dd></div>
                    <div><dt class="font-semibold">Проект</dt><dd class="text-muted">{{ week.project }}</dd></div>
                    <div><dt class="font-semibold">Сверх плана</dt><dd class="text-muted">{{ week.extra }}</dd></div>
                </dl>

                <!-- Разворот дневника: три дня слева, три справа -->
                <ol class="diary sheet mt-6 grid md:grid-flow-col md:grid-cols-2 md:grid-rows-3">
                    <li v-for="day in week.days" :key="day.day" class="diary-day flex gap-4 p-5" :class="isDone(week, day) && 'bg-accent-soft/60'">
                        <span class="w-6 shrink-0 text-3xl leading-7 font-extrabold tabular-nums" :class="isDone(week, day) ? 'text-accent' : 'text-line-strong'">{{ day.day }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg leading-7 font-bold"><Link :href="dayUrl(week.number, day.day)" class="hover:text-pen hover:underline hover:underline-offset-4">{{ day.title }}</Link></h3>
                            <ul class="mt-2 divide-y divide-line text-[15px]">
                                <li v-for="entry in day.entries" :key="entry.slug" class="flex gap-2 py-1.5">
                                    <AppIcon v-if="entry.kind === 'lesson'" name="lesson" class="mt-0.5 size-4.5 shrink-0 text-accent" />
                                    <Link :href="entryUrl(entry)" class="min-w-0 leading-snug hover:text-pen hover:underline" :class="learned.has(`task:${entry.slug}`) && 'text-muted line-through'">{{ entry.title }}</Link>
                                </li>
                            </ul>
                        </div>
                        <MarkBox :checked="isDone(week, day)" :label="`Неделя ${week.number}, день ${day.day} пройден`" @change="markDay(week.number, day.day, $event)" />
                    </li>
                </ol>
            </section>
        </div>
    </div>
</template>

<style scoped>
.diary-day { border-top: 1px solid var(--line); }
.diary-day:first-child { border-top: 0; }
@media (width >= 48rem) {
    .diary-day:nth-child(3n + 1) { border-top: 0; }
    .diary-day:nth-child(n + 4) { border-left: 3px double var(--line-strong); }
}
</style>
