<?php (static function (array $editor, Closure $assetUrl): void {
    extract($editor, EXTR_SKIP);
    require dirname(__DIR__) . '/task-create.html.php';
})($taskEditor, $assetUrl); ?>
