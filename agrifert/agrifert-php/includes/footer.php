<?php
declare(strict_types=1);

$footerLang = current_lang();
$footerHere = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand--footer" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M24 43c0-13 6-23 18-28-1 14-7 24-18 28z" fill="currentColor"/>
                        <path d="M24 43c-2-10-8-17-17-21 1 9 7 17 17 21z" fill="currentColor" opacity=".62"/>
                        <path d="M24 43V18" stroke="#f8f5ee" stroke-width="2.2" stroke-linecap="round" opacity=".7"/>
                    </svg>
                </span>
                <span class="brand-text"><strong><?= e(t('brand')) ?></strong></span>
            </a>
            <p><?= e(t('footer_tagline')) ?></p>
            <p class="footer-address"><?= e(t('footer_address')) ?></p>
        </div>

        <div class="footer-col">
            <h3><?= e(t('footer_shop')) ?></h3>
            <ul>
                <li><a href="shop.php?category=fertilizers"><?= e(t('cat_fertilizers')) ?></a></li>
                <li><a href="shop.php?category=seeds"><?= e(t('cat_seeds')) ?></a></li>
                <li><a href="shop.php?category=protection"><?= e(t('cat_protection')) ?></a></li>
                <li><a href="shop.php?category=tools"><?= e(t('cat_tools')) ?></a></li>
                <li><a href="shop.php?category=organic"><?= e(t('cat_organic')) ?></a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3><?= e(t('footer_help')) ?></h3>
            <ul>
                <li><a href="advisor.php"><?= e(t('footer_advisor')) ?></a></li>
                <li><a href="account.php?tab=orders"><?= e(t('footer_track')) ?></a></li>
                <li><a href="about.php"><?= e(t('footer_shipping')) ?></a></li>
                <li><a href="about.php"><?= e(t('footer_returns')) ?></a></li>
                <li><a href="account.php"><?= e(t('footer_account')) ?></a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3><?= e(t('footer_contact')) ?></h3>
            <ul>
                <li><a href="mailto:care@agrifert.example">care@agrifert.example</a></li>
                <li><a href="tel:+918000000000">+91 80000 00000</a></li>
                <li><?= e(t('hero_note')) ?></li>
            </ul>
        </div>
    </div>

    <div class="container footer-bottom">
        <p><?= e(t('footer_rights', date('Y'))) ?></p>
        <p><?= e(t('footer_note')) ?></p>
        <div class="footer-langs">
            <?php foreach (['en', 'hi', 'kn'] as $code): ?>
                <a href="<?= e($footerHere . current_qs(['lang' => $code])) ?>" <?= $code === $footerLang ? 'aria-current="true"' : '' ?>><?= e(t('lang_' . $code)) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</footer>

<?php foreach (($extraJs ?? []) as $extraScript): ?>
<script src="<?= e($extraScript) ?>" defer></script>
<?php endforeach; ?>
<script src="assets/js/app.js" defer></script>
</body>
</html>
