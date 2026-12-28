# React для того, кто знает Vue

React спрашивают и на вакансиях, где пишут на Vue. Достаточно уметь читать его код и объяснять отличия.

| Vue 3 | React |
| --- | --- |
| `setup()` выполняется один раз | Функция компонента выполняется при **каждом** обновлении |
| `ref`, `reactive` | `useState` |
| `computed` | Обычное вычисление или `useMemo` |
| `watch`, `onMounted` | `useEffect` |
| `props` и `emit` | `props`, в том числе функции |
| Слоты | `children` |
| Pinia | Zustand, Redux Toolkit |
| Nuxt | Next.js |

## Компонент

```jsx
function TaskList({ projectId }) {
    const [tasks, setTasks] = useState([]);
    const [status, setStatus] = useState('loading');

    useEffect(() => {
        const controller = new AbortController();
        setStatus('loading');
        fetch(`/api/projects/${projectId}/tasks`, { signal: controller.signal })
            .then((response) => {
                if (!response.ok) throw new Error(response.status);
                return response.json();
            })
            .then((data) => { setTasks(data); setStatus('ready'); })
            .catch((error) => { if (error.name !== 'AbortError') setStatus('error'); });

        return () => controller.abort();
    }, [projectId]);

    if (status === 'loading') return <p>Загрузка…</p>;
    if (status === 'error') return <p>Не удалось загрузить</p>;

    return <ul>{tasks.map((task) => <li key={task.id}>{task.title}</li>)}</ul>;
}
```

Функция, которую вернул `useEffect`, выполняется перед следующим запуском и при удалении компонента. Здесь она отменяет старый запрос, чтобы он не перезаписал новый.

## Состояние неизменяемо

React сравнивает старое и новое значение через `Object.is`. Поэтому `tasks.push(task); setTasks(tasks)` экран не обновит: массив тот же. Нужно `setTasks([...tasks, task])`.

Состояние внутри одного выполнения компонента — снимок:

```jsx
setCount(count + 1);
setCount(count + 1);            // прибавится 1, а не 2
setCount((value) => value + 1); // берёт свежее значение
```

## Правила хуков

- Вызывайте хуки только на верхнем уровне компонента или своего хука: React различает их **по порядку вызова**.
- В зависимостях `useEffect` должно быть всё, что он читает. Забытая зависимость — это старое значение внутри эффекта.
- `useEffect` нужен для связи с внешним миром. То, что можно вычислить из `props` и состояния, вычисляйте прямо при рендере.

## Лишние рендеры

Обновление родителя заново вызывает и дочерние компоненты. `React.memo` пропускает рендер, если `props` не изменились. Новая функция или объект в `props` это сводит на нет, поэтому рядом стоят `useCallback` и `useMemo`. React Compiler расставляет такую оптимизацию сам. Во Vue зависимости отслеживаются точно, и ручная оптимизация нужна редко.

## Проверь себя

1. Почему после `items.push(x); setItems(items)` экран не меняется?
2. Почему хук нельзя вызвать внутри `if`?
3. Чем рендер в React отличается от обновления во Vue?

## Источники

- [Состояние как снимок](https://react.dev/learn/state-as-a-snapshot)
- [Синхронизация с эффектами](https://react.dev/learn/synchronizing-with-effects)
- [Правила хуков](https://react.dev/reference/rules/rules-of-hooks)
- [React Compiler](https://react.dev/learn/react-compiler)
