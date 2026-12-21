<div class="modal fade" id="adv-modal" tabindex="-1" role="dialog" aria-labelledby="advModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" action="index.php" method="get" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, var(--anggrek-dark-deep), var(--anggrek-dark));">
                <h5 class="modal-title font-weight-bold" id="advModalLabel"><i class="fas fa-sliders-h mr-2"></i><?= __('Advanced Search'); ?></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-titles"><?= __('Title'); ?></label>
                            <input type="text" name="title" class="form-control" id="adv-titles" placeholder="<?= __('Enter title'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-author"><?= __('Author(s)'); ?></label>
                            <input type="text" name="author" class="form-control" id="adv-author" placeholder="<?= __('Enter author(s) name'); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-subject"><?= __('Subject(s)'); ?></label>
                            <input type="text" name="subject" class="form-control" id="adv-subject" placeholder="<?= __('Enter subject'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-isbn"><?= __('ISBN/ISSN'); ?></label>
                            <input type="text" name="isbn" class="form-control" id="adv-isbn" placeholder="<?= __('Enter ISBN/ISSN'); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-item-code"><?= __('Kode Eksemplar'); ?></label>
                            <input type="text" name="item_code" class="form-control" id="adv-item-code" placeholder="<?= __('Masukkan kode eksemplar'); ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-publishyear"><?= __('Publish Year'); ?></label>
                            <input type="text" name="publishyear" class="form-control" id="adv-publishyear" placeholder="<?= __('Enter publish year'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-location"><?= __('Location'); ?></label>
                            <select id="adv-location" name="location" class="form-control"><?php echo function_exists('commonList') ? commonList('location') : '<option value="">Semua Lokasi</option>'; ?></select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-gmd"><?= __('GMD'); ?></label>
                            <select id="adv-gmd" name="gmd" class="form-control"><?php echo function_exists('commonList') ? commonList('gmd') : '<option value="">Semua GMD</option>'; ?></select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-bold small" for="adv-coll-type"><?= __('Collection Type'); ?></label>
                            <select name="colltype" class="form-control" id="adv-coll-type"><?php echo function_exists('commonList') ? commonList('collection') : '<option value="">Semua Tipe Koleksi</option>'; ?></select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="button" class="btn btn-light" data-dismiss="modal"><?= __('Close'); ?></button>
                <button type="submit" name="search" value="search" class="anggrek-search-submit"><?= __('Find Collection'); ?></button>
            </div>
        </form>
    </div>
</div>
