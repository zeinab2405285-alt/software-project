<section class="panel">
  <div class="panel-header"><h3>Your notifications</h3>
    <?php if ($rows): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="mark_notifications_read"><input type="hidden" name="return_to" value="notifications"><button class="btn btn-secondary btn-small" type="submit">Mark all read</button></form><?php endif ?>
  </div>
  <?php if (!$rows): empty_state('No notifications', 'System notices and decisions on your requests will appear here.'); else: foreach ($rows as $n): ?>
    <div class="note <?= $n['is_read'] ? '' : 'unread' ?>"><p><?= e($n['message']) ?></p><small><?= $n['is_read'] ? 'Read' : 'New' ?> · <?= e(substr($n['created_at'], 0, 16)) ?></small></div>
  <?php endforeach; endif ?>
</section>
