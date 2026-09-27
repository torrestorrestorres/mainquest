<?php /* Page end: footer with links, social media, legal pages */ ?>

<footer class="site-footer">
    <div class="footer-top">
        <a class="footer-logo" href="/"><img src="/imgs/wortlogo.png" alt="MainQuest" width="166" height="52"></a>
        <nav class="footer-links" aria-label="Footer">
            <a href="/events">Unsere Events</a>
            <a href="/#team">Über Uns</a>
            <a href="/kontakt">Kontakt</a>
        </nav>
<?php if ($socials = social_links()): ?>
        <ul class="footer-social" aria-label="Social Media">
<?php foreach ($socials as $social): ?>
            <li><a href="<?= e($social['url']) ?>" target="_blank" rel="noopener"><?= e($social['label']) ?></a></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> MainQuest</span>
        <nav class="footer-legal" aria-label="Rechtliches">
<?php foreach (LEGAL_PAGES as $slug => $title): ?>
            <a href="/<?= $slug ?>"><?= e($title) ?></a>
<?php endforeach; ?>
        </nav>
    </div>
</footer>

</body>
</html>
