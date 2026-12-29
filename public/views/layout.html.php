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
    <link rel="stylesheet" href="<?= $assetUrl('css/style.css') ?>">
    <?php if (isset($workspaceSection)): ?>
        <link rel="stylesheet" href="<?= $assetUrl('css/workspace.css') ?>">
        <link rel="stylesheet" href="<?= $assetUrl('css/workspace-pickers.css') ?>">
        <script src="<?= $assetUrl('js/workspace-sidebar.js') ?>" defer></script>
        <script src="<?= $assetUrl('js/workspace-account.js') ?>" defer></script>
        <script src="<?= $assetUrl('js/workspace-pickers.js') ?>" defer></script>
        <script src="<?= $assetUrl('js/workspace-toast.js') ?>" defer></script>
        <?php if ($workspaceSection === '/tasks'): ?>
            <script src="<?= $assetUrl('js/task-filters.js') ?>" defer></script>
        <?php endif; ?>
        <?php if ($workspaceSection === '/gantt'): ?>
            <link rel="stylesheet" href="<?= $assetUrl('css/workspace-gantt.css') ?>">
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
            '/gantt' => ['Gantt', 'gantt'],
            '/time' => ['Mój czas', 'clock'],
            '/tasks' => ['Moje zadania', 'check-circle'],
        ];
        $accountName = $_SESSION['user_display_label'] ?? null;
        $sectionLabel = $workspaceSection === '/settings' ? 'Ustawienia' : $navigation[$workspaceSection][0];
        $sectionTitleTag = in_array($template, ['dashboard', 'projects', 'gantt', 'time', 'tasks', 'settings'], true)
            ? 'h1'
            : 'span';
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
            <div class="workspace-sidebar-footer">
                <button class="workspace-sidebar-toggle" type="button" aria-controls="workspace-navigation" aria-expanded="true" aria-label="Zwiń pasek boczny" title="Zwiń pasek boczny" hidden>
                    <svg class="workspace-glyph" width="18" height="18" aria-hidden="true"><use href="/icons/workspace.svg#chevron"/></svg>
                    <span class="workspace-sidebar-label">Zwiń pasek</span>
                </button>
                <?php if ($accountName !== null): ?>
                    <a class="workspace-sidebar-profile" href="/settings?section=profile" aria-label="Ustawienia konta <?= htmlspecialchars($accountName, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($accountName, ENT_QUOTES, 'UTF-8') ?>">
                        <span class="workspace-profile-icon" aria-hidden="true"><svg class="workspace-glyph"><use href="<?= $assetUrl('icons/workspace.svg') ?>#user"/></svg></span>
                        <span class="workspace-sidebar-label workspace-profile-name"><?= htmlspecialchars($accountName, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </aside>
        <div class="workspace-body">
            <header class="workspace-topbar">
                <<?= $sectionTitleTag ?> class="workspace-topbar-title"<?= in_array($workspaceSection, ['/projects', '/time', '/gantt'], true) ? ' data-emphasized' : '' ?>><?= $sectionLabel ?></<?= $sectionTitleTag ?>>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <details class="workspace-account">
                        <summary class="workspace-action workspace-action--secondary">
                            <svg class="workspace-glyph" aria-hidden="true"><use href="/icons/workspace.svg#tool"/></svg>
                            Ustawienia
                            <svg class="workspace-glyph workspace-account-chevron" aria-hidden="true"><use href="/icons/workspace.svg#chevron"/></svg>
                        </summary>
                        <div class="workspace-account-panel">
                            <a class="workspace-action workspace-action--secondary" href="/settings"<?= $workspaceSection === '/settings' ? ' aria-current="page"' : '' ?>>Ustawienia</a>
                            <form action="/logout" method="post">
                                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                                <button type="submit" class="workspace-action workspace-action--danger">Wyloguj się</button>
                            </form>
                        </div>
                    </details>
                <?php endif; ?>
            </header>
            <div id="workspace-content" tabindex="-1"><?= $content ?></div>
        </div>
    <?php else: ?>
        <?= $content ?>
    <?php endif; ?>
    <?php if (isset($workspaceSection)): ?>
        <div class="workspace-toast" role="status" data-workspace-toast><?= htmlspecialchars($_SESSION['workspace_notice'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['workspace_notice']); ?>
    <?php endif; ?>
</body>
</html>
