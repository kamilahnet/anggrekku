'use strict';

Vue.directive('click-outside', {
    bind: function (el, binding, vnode) {
        el.__clickOutsideHandler = function (event) {
            if (!(el === event.target || el.contains(event.target))) {
                vnode.context[binding.expression](event);
            }
        };
        document.body.addEventListener('click', el.__clickOutsideHandler);
    },
    unbind: function (el) {
        if (el.__clickOutsideHandler) {
            document.body.removeEventListener('click', el.__clickOutsideHandler);
        }
    }
});

if (document.getElementById('search-wraper')) {
    new Vue({
        el: '#search-wraper',
        data: function () {
            return {
                show: false,
                isFocus: false,
                suppressAutoDropdown: false,
                searchBy: 'keywords',
                keywords: '',
                tmpObj: {}
            };
        },
        mounted: function () {
            var self = this;
            this.$nextTick(function () {
                self.focusSearchInput(true);
            });

            window.addEventListener('pageshow', function () {
                self.focusSearchInput(true);
            });

            document.addEventListener('keydown', function (event) {
                if (event.defaultPrevented || event.ctrlKey || event.altKey || event.metaKey) return;
                if (event.key.length !== 1 || event.key === ' ') return;

                var active = document.activeElement;
                if (active && (
                    active.tagName === 'INPUT' ||
                    active.tagName === 'TEXTAREA' ||
                    active.tagName === 'SELECT' ||
                    active.isContentEditable
                )) {
                    return;
                }

                if (document.querySelector('.modal.show')) return;

                self.focusSearchInput(false);
            });

            if (window.jQuery) {
                window.jQuery(document).on('hidden.bs.modal', function () {
                    self.focusSearchInput(true);
                });
            }
        },
        computed: {
            lastKeywords: function () {
                let raw = localStorage.getItem('keywords');
                if (raw) {
                    try {
                        let keywords = JSON.parse(raw), arr = [];
                        for (let key in keywords) {
                            if (Object.prototype.hasOwnProperty.call(keywords, key)) {
                                arr.push(keywords[key].time);
                                keywords[key].text = key;
                                this.tmpObj[keywords[key].time] = keywords[key];
                            }
                        }
                        arr.sort().reverse();
                        return arr.slice(0, 5);
                    } catch (e) {
                        return [];
                    }
                }
                return [];
            }
        },
        methods: {
            focusSearchInput: function (preventScroll) {
                var input = this.$refs.keywords || document.getElementById('search-input');
                if (!input) return;

                this.suppressAutoDropdown = true;
                input.dataset.autoFocus = '1';
                try {
                    input.focus({ preventScroll: !!preventScroll });
                } catch (e) {
                    input.focus();
                }
                if (input.value && input.value.length > 0 && typeof input.select === 'function') {
                    input.select();
                }
                this.isFocus = true;
                this.suppressAutoDropdown = false;
                delete input.dataset.autoFocus;
            },
            searchOnFocus: function () {
                this.isFocus = true;
                if (!this.suppressAutoDropdown) {
                    this.show = true;
                }
            },
            searchOnBlur: function () {
                this.isFocus = false;
            },
            closeSearch: function () {
                this.show = false;
                this.isFocus = false;
            },
            hideSearch: function () {
                if (!this.isFocus) {
                    this.show = false;
                    this.searchBy = 'keywords';
                }
            },
            searchOnClick: function (searchBy) {
                this.searchBy = searchBy;
                this.searchSubmit();
            },
            searchSubmit: function () {
                // Deteksi otomatis ISBN (10/13 digit, boleh ada tanda '-') agar
                // hasil scan barcode ISBN langsung mencari berdasarkan ISBN,
                // bukan kata kunci umum (yang tidak mencakup ISBN).
                var kw = (this.keywords || '').trim();
                var digits = kw.replace(/[-\s]/g, '');
                if (this.searchBy === 'keywords' && (/^\d{9}[\dXx]$/.test(digits) || /^\d{13}$/.test(digits))) {
                    this.searchBy = 'isbn';
                }
                if (this.keywords !== '') this.saveKeyword();
                window.location.href = `index.php?${this.searchBy}=${encodeURIComponent(this.keywords)}&search=search`;
            },
            saveKeyword: function () {
                let rawKeywords = localStorage.getItem('keywords');
                let keywords = {};
                if (rawKeywords) {
                    try {
                        keywords = JSON.parse(rawKeywords);
                    } catch (e) {
                        keywords = {};
                    }
                }
                keywords[this.keywords] = {
                    count: (keywords[this.keywords] ? keywords[this.keywords].count + 1 : 1),
                    searchBy: this.searchBy,
                    time: Date.now()
                };
                localStorage.setItem('keywords', JSON.stringify(keywords));
            }
        }
    });
}

Vue.component('slims-subject', {
    props: {
        topic: {
            type: String,
            default: ''
        }
    },
    render: function (createElement) {
        return createElement('a', {
            domProps: {
                innerHTML: this.topic
            },
            attrs: {
                href: `index.php?subject="${encodeURIComponent(this.topic).replace(/%20/g, '+')}"&search=search`,
                class: 'anggrek-subject-chip'
            }
        });
    }
});

