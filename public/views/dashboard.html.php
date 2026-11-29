<main class="workspace-main">
    <header class="workspace-heading">
        <h1>Panel główny</h1>
    </header>

    <dl class="workspace-stats workspace-stats--dashboard">
        <div class="workspace-card workspace-stat">
            <dt>Aktywne projekty <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#folder"/></svg></span></dt>
            <dd><strong><?= $activeProjects ?></strong> <a href="/projects">Zobacz projekty</a></dd>
        </div>
        <div class="workspace-card workspace-stat">
            <dt>Zadania w toku <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#checklist"/></svg></span></dt>
            <dd><strong><?= $activeTasks ?></strong> <a href="/tasks">Moje zadania</a></dd>
        </div>
        <div class="workspace-card workspace-stat">
            <dt>Czas w tygodniu <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#clock"/></svg></span></dt>
            <dd><strong>24 h</strong> <a href="/time">Dane przykładowe</a></dd>
        </div>
    </dl>

    <section class="workspace-section" aria-labelledby="announcements">
        <h2 id="announcements">Ogłoszenia firmowe</h2>
        <ul class="workspace-card workspace-list">
            <li class="workspace-row">
                <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#megaphone"/></svg></span>
                <div><strong>Nowa wersja systemu</strong><small>Wdrożenie w piątek o 20:00</small></div>
                <span class="workspace-badge">Release</span>
            </li>
            <li class="workspace-row">
                <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#tool"/></svg></span>
                <div><strong>Przerwa techniczna</strong><small>Planowana na niedzielę</small></div>
                <span class="workspace-badge">Infra</span>
            </li>
        </ul>
    </section>
</main>
