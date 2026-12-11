<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Frequently Asked Questions';
$activePage = 'faq';
$faqs = db()->query('SELECT question, answer FROM faqs WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<?php page_header('FAQ', tint('Questions we hear often.', 'often', 'violet'), 'Can\'t find your answer? Send us a message and we will reply within one working day.'); ?>
<section class="band band-white tight-top">
    <div class="container narrow">
        <label class="field"><span>Search the questions</span><input type="search" placeholder="Type a word, e.g. price or class" data-faq-search></label>
        <div class="accordion" data-accordion>
            <?php foreach ($faqs as $i => $f): ?>
                <div class="accordion-item" data-faq-item>
                    <h2 class="accordion-heading">
                        <button type="button" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="faq-<?= $i ?>" id="faq-btn-<?= $i ?>"><span aria-hidden="true" class="plus"></span><?= e($f['question']) ?></button>
                    </h2>
                    <div class="accordion-panel" id="faq-<?= $i ?>" role="region" aria-labelledby="faq-btn-<?= $i ?>"<?= $i === 0 ? '' : ' hidden' ?>><p><?= e($f['answer']) ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="empty-state hidden" data-faq-empty>No questions match your search.</p>
        <div class="cta-card">
            <p class="eyebrow">Need more help</p>
            <h2 class="headline">Still have a <span class="tint-blue">question</span>?</h2>
            <p>Our team is happy to help with quotes, timelines and custom requests.</p>
            <a class="btn btn-primary" href="<?= url('contact.php') ?>">Contact us</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
