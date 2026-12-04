<?php
/** Product card (Warby Parker style). Data: $product (App\Models\Product). */
$pic = picture($product->image_path, $product->name, 'frames', $product->id);
$buy = $product->canBeBought();
$url = route('products.show', $product->slug);
?>
<article class="ie-pcard">
    <a href="<?= e($url) ?>" class="ie-pcard__media" tabindex="-1" aria-hidden="true">
        <?php if ($buy): ?>
            <span class="ie-pcard__badge"><span class="ie-tag">Buy online</span></span>
        <?php elseif ($product->availability_status instanceof BackedEnum && $product->availability_status->value !== 'enquire'): ?>
            <span class="ie-pcard__badge"><span class="ie-tag ie-tag--dark"><?= e($product->availability_status->label()) ?></span></span>
        <?php endif ?>
        <?= img_tag($pic, '', '(min-width: 1180px) 30vw, (min-width: 560px) 45vw, 100vw') ?>
    </a>
    <div class="ie-pcard__meta">
        <h3 style="margin:0"><a href="<?= e($url) ?>" class="ie-pcard__name"><?= e($product->name) ?></a></h3>
        <span class="ie-pcard__price"><?= $product->price !== null ? e(App\Services\ShopService::money($product->price)) : '<span class="ie-muted ie-small">Ask in branch</span>' ?></span>
    </div>
    <p class="ie-pcard__sub"><?= e(implode(' · ', array_filter([$product->category?->name, $product->brand]))) ?></p>
    <div class="ie-pcard__cta"><a href="<?= e($url) ?>" class="ie-btn ie-btn--ghost ie-btn--pill"><?= $buy ? 'Choose and buy' : 'View frame' ?></a></div>
</article>
