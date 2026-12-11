</main>
<footer class="site-footer">
    <div class="container">
        <p class="footer-note"><?= e(setting('tagline')) ?>. We help businesses, schools and families tell their stories through art and design. Prices are quoted in Ghana cedis and confirmed in writing before work begins.</p>
        <div class="footer-grid">
            <div>
                <h2>Studio</h2>
                <ul>
                    <li><a href="<?= url('about.php') ?>">About us</a></li>
                    <li><a href="<?= url('blog.php') ?>">News</a></li>
                    <li><a href="<?= url('faq.php') ?>">FAQ</a></li>
                    <li><a href="<?= url('contact.php') ?>">Contact</a></li>
                </ul>
            </div>
            <div>
                <h2>Explore</h2>
                <ul>
                    <li><a href="<?= url('services.php') ?>">Services</a></li>
                    <li><a href="<?= url('gallery.php') ?>">Gallery</a></li>
                    <li><a href="<?= url('services.php?category=training') ?>">Weekend classes</a></li>
                    <li><a href="<?= url('uploads/media/flyer.pdf') ?>" download>Studio flyer (PDF)</a></li>
                </ul>
            </div>
            <div>
                <h2>Visit</h2>
                <ul>
                    <li><?= e(setting('address')) ?></li>
                    <li><?= e(setting('opening_hours')) ?></li>
                    <li><a href="tel:<?= e(str_replace(' ', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li>
                    <li><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
                </ul>
            </div>
            <div>
                <h2>Follow</h2>
                <ul>
                    <li><a href="<?= e(setting('facebook')) ?>" rel="noopener" target="_blank">Facebook</a></li>
                    <li><a href="<?= e(setting('instagram')) ?>" rel="noopener" target="_blank">Instagram</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
            <button type="button" class="back-to-top" data-back-to-top>Back to top ↑</button>
        </div>
    </div>
</footer>
<script src="<?= url('assets/js/main.js?v=2') ?>"></script>
</body>
</html>
