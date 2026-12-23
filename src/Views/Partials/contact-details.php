<?php
/**
 * Business contact details, shown on the contact page and in the home page hero.
 *
 * @var App\ViewModels\PageViewModel $page
 * @var App\Framework\PageTranslator $t
 */
$business = $page->business;
?>
<dl class="contact-details">
    <div>
        <dt><?= e($t->text('field.email')) ?></dt>
        <dd>
<?php if ($business->email): ?>
            <a href="mailto:<?= e($business->email) ?>"><?= e($business->email) ?></a>
<?php else: ?>
            <?= value_or_pending(null, $t->text('field.email')) ?>

<?php endif; ?>
        </dd>
    </div>
    <div>
        <dt><?= e($t->text('field.phone')) ?></dt>
        <dd>
<?php if ($business->phone): ?>
            <a href="tel:<?= e((string) preg_replace('/[^+\d]/', '', $business->phone)) ?>"><?= e($business->phone) ?></a>
<?php else: ?>
            <?= value_or_pending(null, $t->text('field.phone')) ?>

<?php endif; ?>
        </dd>
    </div>
    <div>
        <dt><?= e($t->text('field.availability')) ?></dt>
        <dd><?= e($t->text('contact.availability')) ?></dd>
    </div>
    <div>
        <dt><?= e($t->text('field.address')) ?></dt>
        <dd><?= value_or_pending($business->address, $t->text('field.address')) ?></dd>
    </div>
    <div>
        <dt>KVK</dt>
        <dd><?= value_or_pending($business->kvk, $t->text('field.kvk')) ?></dd>
    </div>
</dl>
