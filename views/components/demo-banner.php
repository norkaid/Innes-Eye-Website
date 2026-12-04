<?php if (config('innes.demo_notice')): ?>
    <div class="ie-demo" role="note" x-data="{ hide: false }" x-init="try { hide = sessionStorage.getItem('ie-demo') === '1' } catch (e) {}" x-show="!hide">
        <span><strong>Demo website.</strong> Branches, services, products and articles are sample content awaiting confirmation by the centre.</span>
        <button type="button" @click="hide = true; try { sessionStorage.setItem('ie-demo', '1') } catch (e) {}" aria-label="Hide this note">&times;</button>
    </div>
<?php endif ?>
