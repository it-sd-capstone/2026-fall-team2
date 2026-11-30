<?php if ($errors !== []): ?>
  <div class="form-errors" role="alert">
    <p>Please check the following.</p>
    <ul>
        <?php foreach ($errors as $message): ?>
          <li><?php echo escapeHtml($message); ?></li>
        <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>