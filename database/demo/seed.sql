DO $demo$
DECLARE
    admin_id BIGINT;
    manager_id BIGINT;
    member_id BIGINT;
    demo_project_id BIGINT;
    demo_task_id BIGINT;
    today DATE := (CURRENT_TIMESTAMP AT TIME ZONE 'Europe/Warsaw')::date;
BEGIN
    IF EXISTS (SELECT 1 FROM users WHERE email IN ('admin@projecthub.example', 'kierownik@projecthub.example', 'zespol@projecthub.example'))
        OR EXISTS (SELECT 1 FROM projects WHERE code = 99001) THEN
        RAISE EXCEPTION 'Dane demo już istnieją lub ich identyfikatory są zajęte. Użyj osobnej pustej bazy po migracjach.';
    END IF;

    INSERT INTO users (email, password_hash, display_name, role)
    VALUES ('admin@projecthub.example', '$2y$12$RH.1Kvny6Jt6ooh9SiQPTuTsS99wj8dt6oVcCxPSDhAoWO1YEpj6u', 'Anna Nowak', 'ADMIN')
    RETURNING id INTO admin_id;

    INSERT INTO users (email, password_hash, display_name)
    VALUES ('kierownik@projecthub.example', '$2y$12$pFCK51Tbp6y4BFdxI3CjHOeVU.RIRPm289VHssoomsnDLUzdH3Yd2', 'Michał Kowalski')
    RETURNING id INTO manager_id;

    INSERT INTO users (email, password_hash, display_name)
    VALUES ('zespol@projecthub.example', '$2y$12$ZggrJ6OjLlKaoi20lgI32umH6S1QppT.un0DbJuukP/LFAdVbmydK', 'Ola Zielińska')
    RETURNING id INTO member_id;

    INSERT INTO projects (code, title, description, status, start_date, due_date, manager_id, client, priority)
    VALUES (99001, 'Portal zgłoszeń dla biblioteki', 'Jedno miejsce do przyjmowania zgłoszeń, ustalania priorytetów i informowania czytelników o postępie.', 'active', today - 10, today + 20, manager_id, 'Biblioteka Nad Rzeką', 'high')
    RETURNING id INTO demo_project_id;

    INSERT INTO project_members (project_id, user_id)
    VALUES (demo_project_id, manager_id), (demo_project_id, member_id);

    INSERT INTO project_stages (project_id, position, name, due_date)
    VALUES (demo_project_id, 1, 'Planowanie', today - 3),
           (demo_project_id, 2, 'Realizacja', today + 6),
           (demo_project_id, 3, 'Weryfikacja', today + 10),
           (demo_project_id, 4, 'Wdrożenie', today + 15),
           (demo_project_id, 5, 'Odbiór', today + 20);

    INSERT INTO tasks (project_id, stage, title, status, start_date, due_date, description, estimate_hours, priority)
    VALUES (demo_project_id, 2, 'Formularz zgłoszenia', 'active', today - 2, today, 'Przygotuj formularz z wyborem tematu, opisem i potwierdzeniem wysłania.', 6, 'high')
    RETURNING id INTO demo_task_id;

    INSERT INTO task_assignees (task_id, project_id, user_id)
    VALUES (demo_task_id, demo_project_id, member_id), (demo_task_id, demo_project_id, manager_id);

    INSERT INTO tasks (project_id, stage, title, status, start_date, due_date, description, estimate_hours, priority)
    VALUES (demo_project_id, 1, 'Ustalenie zakresu portalu', 'done', today - 9, today - 3, 'Uzgodniono zakres zgłoszeń i osoby odpowiedzialne.', 3, 'normal'),
           (demo_project_id, 2, 'Wiadomość po przyjęciu zgłoszenia', 'pending', today, today + 2, 'Przygotuj treść potwierdzenia dla czytelnika.', 2, 'normal'),
           (demo_project_id, 2, 'Opis kategorii zgłoszeń', 'review', today - 3, today + 1, 'Sprawdź, czy nazwy kategorii są zrozumiałe.', 2, 'normal'),
           (demo_project_id, 2, 'Import listy placówek', 'blocked', today - 3, today + 3, 'Czekamy na aktualny wykaz placówek.', 4, 'low'),
           (demo_project_id, 2, 'Układ strony zgłoszeń', 'done', today - 5, today - 1, 'Zatwierdzono układ strony na desktop i telefon.', 3, 'normal');

    INSERT INTO time_entries (user_id, worked_on, minutes, description, task_id)
    VALUES (member_id, today - 1, 90, 'Przygotowanie pól formularza', demo_task_id),
           (member_id, today, 45, 'Walidacja i komunikaty błędów', demo_task_id),
           (manager_id, today, 30, 'Przegląd formularza', demo_task_id);

    INSERT INTO announcements (author_id, title, message)
    VALUES (admin_id, 'Przegląd portalu biblioteki', 'W tym tygodniu sprawdzamy formularz zgłoszenia oraz wiadomość wysyłaną po jego przyjęciu.'),
           (manager_id, 'Aktualizacja harmonogramu', 'Termin weryfikacji jest widoczny w szczegółach projektu.');
END;
$demo$;
