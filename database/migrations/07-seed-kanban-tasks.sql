WITH demo_project AS (
    SELECT id FROM projects
    WHERE title = 'Odświeżenie strony firmowej'
      AND description = 'Nowa strona główna oraz aktualizacja treści i nawigacji.'
    ORDER BY id
    LIMIT 1
)
INSERT INTO tasks (project_id, stage, title, status, due_date)
SELECT demo_project.id, example.stage, example.title, example.status, CURRENT_DATE + example.days
FROM demo_project
CROSS JOIN (VALUES
    (1, 'Ustalenie celów i zakresu projektu', 'done', -6),
    (1, 'Inwentaryzacja treści do przeniesienia', 'pending', 4),
    (2, 'Zbudowanie sekcji głównej strony', 'active', 3),
    (2, 'Wdrożenie menu mobilnego', 'active', 4),
    (2, 'Podłączenie formularza kontaktowego', 'pending', 6),
    (2, 'Optymalizacja zdjęć na stronie', 'pending', 8),
    (2, 'Przygotowanie wspólnych stylów', 'done', -2),
    (2, 'Konfiguracja środowiska podglądu', 'done', -4)
) AS example(stage, title, status, days)
JOIN project_stages ON project_stages.project_id = demo_project.id AND project_stages.position = example.stage;