Vue.component('slims-book', {
    props: {
        biblioId: {
            type: String,
            default: ''
        },
        title: {
            type: String,
            default: ''
        },
        image: {
            type: String,
            default: ''
        }
    },
    render: function (createElement) {
        return createElement('div', {
            attrs: { class: 'h-full' }
        }, [
            createElement('a', {
                attrs: {
                    href: `index.php?p=show_detail&id=${this.biblioId}`,
                    class: 'anggrek-book-card'
                }
            }, [
                createElement('div', {
                    attrs: { class: 'anggrek-book-cover' }
                }, [
                    createElement('img', {
                        attrs: {
                            src: this.image,
                            alt: this.title,
                            loading: 'lazy'
                        }
                    }),
                    createElement('span', {
                        attrs: { class: 'anggrek-book-hover-badge' },
                        domProps: { innerHTML: 'Lihat Detail' }
                    })
                ]),
                createElement('div', {
                    attrs: { class: 'anggrek-book-info' }
                }, [
                    createElement('div', {
                        attrs: { class: 'anggrek-book-title' },
                        domProps: { innerHTML: this.title }
                    })
                ])
            ])
        ]);
    }
});

Vue.component('slims-member', {
    props: {
        image: { type: String, default: '' },
        memberName: { type: String, default: '' },
        memberType: { type: String, default: '' },
        totalLoan: { type: [String, Number], default: '0' },
        totalBiblio: { type: [String, Number], default: '0' },
        rank: { type: Number, default: 1 }
    },
    render: function (createElement) {
        return createElement('div', {
            attrs: { class: 'anggrek-member-card' }
        }, [
            createElement('span', {
                attrs: { class: 'anggrek-rank-badge' },
                domProps: { innerHTML: `#${this.rank}` }
            }),
            createElement('div', {
                attrs: { class: 'anggrek-member-avatar' }
            }, [
                createElement('img', {
                    attrs: {
                        src: this.image,
                        alt: this.memberName,
                        loading: 'lazy'
                    }
                })
            ]),
            createElement('h5', {
                attrs: { class: 'anggrek-member-name' },
                domProps: { innerHTML: this.memberName }
            }),
            createElement('div', {
                attrs: { class: 'anggrek-member-type' },
                domProps: { innerHTML: this.memberType }
            }),
            createElement('div', {
                attrs: { class: 'anggrek-member-metrics' }
            }, [
                createElement('span', [
                    createElement('strong', String(this.totalLoan)),
                    createElement('span', { attrs: { class: 'text-muted ml-1' } }, 'Pinjaman')
                ]),
                createElement('span', { attrs: { class: 'text-muted' } }, '•'),
                createElement('span', [
                    createElement('strong', String(this.totalBiblio)),
                    createElement('span', { attrs: { class: 'text-muted ml-1' } }, 'Judul')
                ])
            ])
        ]);
    }
});

Vue.component('slims-collection', {
    props: {
        url: { type: String, default: '' }
    },
    data() {
        return {
            biblios: [],
            loading: false
        };
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData() {
            this.loading = true;
            fetch(this.url)
                .then(res => res.json())
                .then(res => {
                    this.biblios = Array.isArray(res) ? res : [];
                })
                .catch(() => {
                    this.biblios = [];
                })
                .finally(() => {
                    this.loading = false;
                });
        }
    },
    render: function (createElement) {
        if (this.loading && this.biblios.length < 1) {
            return createElement('div', { attrs: { class: 'py-4 text-center' } }, [
                createElement('div', { attrs: { class: 'spinner-border text-primary', role: 'status' } }, [
                    createElement('span', { attrs: { class: 'sr-only' } }, 'Loading...')
                ])
            ]);
        }
        return createElement('div', {
            attrs: { class: 'anggrek-book-grid collection' }
        }, this.biblios.map(function (item) {
            return createElement('slims-book', {
                attrs: {
                    biblioId: String(item.biblio_id || ''),
                    image: item.image || '',
                    title: item.title || ''
                }
            });
        }));
    }
});

Vue.component('slims-group-subject', {
    props: {
        url: { type: String, default: '' }
    },
    data() {
        return {
            subjects: [],
            loading: false
        };
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData() {
            this.loading = true;
            fetch(this.url)
                .then(res => res.json())
                .then(res => {
                    this.subjects = Array.isArray(res) ? res : [];
                })
                .catch(() => {
                    this.subjects = [];
                })
                .finally(() => {
                    this.loading = false;
                });
        }
    },
    render: function (createElement) {
        if (this.loading && this.subjects.length < 1) {
            return createElement('div', { attrs: { class: 'mb-3 text-muted small' } }, 'Memuat topik...');
        }
        return createElement('div', {
            attrs: { class: 'anggrek-subject-list' }
        }, this.subjects.map(function (topic) {
            return createElement('slims-subject', {
                attrs: { topic: String(topic) }
            });
        }));
    }
});

Vue.component('slims-group-member', {
    props: {
        url: { type: String, default: '' }
    },
    data() {
        return {
            members: [],
            loading: false
        };
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData() {
            this.loading = true;
            fetch(this.url)
                .then(res => res.json())
                .then(res => {
                    this.members = Array.isArray(res) ? res : [];
                })
                .catch(() => {
                    this.members = [];
                })
                .finally(() => {
                    this.loading = false;
                });
        }
    },
    render: function (createElement) {
        if (this.loading && this.members.length < 1) {
            return createElement('div', { attrs: { class: 'py-4 text-center' } }, [
                createElement('div', { attrs: { class: 'spinner-border text-primary', role: 'status' } })
            ]);
        }
        if (!this.loading && this.members.length < 1) {
            return createElement('div', {
                attrs: { class: 'alert alert-light border text-muted mb-0' }
            }, 'Belum ada data peminjaman pada tahun ini.');
        }
        return createElement('div', {
            attrs: { class: 'anggrek-member-grid' }
        }, this.members.map(function (member, idx) {
            return createElement('slims-member', {
                attrs: {
                    memberName: member.name || '',
                    memberType: member.type || '',
                    image: member.image || '',
                    totalLoan: member.total || 0,
                    totalBiblio: member.total_title || 0,
                    rank: idx + 1
                }
            });
        }));
    }
});

if (document.getElementById('slims-home')) {
    new Vue({
        el: '#slims-home'
    });
}
