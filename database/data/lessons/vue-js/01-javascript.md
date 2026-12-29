# JavaScript: event loop, замыкания, промисы

## Event loop

JavaScript выполняет код в одном потоке. Порядок такой: весь синхронный код, затем **все** микрозадачи (`then`, `await`), затем одна обычная задача (`setTimeout`, событие), снова все микрозадачи и так далее.

```js
console.log('1');
setTimeout(() => console.log('timeout'), 0);
Promise.resolve().then(() => console.log('then'));
(async () => {
    console.log('2');
    await null;
    console.log('after await');
})();
console.log('3');
// → 1
// → 2
// → 3
// → then
// → after await
// → timeout
```

Код в `async`-функции до первого `await` выполняется сразу. Долгий цикл заморозит страницу: такую работу делят на части или отдают Web Worker.

## this

```js
const user = {
    name: 'Аня',
    hi() { return this?.name; },
    arrow: () => typeof this,
};
const hi = user.hi;
console.log(user.hi(), hi(), hi.call({ name: 'Боря' })); // → Аня undefined Боря
```

`this` обычной функции зависит от того, **как её вызвали**. У стрелочной своего `this` нет, она берёт внешний. Потеря `this` случается, когда метод передают как обработчик.

| Вызов | `this` |
| --- | --- |
| `user.hi()` | объект перед точкой |
| `hi()` | `undefined` в строгом режиме, иначе `window` |
| `new User()` | новый объект |
| `hi.call(ctx)`, `apply`, `bind` | то, что передали |
| обработчик события, обычная функция | элемент страницы |

Поэтому стрелочная удобна как колбэк внутри метода, но не годится как сам метод и как конструктор.

## Замыкание и var

```js
const a = [], b = [];
for (var i = 0; i < 3; i++) a.push(() => i);
for (let j = 0; j < 3; j++) b.push(() => j);
console.log(a.map((f) => f()), b.map((f) => f())); // → [ 3, 3, 3 ] [ 0, 1, 2 ]
```

`var` один на всю функцию, `let` создаёт новую переменную на каждом шаге.

**Замыкание** — функция вместе с переменными места, где её создали. Они живут, пока жива функция:

```js
function counter() {
    let count = 0;
    return () => ++count;
}
const next = counter();
next();
console.log(next(), counter()()); // → 2 1
```

На этом стоят `debounce`, приватные данные, обработчики событий. Обратная сторона: функция может удерживать в памяти большой объект, который давно не нужен.

**`var`, `let`, `const`.** `var` виден во всей функции и до своей строки равен `undefined`. `let` и `const` видны только в блоке, а обращение до объявления бросит `ReferenceError`. `const` запрещает **переприсвоить** переменную, но не менять содержимое: `const a = []; a.push(1)` сработает. Правило: `const` всегда, `let` когда меняете, `var` никогда.

## Сравнение и копии

```js
console.log([] == false, null == undefined, NaN === NaN); // → true true false
const original = { tags: ['a'] };
const shallow = { ...original };
const deep = structuredClone(original);
original.tags.push('b');
console.log(shallow.tags.length, deep.tags.length); // → 2 1
```

Spread копирует только верхний уровень.

## Промисы

- `await` по очереди — медленно, если запросы независимы. Нужен `Promise.all`.
- `Promise.all` падает при первой ошибке, `allSettled` ждёт всех.
- `fetch` **не бросает** ошибку на 404 и 500: проверяйте `response.ok`.
- `forEach` не ждёт `await` внутри. Берите `for...of` или `Promise.all(items.map(...))`.

**Промис** — обещание результата. Он либо ждёт, либо выполнен, либо отклонён, и состояние меняется один раз. `async`-функция всегда возвращает промис, `await` ждёт его, а отклонение превращает в исключение. Поэтому ошибки ловят обычным `try/catch`:

```js
async function load(url) {
    const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return response.json();
}
```

Ещё два способа объединить промисы: `Promise.race` — первый завершившийся, даже с ошибкой; `Promise.any` — первый **успешный**.

## Проверь себя

1. В каком порядке выполнится `setTimeout(0)`, `queueMicrotask`, `console.log`?
2. Чем `null` отличается от `undefined`, а `??` от `||`?
3. Напишите `debounce` по памяти.

## Источники

- [Модель выполнения](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Execution_model)
- [Промисы](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Using_promises)
- [Замыкания](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Guide/Closures)
