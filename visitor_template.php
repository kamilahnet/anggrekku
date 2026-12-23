<?php
/**
 * Visitor Counter Kiosk Template for Anggrek Public Template
 */
if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    $sysconf['template']['theme'] = 'default';
    $sysconf['template']['css'] = $sysconf['template']['dir'] . '/default/style.css';
    $GLOBALS['sysconf']['template'] = $sysconf['template'];
    require SB . 'template/default/visitor_template.php';
    return;
}

$main_template_path = __DIR__ . '/login_template.inc.php';

// Endpoint ringan: nama pengunjung + urutan pengunjung hari ini (dipanggil via AJAX setelah check-in)
if (isset($_GET['anggrek_visitor_info'])) {
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/json; charset=UTF-8');
    $res = ['name' => '', 'number' => 0];
    $key = trim((string)($_GET['id'] ?? ''));
    $db = $GLOBALS['dbs'] ?? null;
    if ($db && $key !== '') {
        $stmt = @$db->prepare("SELECT visitor_id, member_name FROM visitor_count
            WHERE (member_id = ? OR member_name = ?) AND DATE(checkin_date) = CURDATE()
            ORDER BY visitor_id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('ss', $key, $key);
            $stmt->execute();
            $stmt->bind_result($vid, $vname);
            if ($stmt->fetch()) {
                $res['name'] = (string)$vname;
                $stmt->close();
                $q = @$db->query('SELECT COUNT(*) FROM visitor_count WHERE DATE(checkin_date) = CURDATE() AND visitor_id <= ' . (int)$vid);
                if ($q && ($r = $q->fetch_row())) {
                    $res['number'] = (int)$r[0];
                }
            } else {
                $stmt->close();
            }
        }
    }
    echo json_encode($res);
    exit;
}

