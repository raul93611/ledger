<?php
// ============================================================
// MyFinance — Small view helpers shared by header.php and login.php
// ============================================================

// URL for a local static asset with a cache-busting version: the file's
// modification time. Each deploy changes it, so browsers (and the host's
// cache) fetch the new CSS/JS instead of serving a stale copy against
// fresh PHP pages.
function asset_url(string $path): string
{
    $mtime = @filemtime(__DIR__ . '/' . $path);
    return htmlspecialchars($path . ($mtime ? '?v=' . $mtime : ''));
}
