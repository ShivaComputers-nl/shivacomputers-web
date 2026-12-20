<?php
/** Render the shared menu without overwriting variables in the including template. */
(static function (array $shivaNav): void {
    require __DIR__ . '/header-content.php';
})($shivaNav);
