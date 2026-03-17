# Профілювання та оптимізація продуктивності (Lab 8)

## 1. Інструменти профілювання для PHP

- **CPU/час виконання**:
  - `hrtime(true)` / `microtime(true)` для точних замірів на рівні коду.
  - Xdebug profiler (cachegrind) — детальний граф викликів/функцій.
  - Blackfire / Tideways / XHProf — профайлінг у production-like умовах.
- **Пам’ять**:
  - `memory_get_usage(true)`, `memory_get_peak_usage(true)`.
  - In-app логування метрик по запитах.
- **I/O та БД**:
  - Замір часу SQL-запитів (обгортка навколо `$conn->query`).
  - Індекси та аналіз `EXPLAIN` для критичних SELECT.
- **HTTP-рівень**:
  - `ab`, `wrk`, `hey` або простий повторюваний HTTP-бенчмарк (у цьому проєкті — `tools/http_bench.php`).

## 2. Ключові метрики

- **Середній час відповіді** (avg, ms).
- **Перцентилі** (p95, ms) — “хвости” важливі для UX.
- **Використання пам’яті** (MB, peak MB).
- **Кількість SQL-запитів** та **сумарний час SQL**.

## 3. Тестові сценарії / набори даних

У проєкті є генератор тестових даних:

- `tools/seed.php small|medium|large`

Набори:

- **small**: 10 services, 10 news
- **medium**: 200 services, 500 news
- **large**: 2000 services, 5000 news

## 4. Базові інструменти профілювання в проєкті

### Вбудовані метрики запиту

- `lib/perf.php` — збір часу, пам’яті, часу/кількості SQL.
- Вивід у футері при `/?perf=1`.
- Логування метрик у `var/log/perf.log` (jsonl) при `/?perf=1`.

### Керування кешем

- `lib/cache.php` — файловий кеш.
- `cache=0|1` у URL примусово вимикає/вмикає кеш для порівняння baseline vs optimized.

### Dashboard (додатково)

- `public/perf_dashboard.html` — графіки (Chart.js).
- Дані беруться з `actions/perf_log.php`.

## 5. Базове профілювання (baseline)

Сценарій: **large** набір даних, сторінка `index.php`, 50 запитів після 5 прогрівочних.

Команди (в контейнері web):

```bash
php tools/seed.php large
php tools/http_bench.php "http://127.0.0.1:8765/?perf=1&cache=0" 50 5
```

Результат baseline (cache=0):

- avg: **40.879 ms**
- p95: **47.782 ms**

## 6. Виявлені “гарячі точки” (мінімум 3)

1. **Повторні SELECT на кожен HTTP-запит** (settings/services/news) при великій кількості рядків.
2. **Обробка результатів рядок-за-рядком** через `while(fetch_assoc())` — зайві виклики та накладні витрати.
3. **Сортування новин за датою** без індексу — погіршення продуктивності при зростанні таблиці.

## 7. Реалізовані оптимізації

1. **Кешування результатів** (TTL 30s) для `settings`, `services`, `news` у файловому кеші (`lib/cache.php`).
2. **Оптимізація вибірок**:
   - вибираються лише потрібні поля;
   - результати конвертуються одразу в масив (`fetch_all(MYSQLI_ASSOC)`), а в шаблоні — `foreach`.
3. **Індекс для `news(date)`** (init-скрипт `docker/mysql/init/02_indexes.sql`).

## 8. Повторне профілювання після оптимізацій

Команда:

```bash
php tools/http_bench.php "http://127.0.0.1:8765/?perf=1&cache=1" 50 5
```

Результат optimized (cache=1):

- avg: **4.713 ms**
- p95: **6.132 ms**

## 9. Порівняння “до/після” та % покращення

- Baseline avg: 40.879 ms
- Optimized avg: 4.713 ms

Покращення:

\[
\text{improvement} = \frac{40.879 - 4.713}{40.879} \cdot 100\% \approx 88.47\%
\]

## 10. Як відтворити локально (Docker)

```bash
# Запуск
docker compose -p lab up --build -d

# Засів
docker compose -p lab exec -T web php tools/seed.php large

# Baseline (кеш вимкнено)
docker compose -p lab exec -T web php tools/http_bench.php "http://127.0.0.1:8765/?perf=1&cache=0" 50 5

# Optimized (кеш увімкнено)
docker compose -p lab exec -T web php tools/http_bench.php "http://127.0.0.1:8765/?perf=1&cache=1" 50 5

# Dashboard (після кількох відкриттів /?perf=1)
# http://localhost:8765/public/perf_dashboard.html
```
