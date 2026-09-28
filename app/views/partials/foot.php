<?php /* Page end: one slim footer bar - logo, social media (from the admin settings), legal pages */ ?>

<footer class="site-footer">
    <div class="footer-brand">
        <a class="footer-logo" href="/"><img src="/imgs/wortlogo.png" alt="MainQuest" width="166" height="52"></a>
        <span>© <?= date('Y') ?> MainQuest</span>
    </div>
    <nav class="footer-links" aria-label="Footer">
        <mq-trophies></mq-trophies>
<?php foreach (social_links() as $social): ?>
        <a class="footer-social" href="<?= e($social['url']) ?>" target="_blank" rel="noopener"><?= e($social['label']) ?></a>
<?php endforeach; ?>
<?php foreach (LEGAL_PAGES as $slug => $title): ?>
        <a href="/<?= $slug ?>"><?= e($title) ?></a>
<?php endforeach; ?>
    </nav>
</footer>

<?php view('partials/scripts'); ?>
</body>
</html>
