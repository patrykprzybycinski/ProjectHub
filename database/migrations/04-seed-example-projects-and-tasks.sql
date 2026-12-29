WITH example_projects AS (
    INSERT INTO projects (title, description, status)
    VALUES
        ('Odświeżenie strony firmowej', 'Nowa strona główna oraz aktualizacja treści i nawigacji.', 'active'),
        ('Portal zgłoszeń wewnętrznych', 'Formularz zgłoszeń i panel do śledzenia ich realizacji.', 'planned'),
        ('Raporty sprzedażowe', 'Zestawienie wyników i eksport raportów miesięcznych.', 'completed')
    RETURNING id, title
)
INSERT INTO tasks (project_id, title, status, due_date)
SELECT example_projects.id, example_tasks.title, example_tasks.status, CURRENT_DATE + example_tasks.days
FROM example_projects
JOIN (VALUES
    ('Odświeżenie strony firmowej', 'Przygotowanie makiet', 'active', 2),
    ('Odświeżenie strony firmowej', 'Aktualizacja treści', 'pending', 5),
    ('Odświeżenie strony firmowej', 'Przegląd nawigacji', 'done', -1),
    ('Portal zgłoszeń wewnętrznych', 'Rozpisanie wymagań', 'active', 3),
    ('Portal zgłoszeń wewnętrznych', 'Projekt formularza zgłoszeń', 'pending', 8),
    ('Raporty sprzedażowe', 'Eksport raportu do CSV', 'done', -5),
    ('Raporty sprzedażowe', 'Testy końcowe', 'done', -2)
) AS example_tasks (project_title, title, status, days)
    ON example_tasks.project_title = example_projects.title;
