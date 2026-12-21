<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, var(--anggrek-dark-deep), var(--anggrek-dark));">
                <h5 class="modal-title font-weight-bold" id="exampleModalLabel"><?= __('Select the topic you are interested in'); ?></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <ul class="anggrek-topic-grid" style="grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));">
                    <?php
                    $ddcTopics = [
                        ['0', '0-chemical.png', __('Computer Science, Information & General Works')],
                        ['1', '1-memory.png', __('Philosophy & Psychology')],
                        ['2', '2-mosque.png', __('Religion')],
                        ['3', '3-diploma.png', __('Social Sciences')],
                        ['4', '4-translation.png', __('Language')],
                        ['5', '5-math.png', __('Pure Science')],
                        ['6', '6-blackboard.png', __('Applied Sciences')],
                        ['7', '7-quill.png', __('Art & Recreation')],
                        ['8', '8-books.png', __('Literature')],
                        ['9', '9-return-to-the-past.png', __('History & Geography')],
                    ];
                    foreach ($ddcTopics as $t) : ?>
                        <li class="anggrek-topic-card">
                            <a href="index.php?callnumber=<?= $t[0] ?>&search=search">
                                <div class="anggrek-topic-icon"><img src="<?= assets('images/' . $t[1]); ?>" alt="<?= htmlspecialchars($t[2], ENT_QUOTES, 'UTF-8') ?>"/></div>
                                <span class="small"><?= $t[2]; ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
