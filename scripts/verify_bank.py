#!/usr/bin/env python3
"""Проверяет, что материалы тренажёра не врут.

1. Эталонное решение каждой задачи проходит свои тесты, а заготовка их не проходит.
2. Примеры кода с пометкой «→» в ответах и уроках действительно печатают указанное.

Нужны: php, go, node, python с pytest, psql и PostgreSQL (адрес — стандартные переменные PGHOST, PGPORT, PGUSER).
Запуск: python3 scripts/verify_bank.py [tasks|snippets]
"""

import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import uuid
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
TASKS = ROOT / "database/data/tasks"
LESSONS = ROOT / "database/data/lessons"
TESTS = {".py": "test_solution.py", ".go": "solution_test.go", ".php": "SolutionTest.php", ".mjs": "solution.test.mjs"}
GO_IMPORTS = {
    "atomic": "sync/atomic", "http": "net/http", "json": "encoding/json", "rand": "math/rand/v2", "utf8": "unicode/utf8",
    **{name: name for name in ("bytes", "cmp", "context", "errors", "fmt", "io", "log", "maps", "os", "runtime", "slices", "sort", "strconv", "strings", "sync", "time")},
}
GO_MOD = "module task\n\ngo 1.25\n"


def run(command, cwd, **kwargs):
    return subprocess.run(command, cwd=cwd, capture_output=True, text=True, timeout=240, **kwargs)


def test_command(extension):
    return {
        ".py": [sys.executable, "-m", "pytest", "-q", "-p", "no:cacheprovider", "test_solution.py"],
        ".go": ["go", "test", "-race", "-vet=all", "-timeout=60s", "."],
        ".php": [str(ROOT / "vendor/bin/phpunit"), "--no-configuration", "SolutionTest.php"],
        ".mjs": ["node", "--test", "solution.test.mjs"],
    }[extension]


def check_code_task(directory, extension):
    """Возвращает список ошибок для задачи с автотестами."""
    errors = []
    for source, should_pass in (("solution", True), ("starter", False)):
        with tempfile.TemporaryDirectory() as tmp:
            shutil.copy(directory / f"{source}{extension}", f"{tmp}/solution{extension}")
            shutil.copy(directory / TESTS[extension], tmp)
            if extension == ".go":
                Path(tmp, "go.mod").write_text(GO_MOD)
            result = run(test_command(extension), tmp)
            if (result.returncode == 0) != should_pass:
                errors.append(f"{source}: {'тесты упали' if should_pass else 'тесты прошли без решения'}\n{(result.stdout + result.stderr)[-2000:]}")
    return errors


def run_sql(sql, *options):
    """Выполняет запрос на учебной схеме в отдельной временной базе, поэтому проверки не мешают друг другу."""
    database = f"verify_{uuid.uuid4().hex}"
    psql = ["psql", "-X", "-q", "-v", "ON_ERROR_STOP=1"]
    created = run([*psql, "-d", "postgres", "-c", f"CREATE DATABASE {database} TEMPLATE template0 ENCODING 'UTF8'"], ROOT)
    if created.returncode:
        return created
    try:
        return run([*psql, "-d", database, "--csv", *options, "-f", str(TASKS / "db/schema.sql"), "-f", "-"], ROOT, input=sql)
    finally:
        run([*psql, "-d", "postgres", "-c", f"DROP DATABASE {database}"], ROOT)


def check_sql_task(directory):
    result = run_sql((directory / "solution.sql").read_text())
    expected = (directory / "expected.csv").read_text()
    if result.returncode or result.stdout != expected:
        return [f"получено:\n{result.stdout}{result.stderr}\nожидалось:\n{expected}"]
    return []


def go_program(code):
    """Собирает из фрагмента программу: объявления выносит наверх, остальное кладёт в main."""
    if "package main" in code:
        return code
    declarations, body, lines = [], [], code.split("\n")
    index = 0
    while index < len(lines):
        line = lines[index]
        target = declarations if re.match(r"(func [\w(]|type |var |const |import )", line) else body
        target.append(line)
        if target is declarations and re.search(r"[({]\s*(//.*)?$", line):
            while index + 1 < len(lines) and not re.match(r"[)}]", lines[index]):
                index += 1
                target.append(lines[index])
        index += 1
    has_main = any(re.match(r"func main\(", line) for line in declarations)
    imports = [f'import "{path}"' for name, path in GO_IMPORTS.items() if re.search(rf"\b{name}\.[A-Z]", code)]
    main = [] if has_main else ["func main() {", *body, "}"]
    return "\n".join(["package main", *imports, *declarations, *main])


def check_snippet(language, code):
    expected = [m.group(1).rstrip() for m in re.finditer(r"(?:#|//|--) → ?(.*)", code)]
    with tempfile.TemporaryDirectory() as tmp:
        if language == "python":
            Path(tmp, "snippet.py").write_text(code)
            result = run([sys.executable, "snippet.py"], tmp)
        elif language == "go":
            Path(tmp, "go.mod").write_text(GO_MOD)
            Path(tmp, "main.go").write_text(go_program(code))
            result = run(["go", "run", "."], tmp)
        elif language == "php":
            Path(tmp, "snippet.php").write_text(code if code.startswith("<?php") else "<?php\n" + code)
            result = run(["php", "snippet.php"], tmp)
        elif language == "sql":
            result = run_sql(code, "--tuples-only")
        else:
            Path(tmp, "snippet.mjs").write_text(code)
            result = run(["node", "snippet.mjs"], tmp)
    actual = [line.rstrip() for line in result.stdout.rstrip("\n").split("\n")]
    if result.returncode or actual != expected:
        return [f"получено {actual}\nожидалось {expected}\n{result.stderr[-1500:]}"]
    return []


def collect_snippets():
    questions = run(["php", "-r", """
        foreach (glob('database/data/questions/*.php') as $file) {
            foreach ((require $file)['questions'] as $item) { $all[] = [basename($file).': '.$item['q'], $item['a']]; }
        }
        echo json_encode($all, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    """], ROOT)
    texts = json.loads(questions.stdout)
    texts += [[str(path.relative_to(LESSONS)), path.read_text()] for path in sorted(LESSONS.rglob("*.md"))]
    for name, text in texts:
        for language, code in re.findall(r"```(python|go|php|js|javascript|sql)\n(.*?)```", text, re.S):
            if re.search(r"(#|//|--) →", code):
                yield f"пример, {name}", check_snippet, (language, code)


def collect_tasks():
    for file in sorted(TASKS.rglob("task.php")):
        directory, name = file.parent, f"задача {file.parent.relative_to(TASKS)}"
        if (directory / "expected.csv").exists():
            yield name, check_sql_task, (directory,)
        for extension, test in TESTS.items():
            if (directory / test).exists():
                yield name, check_code_task, (directory, extension)


def main():
    what = sys.argv[1:] or ["tasks", "snippets"]
    jobs = [*(collect_tasks() if "tasks" in what else []), *(collect_snippets() if "snippets" in what else [])]
    with ThreadPoolExecutor(max_workers=os.cpu_count()) as pool:
        results = list(pool.map(lambda job: (job[0], job[1](*job[2])), jobs))
    failed = [(name, errors) for name, errors in results if errors]
    for name, errors in failed:
        print(f"✗ {name}\n" + "\n".join(errors) + "\n")
    print(f"Проверено: {len(results)}, ошибок: {len(failed)}")
    sys.exit(bool(failed))


if __name__ == "__main__":
    main()
