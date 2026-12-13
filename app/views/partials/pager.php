<?php /** Needs $page, $pages and $query (array of current filters). */
if ($pages > 1):
    $link = fn(int $n): string => '?' . http_build_query(array_filter($query + ['p' => $n], fn($v) => $v !== '' && $v !== null && $v !== 0) );
?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="btn btn-light btn-sm" href="<?= e($link($page - 1)) ?>">‹ Previous</a><?php endif; ?>
  <span class="muted">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-light btn-sm" href="<?= e($link($page + 1)) ?>">Next ›</a><?php endif; ?>
</nav>
<?php endif; ?>