if (isset($_GET['select_lang'])) {
    $select_lang = trim(strip_tags($_GET['select_lang']));
    if (!preg_match('/^[a-zA-Z]{2}(_[a-zA-Z]{2})?$/', $select_lang)) {
        $select_lang = $sysconf['default_lang'];
    }
    if (isset($_COOKIE['select_lang'])) {
        @setcookie('select_lang', $select_lang, [
            'expires' => time() - 14400,
            'path' => SWB,
            'domain' => '',
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    @setcookie('select_lang', $select_lang, [
        'expires' => time() + 14400,
        'path' => SWB,
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $sysconf['default_lang'] = $select_lang;
} elseif (isset($_COOKIE['select_lang'])) {
    $cookieLang = trim(strip_tags((string)$_COOKIE['select_lang']));
    if (preg_match('/^[a-zA-Z]{2}(_[a-zA-Z]{2})?$/', $cookieLang)) {
        $sysconf['default_lang'] = $cookieLang;
    }
}
?>
<div class="<?= !empty($sysconf['template']['classic_library_disableslide']) ? 'vegas-slide anggrek-header' : 'vegas-slide' ?>" style="position: fixed; inset: 0; z-index: -1;"></div>
<div class="d-flex flex-column flex-md-row anggrek-visitor-shell w-100" id="visitor-counter">
    <div class="anggrek-visitor-panel col-md-5 col-lg-4 px-4 px-md-5 py-4 py-md-5 d-flex flex-column justify-content-between">
        <div>
            <div class="mb-4">
                <span class="badge badge-pill px-3 py-1 mb-2" style="background: var(--anggrek-violet-soft); color: var(--anggrek-dark);">
                    Buku Tamu Perpustakaan
                </span>
                <h3 class="anggrek-serif font-weight-bold mb-1"><?= __('Welcome to ') . htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="text-muted small mb-0"><?= htmlspecialchars($sysconf['library_subname'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

            <p class="text-muted mb-3"><?= __('Please fill your member ID or name.') ?></p>

            <div v-if="textInfo !== ''" class="alert alert-info rounded mt-3 d-md-none" v-html="textInfo"></div>

            <form class="mt-3" @submit.prevent="onSubmit">
                <div class="form-group">
                    <label class="font-weight-bold small" for="visitorMemberId"><?= __('Member ID') ?></label>
                    <input v-model="memberId" ref="memberId" autofocus type="text" class="form-control form-control-lg" id="visitorMemberId"
                           placeholder="<?= __('Enter your member ID') ?>">
                </div>
                <div class="form-group">
                    <label class="font-weight-bold small" for="visitorInstitution"><?= __('Institution') ?></label>
                    <input v-model="institution" type="text" class="form-control" id="visitorInstitution"
                           placeholder="<?= __('Enter your institution') ?>">
                    <small class="form-text text-muted"><?= __('Enough fill your member ID if you are member of ') . htmlspecialchars($sysconf['library_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                </div>
                <button type="submit" class="anggrek-search-submit w-100 py-3 mt-2">
                    <i class="fas fa-sign-in-alt mr-2"></i><?= __('Check In') ?>
                </button>
                <p class="small text-muted mt-3 mb-0">
                    <i class="fas fa-info-circle mr-1"></i>Absensi hanya 1 kali per hari. Jika sudah absen, data berikutnya diabaikan.
                </p>
            </form>

            <div v-if="visitorNumber > 0" class="anggrek-visitor-number text-center mt-4 p-3 rounded-lg"
                 style="background: var(--anggrek-violet-soft, #ede9fe); border: 2px solid var(--anggrek-violet, #6d28d9); color: var(--anggrek-violet, #6d28d9);">
                <div class="anggrek-serif font-weight-bold" style="font-size: 1.6rem; line-height: 1.35;">
                    Anda <span style="color: var(--anggrek-dark, #261447);">{{ visitorName }}</span>
                    pengunjung ke-<span style="font-size: 2.2rem;">{{ visitorNumber }}</span>
                </div>
                <div class="small font-weight-bold mt-1" style="opacity: .8;">hari ini, <?= date('d M Y') ?></div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pt-4 border-top small text-muted">
            <a href="index.php" class="text-decoration-none font-weight-bold"><i class="fas fa-arrow-left mr-1"></i> OPAC</a>
            <span><?= __('Powered by ') ?> <code>SLiMS</code></span>
        </div>
    </div>

    <div class="flex-fill d-none d-md-flex flex-column justify-content-between p-5 text-white">
        <div class="d-flex justify-content-end">
            <div class="px-3 py-2 rounded-pill small" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2);">
                <i class="far fa-clock mr-1"></i> <?= date('d M Y') ?>
            </div>
        </div>

        <div v-show="textInfo !== ''" class="d-flex align-items-center p-4 rounded-lg" style="background: rgba(18, 9, 36, 0.72); border: 1px solid rgba(255,255,255,0.18); backdrop-filter: blur(12px);">
            <div class="mr-4">
                <div class="rounded-circle overflow-hidden border border-white shadow" style="width: 112px; height: 112px; background: #fff;">
                    <img :src="image" alt="Member" class="w-100 h-100" style="object-fit: cover;" @error="onImageError">
                </div>
            </div>
            <div>
                <h3 class="font-weight-bold text-white mb-0" v-html="textInfo"></h3>
            </div>
        </div>

        <div v-show="textInfo === ''">
            <blockquote class="blockquote mb-0 p-4 rounded-lg" style="background: rgba(18, 9, 36, 0.58); border-left: 4px solid var(--anggrek-accent); backdrop-filter: blur(10px);">
                <p class="mb-2 text-white" style="font-size: 1.25rem;">"{{ quotes.content }}"</p>
                <footer class="blockquote-footer text-warning">{{ quotes.author }}</footer>
            </blockquote>
        </div>
    </div>
</div>

<script src="<?php echo $sysconf['template']['dir'] . '/' . $sysconf['template']['theme'] . '/assets/js/axios.min.js'; ?>"></script>
<script src="<?= JWB . 'he.js' ?>"></script>
<script>
    new Vue({
        el: '#visitor-counter',
        data() {
            return {
                memberId: '',
                institution: '',
                textInfo: '',
                visitorName: '',
                visitorNumber: 0,
                image: './images/persons/photo.png',
                quotes: {
                    content: 'Membaca adalah jendela dunia dan kunci masa depan.',
                    author: 'Perpus Anggrek Bulan'
                },
                timeout: null,
                csrfName: '<?= \Volnix\CSRF\CSRF::getTokenName() ?>',
                csrfToken: '<?= \Volnix\CSRF\CSRF::getToken() ?>'
            };
        },
        mounted() {
            this.$refs.memberId.focus();
            this.getQuotes(false);
        },
        methods: {
            onImageError: function () {
                this.image = './images/persons/photo.png';
            },
            getQuotes: function (clearInfo = true) {
                axios.get('https://slims.web.id/kutipan/')
                    .then(res => {
                        if (res.data && res.data.content) {
                            res.data.content = he.decode(res.data.content);
                            this.quotes = res.data;
                        }
                    })
                    .catch(() => {
                        this.quotes = {
                            content: 'Buku adalah teman paling setia sepanjang masa.',
                            author: 'Perpus Anggrek Bulan'
                        };
                    })
                    .finally(() => {
                        if (clearInfo) {
                            this.textInfo = '';
                            this.visitorName = '';
                            this.visitorNumber = 0;
                        }
                    });
            },
            onSubmit: function () {
                if (this.memberId === '') {
                    this.resetForm();
                    return;
                }
                let url = 'index.php?p=visitor<?= trim(isset($_GET['room']) ? '&room=' . rawurlencode(strip_tags((string)$_GET['room'])) : '') ?>';
                let submittedId = this.memberId;
                let data = new URLSearchParams();
                data.append('memberID', this.memberId);
                data.append('institution', this.institution);
                data.append('counter', 'true');
                data.append(this.csrfName, this.csrfToken);

                axios({
                    url: url,
                    method: 'post',
                    data: data.toString(),
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Response-With': 'application/json'
                    }
                })
                    .then(res => {
                        let payload = res.data;
                        if (typeof payload === 'string') {
                            let tmp = document.createElement('div');
                            tmp.innerHTML = payload;
                            let imgEl = tmp.querySelector('#memberImage');
                            let imgSrc = imgEl ? (imgEl.getAttribute('data-img') || '') : '';
                            if (imgEl) {
                                imgEl.remove();
                            }
                            this.textInfo = tmp.innerHTML.trim() || payload.trim();
                            if (imgSrc) {
                                this.image = (imgSrc.indexOf('/') !== -1 || imgSrc.indexOf('http') === 0)
                                    ? imgSrc
                                    : `./images/persons/${imgSrc}`;
                            } else {
                                this.image = './images/persons/photo.png';
                            }
                        } else if (payload && typeof payload === 'object') {
                            this.textInfo = payload.message || '';
                            this.image = payload.image ? `./images/persons/${payload.image}` : './images/persons/photo.png';
                            if (payload.new_token) {
                                this.csrfToken = payload.new_token;
                            }
                        }
                        <?php if (!empty($sysconf['template']['visitor_log_voice'])) : ?>
                            if (this.textInfo) {
                                let spoken = String(this.textInfo).replace(/(<([^>]+)>)/ig, ' ').replace(/\s+/g, ' ').trim();
                                if (spoken) {
                                    this.textToSpeech(spoken);
                                }
                            }
                        <?php endif; ?>
                        this.loadVisitorInfo(submittedId);
                    })
                    .catch(err => {
                        if (err.response && err.response.data && err.response.data.new_token) {
                            this.csrfToken = err.response.data.new_token;
                        }
                    })
                    .finally(() => {
                        this.resetForm();
                        clearTimeout(this.timeout);
                        this.timeout = setTimeout(() => {
                            this.getQuotes(true);
                        }, 5000);
                    });
            },
            loadVisitorInfo: function (id) {
                axios.get('index.php', { params: { p: 'visitor', anggrek_visitor_info: 1, id: id } })
                    .then(res => {
                        let d = res.data || {};
                        if (d.number && d.number > 0) {
                            this.visitorName = d.name || id;
                            this.visitorNumber = d.number;
                        }
                    })
                    .catch(() => {});
            },
            resetForm: function () {
                this.memberId = '';
                this.institution = '';
                this.$refs.memberId.focus();
            },
            textToSpeech: function (text) {
                if (!('speechSynthesis' in window)) return;
                let msg = new SpeechSynthesisUtterance(text);
                msg.volume = 1;
                msg.rate = 1;
                msg.pitch = 1;
                msg.lang = '<?php echo str_replace('_', '-', $sysconf['default_lang']); ?>';
                if (speechSynthesis.speaking || speechSynthesis.pending) {
                    speechSynthesis.cancel();
                    setTimeout(() => speechSynthesis.speak(msg), 50);
                } else {
                    speechSynthesis.speak(msg);
                }
            }
        }
    });
</script>
