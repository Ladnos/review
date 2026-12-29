<?php

return [
    'title' => 'Код-ревью: поиск на React',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 20,
    'source' => 'https://react.dev/learn/you-might-not-need-an-effect',
    'lesson' => 'react-node/01-react#Правила хуков',
    'q' => <<<'MD'
```jsx
function Search({ filters }) {
    const [query, setQuery] = useState('');
    const [items, setItems] = useState([]);
    const [count, setCount] = useState(0);

    useEffect(() => {
        fetch('/api/search?q=' + query)
            .then((r) => r.json())
            .then((data) => setItems(data));
    }, [query, { ...filters }]);

    useEffect(() => {
        setCount(items.length);
    }, [items]);

    function remove(index) {
        items.splice(index, 1);
        setItems(items);
    }

    return (
        <>
            <input value={query} onChange={(e) => setQuery(e.target.value)} />
            <p>Найдено: {count}</p>
            {items.map((item, index) => (
                <div key={index}>
                    <span dangerouslySetInnerHTML={{ __html: item.title }} />
                    <button onClick={() => remove(index)}>Удалить</button>
                </div>
            ))}
        </>
    );
}
```
MD,
    'hints' => ['Чему равно `{ ...filters } === { ...filters }`?', 'Почему кнопка «Удалить» не обновляет экран?', 'Что будет, если ответ на `ab` придёт позже ответа на `abc`?'],
    'rubric' => [
        ['critical', 'Новый объект в зависимостях: запрос после каждого рендера, то есть бесконечный цикл'],
        ['critical', 'Изменение массива на месте: экран не обновится'],
        ['critical', 'Гонка ответов: `AbortController` в функции очистки'],
        ['critical', 'XSS через `dangerouslySetInnerHTML`'],
        ['middle', '`count` вычисляется из `items`, состояние и эффект не нужны'],
        ['middle', '`key={index}` ломается при удалении'],
        ['middle', 'Нет задержки ввода, состояний загрузки и ошибки, `encodeURIComponent`'],
    ],
    'a' => <<<'MD'
- `{ ...filters }` — каждый раз новый объект, а React сравнивает через `Object.is`. Эффект запускается после каждого рендера, меняет состояние, вызывает новый рендер — и так по кругу. В зависимости кладут простые значения: `filters.city`, `filters.type`. Сами фильтры, кстати, в запрос не попали.
- `setItems((current) => current.filter((item) => item.id !== id))`.
- `const count = items.length;` прямо в теле компонента.
- `key={item.id}`.
- `<span>{item.title}</span>` экранируется сам.
MD,
];
