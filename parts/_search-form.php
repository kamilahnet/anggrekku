<?php
/**
 * Elevated Search Command Bar for Anggrek Public Template
 */
?>
<div class="search anggrek-search-wrap" id="search-wraper" xmlns:v-bind="http://www.w3.org/1999/xhtml">
    <div class="container">
        <div class="row">
            <div class="col-lg-9 mx-auto position-relative">
                <div class="anggrek-search-card">
                    <form class="anggrek-search-form" action="index.php" method="get" @submit.prevent="searchSubmit">
                        <i class="fas fa-search anggrek-search-icon"></i>
                        <input type="hidden" name="search" value="search">
                        <input ref="keywords" value="<?= htmlentities(getQuery('keywords')) ?>" v-model.trim="keywords"
                               @focus="searchOnFocus" @click="searchOnFocus" @blur="searchOnBlur" type="text" id="search-input"
                               name="keywords" class="anggrek-search-input" autocomplete="off" autofocus
                               placeholder="<?= __('Enter keyword to search collection...'); ?>"/>
                        <button type="submit" class="anggrek-search-submit">
                            <i class="fas fa-arrow-right mr-1"></i> <?= __('Search'); ?>
                        </button>
                    </form>
                </div>

                <transition name="slide-fade">
                    <div v-if="show" class="advanced-wraper" id="advanced-wraper" v-click-outside="hideSearch">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small font-weight-bold text-uppercase text-muted"><?= __('Search by :'); ?></span>
                            <a href="javascript:void(0)" @click="closeSearch" class="text-danger small text-decoration-none">
                                <i class="far fa-times-circle"></i> Tutup
                            </a>
                        </div>
                        <div class="d-flex flex-wrap align-items-center">
                            <a data-search-by="keywords" v-bind:class="{'btn-primary text-white': searchBy === 'keywords', 'btn-outline-secondary': searchBy !== 'keywords' }"
                               @click="searchOnClick('keywords')" class="btn anggrek-filter-chip mr-2 mb-2"><?= __('ALL') ?></a>
                            <a data-search-by="author" v-bind:class="{'btn-primary text-white': searchBy === 'author', 'btn-outline-secondary': searchBy !== 'author' }"
                               @click="searchOnClick('author')" class="btn anggrek-filter-chip mr-2 mb-2"><?= __('Author'); ?></a>
                            <a data-search-by="subject" v-bind:class="{'btn-primary text-white': searchBy === 'subject', 'btn-outline-secondary': searchBy !== 'subject' }"
                               @click="searchOnClick('subject')" class="btn anggrek-filter-chip mr-2 mb-2"><?= __('Subject'); ?></a>
                            <a data-search-by="isbn" v-bind:class="{'btn-primary text-white': searchBy === 'isbn', 'btn-outline-secondary': searchBy !== 'isbn' }"
                               @click="searchOnClick('isbn')" class="btn anggrek-filter-chip mr-2 mb-2"><?= __('ISBN/ISSN'); ?></a>
                            <a data-search-by="item_code" v-bind:class="{'btn-primary text-white': searchBy === 'item_code', 'btn-outline-secondary': searchBy !== 'item_code' }"
                               @click="searchOnClick('item_code')" class="btn anggrek-filter-chip mr-2 mb-2"><?= __('Kode Eksemplar'); ?></a>
                            <button type="button" class="btn btn-outline-primary anggrek-filter-chip ml-md-auto mb-2" data-toggle="modal" data-target="#adv-modal">
                                <i class="fas fa-sliders-h mr-1"></i> <?= __('Advanced Search'); ?>
                            </button>
                        </div>

                        <div v-if="lastKeywords.length > 0" class="mt-3 pt-2 border-top">
                            <p class="small font-weight-bold text-muted mb-1"><?= __('Last search:'); ?></p>
                            <a :href="`index.php?${tmpObj[k].searchBy}=${encodeURIComponent(tmpObj[k].text)}&search=search`"
                               class="d-flex align-items-center justify-content-between py-1 text-decoration-none text-dark"
                               v-for="k in lastKeywords" :key="k">
                                <span><i class="far fa-clock text-muted mr-2"></i><span class="small">{{ tmpObj[k].text }}</span></span>
                                <i class="fas fa-angle-right text-muted"></i>
                            </a>
                        </div>
                    </div>
                </transition>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var wrap = document.getElementById('search-wraper');
    var panel = document.getElementById('advanced-wraper');
    var input = document.getElementById('search-input');
    var close = panel ? panel.querySelector('a.text-danger') : null;

    if (!wrap || !panel || !input) return;

    input.addEventListener('focus', function () {
        if (input.dataset.autoFocus === '1') return;
        panel.style.display = '';
    });

    input.addEventListener('click', function () {
        panel.style.display = '';
    });

    if (close) {
        close.addEventListener('click', function (event) {
            event.preventDefault();
            panel.style.display = 'none';
            input.blur();
        });
    }

    panel.querySelectorAll('[data-search-by]').forEach(function (chip) {
        chip.addEventListener('click', function (event) {
            event.preventDefault();
            var value = input.value.trim();
            if (value === '') return;

            var searchBy = chip.getAttribute('data-search-by');
            window.location.href = 'index.php?' + encodeURIComponent(searchBy) + '=' + encodeURIComponent(value) + '&search=search';
        });
    });
})();
</script>
