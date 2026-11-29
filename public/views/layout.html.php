<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= htmlspecialchars($pageTitle ?? 'Aplikacja', ENT_QUOTES, 'UTF-8') ?>
    </title>

    <script>
        (() => {
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
            let theme = systemTheme.matches ? 'dark' : 'light';

            try {
                if (localStorage.getItem('workspace-sidebar') === 'collapsed') {
                    document.documentElement.dataset.sidebar = 'collapsed';
                }
                const savedTheme = localStorage.getItem('theme');
                if (savedTheme === 'light' || savedTheme === 'dark') {
                    theme = savedTheme;
                }
            } catch {
                // The system preference still works when storage is unavailable.
            }

            document.documentElement.dataset.theme = theme;
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css">
    <?php if (isset($workspaceSection)): ?>
        <?php $workspaceCssVersion = substr(hash_file('sha256', dirname(__DIR__) . '/css/workspace.css'), 0, 12); ?>
        <link rel="stylesheet" href="/css/workspace.css?v=<?= $workspaceCssVersion ?>">
        <script src="/js/workspace-sidebar.js" defer></script>
        <?php if ($workspaceSection === '/tasks'): ?>
            <script src="/js/task-filters.js" defer></script>
        <?php endif; ?>
    <?php endif; ?>
    <?php foreach ($stylesheets ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <script src="/js/theme.js" defer></script>
</head>
<body<?= isset($workspaceSection) ? ' class="workspace"' : '' ?>>
    <?php if (isset($workspaceSection)): ?>
        <?php
        $navigation = [
            '/dashboard' => ['Panel główny', 'grid'],
            '/projects' => ['Projekty', 'folder'],
            '/time' => ['Mój czas', 'clock'],
            '/tasks' => ['Moje zadania', 'check-circle'],
        ];
        [$sectionLabel, $sectionIcon] = $navigation[$workspaceSection];
        ?>
        <aside class="workspace-sidebar">
            <a class="workspace-skip" href="#workspace-content">Przejdź do treści</a>
            <a class="workspace-brand" href="/dashboard" aria-label="ProjectHub" title="ProjectHub">
                <span class="workspace-brand-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#grid"/></svg></span>
                <span class="workspace-sidebar-label">ProjectHub</span>
            </a>
            <nav id="workspace-navigation" aria-label="Obszar roboczy">
                <?php foreach ($navigation as $path => [$label, $icon]): ?>
                    <a href="<?= $path ?>" title="<?= $label ?>" aria-label="<?= $label ?>"<?= $workspaceSection === $path ? ' aria-current="page"' : '' ?>>
                        <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#<?= $icon ?>"/></svg>
                        <span class="workspace-sidebar-label"><?= $label ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <button class="workspace-sidebar-toggle" type="button" aria-controls="workspace-navigation" aria-expanded="true" aria-label="Zwiń pasek boczny" title="Zwiń pasek boczny" hidden>
                <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#chevron"/></svg>
                <span class="workspace-sidebar-label">Zwiń pasek</span>
            </button>
        </aside>
        <div class="workspace-body">
            <header class="workspace-topbar">
                <div class="workspace-breadcrumb">
                    <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#<?= $sectionIcon ?>"/></svg>
                    <span>Obszar roboczy</span>
                    <span class="workspace-breadcrumb-divider" aria-hidden="true">/</span>
                    <strong><?= $sectionLabel ?></strong>
                </div>
                <div class="workspace-actions">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="/logout" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="workspace-action workspace-action--secondary">Wyloguj się</button>
                        </form>
                    <?php endif; ?>
                    <?php require __DIR__ . '/theme-toggle.html.php'; ?>
                </div>
            </header>
            <div id="workspace-content" tabindex="-1"><?= $content ?></div>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/theme-toggle.html.php'; ?>
        <?= $content ?>
    <?php endif; ?>
</body>
</html>
