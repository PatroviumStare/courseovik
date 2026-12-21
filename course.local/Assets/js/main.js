(function () {
    'use strict';

    const regForm = document.getElementById('registerForm');
    if (regForm) {
        regForm.addEventListener('submit', function (event) {
            const p1 = regForm.querySelector('[name="password"]').value;
            const p2 = regForm.querySelector('[name="password_confirm"]').value;
            if (p1 !== p2) {
                event.preventDefault();
                alert('Пароли не совпадают');
            }
        });
    }

    document.querySelectorAll('.category-filter').forEach(function (cb) {
        cb.addEventListener('click', function (e) {
            e.preventDefault();
            const states = ['off', 'include', 'exclude'];
            const current = this.dataset.state || 'off';
            const next = states[(states.indexOf(current) + 1) % 3];
            this.dataset.state = next;
            this.checked = next !== 'off';
            this.classList.remove('is-include', 'is-exclude');
            if (next === 'include') this.classList.add('is-include');
            if (next === 'exclude') this.classList.add('is-exclude');
            if (next === 'off') this.blur();
            updateCategoryHidden();
        });
    });

    function updateCategoryHidden() {
        const inc = [];
        const exc = [];
        document.querySelectorAll('.category-filter').forEach(function (cb) {
            if (cb.dataset.state === 'include') inc.push(cb.dataset.id);
            else if (cb.dataset.state === 'exclude') exc.push(cb.dataset.id);
        });
        const incEl = document.getElementById('catInclude');
        const excEl = document.getElementById('catExclude');
        if (incEl) incEl.value = inc.join(',');
        if (excEl) excEl.value = exc.join(',');
    }

    document.querySelectorAll('.tag-expand-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const container = this.closest('.tags-container');
            if (!container) return;
            container.querySelectorAll('.tag-hidden').forEach(function (el) {
                el.classList.toggle('d-none');
            });
            const opened = this.textContent.indexOf('▼') !== -1;
            this.textContent = opened ? '▲ свернуть' : '▼ ещё';
        });
    });

    const imageInput = document.getElementById('imageInput');
    const imagePreview = document.getElementById('imagePreview');
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                imagePreview.src = e.target.result;
                imagePreview.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    const ratingInput = document.querySelector('.rating-input');
    if (ratingInput) {
        const stars = ratingInput.querySelectorAll('.star');
        const valueField = document.getElementById('ratingValue');

        function paint(value) {
            stars.forEach(function (s) {
                const v = parseFloat(s.dataset.value);
                s.classList.toggle('active', value >= v);
            });
        }

        stars.forEach(function (star) {
            star.addEventListener('mousemove', function (e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const half = x < rect.width / 2;
                const val = parseFloat(this.dataset.value) - (half ? 0.5 : 0);
                paint(val);
            });

            star.addEventListener('click', function (e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const half = x < rect.width / 2;
                const val = parseFloat(this.dataset.value) - (half ? 0.5 : 0);
                if (valueField) valueField.value = val;
                paint(val);
                const form = document.getElementById('ratingForm');
                if (form) form.submit();
            });
        });

        ratingInput.addEventListener('mouseleave', function () {
            paint(parseFloat(ratingInput.dataset.current || 0));
        });

        paint(parseFloat(ratingInput.dataset.current || 0));
    }

    const deleteForm = document.getElementById('deleteAccountForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function (e) {
            if (!confirm('Удалить аккаунт? Это действие необратимо.')) {
                e.preventDefault();
            }
        });
    }

    const draftSelect = document.getElementById('draftSelect');
    const draftsDataEl = document.getElementById('draftsData');
    const articleIdField = document.getElementById('articleIdField');

    if (draftSelect && draftsDataEl && articleIdField) {
        const draftsData = JSON.parse(draftsDataEl.textContent);
        const fileInput = document.getElementById('imageInput');

        draftSelect.addEventListener('change', function () {
            const val = this.value;

            if (val === 'new') {
                articleIdField.value = '0';
                document.querySelector('[name="title"]').value = '';
                document.querySelector('[name="subtitle"]').value = '';
                document.querySelector('[name="content"]').value = '';
                document.querySelector('[name="category_id"]').value = '';
                document.querySelector('[name="tags"]').value = '';
                document.querySelector('[name="sources"]').value = '';

                const preview = document.getElementById('imagePreview');
                if (preview) {
                    preview.src = '';
                    preview.classList.add('d-none');
                }

                if (fileInput) {
                    fileInput.required = true;
                }
                return;
            }

            if (val === '') {
                return;
            }

            const draft = draftsData[val];
            if (!draft) {
                return;
            }

            articleIdField.value = val;
            document.querySelector('[name="title"]').value = draft.title;
            document.querySelector('[name="subtitle"]').value = draft.subtitle;
            document.querySelector('[name="content"]').value = draft.content;
            document.querySelector('[name="category_id"]').value = draft.category_id;
            document.querySelector('[name="tags"]').value = draft.tags;
            document.querySelector('[name="sources"]').value = draft.sources;

            const preview = document.getElementById('imagePreview');
            if (preview) {
                if (draft.image) {
                    preview.src = '/uploads/articles/' + draft.image;
                    preview.classList.remove('d-none');
                } else {
                    preview.src = '';
                    preview.classList.add('d-none');
                }
            }

            if (fileInput) {
                fileInput.required = !draft.image;
            }
        });
    }

    const chatContainer = document.getElementById('chatContainer');
    if (chatContainer) {
        const partnerId = chatContainer.dataset.partner;
        let sinceId = parseInt(chatContainer.dataset.since || '0', 10) || 0;
        let emptyState = chatContainer.querySelector('.chat-empty');
        let polling = false;

        chatContainer.scrollTop = chatContainer.scrollHeight;

        const chatForm = document.getElementById('chatForm');
        if (chatForm) {
            chatForm.scrollIntoView({ block: 'nearest' });
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function buildMessageHtml(msg) {
            const cls = msg.own ? 'own' : 'other';
            let html = '<div class="chat-message ' + cls + '" data-message-id="' + msg.id + '">';
            if (!msg.own) {
                html += '<div class="sender-name">' + escapeHtml(msg.sender_name) + '</div>';
            }
            html += '<div>' + msg.text_html + '</div>';
            html += '<div class="message-time">' + escapeHtml(msg.created_at) + '</div>';
            html += '</div>';
            return html;
        }

        function appendMessage(msg) {
            if (document.querySelector('.chat-message[data-message-id="' + msg.id + '"]')) {
                return;
            }
            const nearBottom = chatContainer.scrollHeight
                - chatContainer.scrollTop
                - chatContainer.clientHeight < 80;

            if (emptyState) {
                emptyState.remove();
                emptyState = null;
            }

            chatContainer.insertAdjacentHTML('beforeend', buildMessageHtml(msg));

            if (msg.id > sinceId) {
                sinceId = msg.id;
            }

            if (nearBottom) {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        }

        async function pollMessages() {
            if (polling) {
                return;
            }
            polling = true;

            try {
                const url = '/api/chat/?with=' + encodeURIComponent(partnerId) +
                    '&since=' + encodeURIComponent(sinceId) +
                    '&mark_read=1';
                const res = await fetch(url, { credentials: 'same-origin' });

                if (res.ok) {
                    const data = await res.json();
                    if (data.messages && data.messages.length) {
                        for (const msg of data.messages) {
                            appendMessage(msg);
                        }
                    }
                }
            } catch (e) {
            }

            polling = false;
            setTimeout(pollMessages, 2500);
        }

        pollMessages();

        const chatText = document.getElementById('chatText');

        if (chatForm && chatText) {
            chatForm.addEventListener('submit', async function (event) {
                event.preventDefault();

                const text = chatText.value.trim();
                if (text === '') {
                    return;
                }

                const formData = new FormData();
                formData.append('with', partnerId);
                formData.append('text', text);
                const csrfInput = chatForm.querySelector('[name="csrf_token"]');
                if (csrfInput) {
                    formData.append('csrf_token', csrfInput.value);
                }

                try {
                    const res = await fetch('/api/chat/send.php', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                    });

                    const data = await res.json();

                    if (data.ok) {
                        appendMessage({
                            id: data.id,
                            own: true,
                            sender_name: '',
                            text_html: data.text_html,
                            created_at: data.created_at,
                        });
                        chatText.value = '';
                        chatContainer.scrollTop = chatContainer.scrollHeight;
                    }
                } catch (e) {
                }
            });
        }
    }

    const filtersSidebar = document.getElementById('filtersSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (filtersSidebar && sidebarToggle) {
        const arrow = sidebarToggle.querySelector('.sidebar-toggle-arrow');
        const STORAGE_KEY = 'filtersSidebarCollapsed';

        function applyCollapsed(collapsed) {
            filtersSidebar.classList.toggle('collapsed', collapsed);
            if (arrow) {
                arrow.textContent = collapsed ? '▶' : '◀';
            }
        }

        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === '1' || (saved === null && window.innerWidth < 768)) {
            applyCollapsed(true);
        }

        sidebarToggle.addEventListener('click', function () {
            const next = !filtersSidebar.classList.contains('collapsed');
            applyCollapsed(next);
            localStorage.setItem(STORAGE_KEY, next ? '1' : '0');
        });
    }

    const feedContainer = document.querySelector('.feed-container');
    const viewButtons = document.querySelectorAll('[data-view]');

    if (feedContainer && viewButtons.length) {
        const STORAGE_KEY = 'feedView';

        function applyFeedView(view) {
            feedContainer.dataset.view = view;
            viewButtons.forEach(function (btn) {
                btn.classList.toggle('active', btn.dataset.view === view);
            });
        }

        const savedView = localStorage.getItem(STORAGE_KEY);
        if (savedView === 'list' || savedView === 'grid') {
            applyFeedView(savedView);
        }

        viewButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const view = this.dataset.view;
                applyFeedView(view);
                localStorage.setItem(STORAGE_KEY, view);
            });
        });
    }

    document.querySelectorAll('.subscribe-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const authorId = this.dataset.authorId;
            const subscribed = this.dataset.subscribed === '1';
            const action = subscribed ? 'unsubscribe' : 'subscribe';
            const csrf = this.dataset.csrf;

            const formData = new FormData();
            formData.append('action', action);
            formData.append('target_type', 'author');
            formData.append('target_id', authorId);
            formData.append('csrf_token', csrf);

            try {
                const res = await fetch('/api/subscribe.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                });

                const data = await res.json();

                if (data.ok) {
                    this.dataset.subscribed = data.subscribed ? '1' : '0';
                    this.textContent = data.subscribed ? 'Отписаться' : 'Отслеживать';

                    const item = this.closest('.author-item');
                    if (item) {
                        const countEl = item.querySelector('.subscribers-count');
                        if (countEl) {
                            countEl.textContent = data.subscribers_count;
                        }
                    }
                }
            } catch (e) {
            }
        });
    });

    const recTagsContainer = document.getElementById('recTagsContainer');
    const recTagsDataEl = document.getElementById('recTagsData');
    const recTagsAddForm = document.getElementById('recTagsAddForm');

    if (recTagsContainer && recTagsDataEl) {
        let recTags = [];
        try {
            recTags = JSON.parse(recTagsDataEl.textContent) || [];
        } catch (e) {
            recTags = [];
        }

        let recTagsExpanded = false;
        const REC_TAGS_VISIBLE = 18;
        const recTagsCsrf = recTagsContainer.dataset.csrf || '';

        function renderRecTags() {
            recTagsContainer.innerHTML = '';

            if (recTags.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'text-muted small mb-2';
                empty.textContent = 'Пока нет выбранных тегов.';
                recTagsContainer.appendChild(empty);
                return;
            }

            const grid = document.createElement('div');
            grid.className = 'rec-tags-grid';

            recTags.forEach(function (tag, i) {
                const item = document.createElement('div');
                item.className = 'rec-tag-item';
                item.dataset.tagId = tag.id;

                if (!recTagsExpanded && i >= REC_TAGS_VISIBLE) {
                    item.classList.add('d-none');
                }

                const badge = document.createElement('span');
                badge.className = 'badge bg-primary d-flex align-items-center';

                const nameEl = document.createElement('span');
                nameEl.className = 'rec-tag-name';
                nameEl.textContent = '#' + tag.name;

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'rec-tag-remove';
                removeBtn.dataset.tagId = tag.id;
                removeBtn.title = 'Удалить';
                removeBtn.textContent = '×';

                badge.appendChild(nameEl);
                badge.appendChild(removeBtn);
                item.appendChild(badge);
                grid.appendChild(item);
            });

            recTagsContainer.appendChild(grid);

            if (recTags.length > REC_TAGS_VISIBLE) {
                const moreBtn = document.createElement('button');
                moreBtn.type = 'button';
                moreBtn.className = 'btn btn-sm btn-outline-secondary mt-2';
                moreBtn.textContent = recTagsExpanded ? 'Скрыть' : 'Ещё';
                moreBtn.addEventListener('click', function () {
                    recTagsExpanded = !recTagsExpanded;
                    renderRecTags();
                });
                recTagsContainer.appendChild(moreBtn);
            }
        }

        renderRecTags();

        recTagsContainer.addEventListener('click', function (e) {
            const btn = e.target.closest('.rec-tag-remove');
            if (!btn) {
                return;
            }

            const tagId = btn.dataset.tagId;
            const formData = new FormData();
            formData.append('action', 'remove');
            formData.append('tag_id', tagId);
            formData.append('csrf_token', recTagsCsrf);

            fetch('/api/rec_tags.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.ok) {
                        recTags = data.tags;
                        renderRecTags();
                    }
                })
                .catch(function () { });
        });

        if (recTagsAddForm) {
            recTagsAddForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const input = recTagsAddForm.querySelector('[name="tags_input"]');
                const value = input.value.trim();
                if (value === '') {
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'add');
                formData.append('tags_input', value);
                formData.append('csrf_token', recTagsCsrf);

                fetch('/api/rec_tags.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.ok) {
                            recTags = data.tags;
                            renderRecTags();
                            input.value = '';
                        }
                    })
                    .catch(function () { });
            });
        }
    }

    const navbar = document.querySelector('body > nav.navbar');
    if (navbar) {
        function updateNavHeight() {
            document.documentElement.style.setProperty('--nav-height', navbar.offsetHeight + 'px');
        }

        updateNavHeight();
        window.addEventListener('resize', updateNavHeight);

        let lastY = window.scrollY || window.pageYOffset || 0;
        let ticking = false;

        window.addEventListener('scroll', function () {
            if (ticking) {
                return;
            }
            ticking = true;

            window.requestAnimationFrame(function () {
                const y = window.scrollY || window.pageYOffset || 0;
                const navHeight = navbar.offsetHeight;

                if (y > lastY && y > navHeight) {
                    navbar.classList.add('navbar-hidden');
                } else if (y < lastY) {
                    navbar.classList.remove('navbar-hidden');
                }

                lastY = y;
                ticking = false;
            });
        }, { passive: true });
    }

    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-bs-theme') === 'dark'
                ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    }

})();