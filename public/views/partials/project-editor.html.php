<?php (static function (array $editor, Closure $assetUrl): void {
    extract($editor, EXTR_SKIP);
    require dirname(__DIR__) . '/project-create.html.php';
})($projectEditor, $assetUrl); ?>
