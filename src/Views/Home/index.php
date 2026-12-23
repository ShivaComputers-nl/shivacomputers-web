<?php
/** @var App\ViewModels\PageViewModel $page */
/** @var App\Framework\PageTranslator $t */

$services = [
    'repair' => '/computer-support/repair-services',
    'maintenance' => '/computer-support/repair-services#maintenance',
    'recovery' => '/computer-support/recovery',
    'remote' => '/remote-support',
];
?>
<section class="hero hero--neutral">
    <div class="wrap">
        <div class="hero-main">
            <h1><?= e($t->text('home.title')) ?></h1>
            <p class="lead"><?= e($t->text('home.lead')) ?></p>
            <p><a class="button button--primary" href="<?= e($page->url('/contact')) ?>"><?= e($t->text('cta.button')) ?></a></p>
        </div>
        <div class="hero-contact">
            <h2><?= e($t->text('contact.details')) ?></h2>
            <?= $this->partial('Partials/contact-details', compact('page', 't')) ?>
        </div>
    </div>
</section>
<section class="section section--white">
    <div class="wrap">
        <h2 class="section-heading"><?= e($t->text('support.options_heading')) ?></h2>
        <ul class="info-grid">
<?php foreach ($services as $key => $path): ?>
            <li><a class="info-card info-card--support" href="<?= e($page->url($path)) ?>">
                <h3><?= e($t->text("home.service.$key.title")) ?></h3>
                <p><?= e($t->text("home.service.$key.text")) ?></p>
            </a></li>
<?php endforeach; ?>
        </ul>
        <h2 class="section-heading"><?= e($t->text('support.repair.steps_heading')) ?></h2>
        <ol class="steps steps--support">
<?php foreach ($t->items('support.repair.steps') as $step): ?>
            <li><h3><?= e($step['title']) ?></h3><p><?= e($step['text']) ?></p></li>
<?php endforeach; ?>
        </ol>
    </div>
</section>
<?= $this->partial('Partials/cta', compact('page', 't')) ?>
