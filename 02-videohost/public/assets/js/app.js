(() => {
    const body = document.body;
    const csrfToken = body.dataset.csrf || '';
    const isLoggedIn = body.dataset.loggedIn === '1';

    // Вспомогательные функции
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function showToast(message, type = 'success') {
        const stack = document.getElementById('toastStack');
        if (!stack) return;
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.textContent = message;
        stack.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            el.style.transition = 'opacity 200ms cubic-bezier(0.22, 1, 0.36, 1), transform 200ms cubic-bezier(0.22, 1, 0.36, 1)';
            setTimeout(() => el.remove(), 220);
        }, 3200);
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.hidden = false;
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.hidden = true;
    }

    function openAuthPrompt(reason) {
        const text = document.getElementById('authPromptText');
        if (text && reason) text.textContent = reason;
        openModal('authPromptModal');
    }

    async function apiPost(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ ...payload, csrf_token: csrfToken }),
        });
        const data = await res.json().catch(() => ({ ok: false, error: 'Ошибка чтения ответа сервера' }));
        return { status: res.status, data };
    }

    // Мобильное меню
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mainNav = document.getElementById('mainNav');
    if (mobileMenuBtn && mainNav) {
        mobileMenuBtn.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            mobileMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Закрытие уведомлений (flash)
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });

    // Модальные окна
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.hidden = true;
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop:not([hidden])').forEach((m) => {
                m.hidden = true;
            });
        }
    });

    document.querySelectorAll('.js-auth-prompt').forEach((btn) => {
        btn.addEventListener('click', () => openAuthPrompt(btn.dataset.reason));
    });

    // Быстрое заполнение демо-аккаунта на форме входа
    document.querySelectorAll('.js-fill-login').forEach((btn) => {
        btn.addEventListener('click', () => {
            const loginInput = document.getElementById('loginInput');
            const passInput = document.getElementById('passwordInput');
            if (loginInput && passInput) {
                loginInput.value = btn.dataset.login || '';
                passInput.value = btn.dataset.pass || '';
                showToast('Данные подставлены. Нажмите «Войти»', 'success');
            }
        });
    });

    // Подтверждение возраста 18+
    const confirmAgeBtn = document.getElementById('confirmAgeBtn');
    const ageGateOverlay = document.getElementById('ageGateOverlay');
    if (confirmAgeBtn && ageGateOverlay) {
        confirmAgeBtn.addEventListener('click', () => {
            ageGateOverlay.hidden = true;
            const player = document.getElementById('videoPlayer');
            if (player && typeof player.play === 'function') {
                player.play().catch(() => {});
            }
        });
    }

    // Лайки и дизлайки
    document.querySelectorAll('.js-react-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!isLoggedIn) {
                openAuthPrompt('Войдите в аккаунт, чтобы оценивать видеоролики');
                return;
            }
            const group = btn.closest('.reaction-group');
            const videoId = Number(group?.dataset.videoId || 0);
            const reaction = Number(btn.dataset.reaction || 0);
            if (!videoId || !reaction) return;

            btn.disabled = true;
            try {
                const { data } = await apiPost('/api/react.php', { video_id: videoId, reaction });
                if (!data.ok) {
                    if (data.login_required) {
                        openAuthPrompt(data.error);
                    } else {
                        showToast(data.error || 'Не удалось сохранить реакцию', 'danger');
                    }
                    return;
                }
                const likesEl = document.getElementById('likesCount');
                const dislikesEl = document.getElementById('dislikesCount');
                if (likesEl) likesEl.textContent = String(data.likes);
                if (dislikesEl) dislikesEl.textContent = String(data.dislikes);

                group.querySelectorAll('.js-react-btn').forEach((b) => {
                    b.classList.remove('active-like', 'active-dislike');
                    const r = Number(b.dataset.reaction);
                    if (data.user_reaction === 1 && r === 1) b.classList.add('active-like');
                    if (data.user_reaction === -1 && r === -1) b.classList.add('active-dislike');
                });
            } catch {
                showToast('Ошибка сети при отправке реакции', 'danger');
            } finally {
                btn.disabled = false;
            }
        });
    });

    // Добавление комментария
    const commentForm = document.getElementById('commentForm');
    if (commentForm) {
        commentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const videoId = Number(commentForm.dataset.videoId || 0);
            const textarea = document.getElementById('commentBody');
            const submitBtn = document.getElementById('commentSubmitBtn');
            const text = (textarea?.value || '').trim();
            if (text.length < 2) {
                showToast('Введите хотя бы 2 символа', 'warning');
                return;
            }
            submitBtn.disabled = true;
            try {
                const { data } = await apiPost('/api/comment.php', {
                    action: 'add',
                    video_id: videoId,
                    body: text,
                });
                if (!data.ok) {
                    if (data.login_required) openAuthPrompt(data.error);
                    else showToast(data.error || 'Не удалось добавить комментарий', 'danger');
                    return;
                }

                const list = document.getElementById('commentsList');
                document.getElementById('emptyCommentsHint')?.remove();
                const c = data.comment;
                const roleBadge = c.author_role === 'admin'
                    ? '<span class="role-tag role-admin">Редактор</span>'
                    : '';
                const bodyHtml = escapeHtml(c.body).replace(/\n/g, '<br>');
                const article = document.createElement('article');
                article.className = 'comment-item';
                article.id = `comment-${c.id}`;
                article.innerHTML = `
                    <span class="avatar avatar-sm" style="background: ${escapeHtml(c.author_color)}">${escapeHtml(c.initials)}</span>
                    <div class="comment-content">
                        <div class="comment-meta">
                            <strong>${escapeHtml(c.author_name)}</strong>
                            ${roleBadge}
                            <span class="mono muted tiny">${escapeHtml(c.time_ago)}</span>
                            <button type="button" class="comment-delete-btn js-delete-comment" data-comment-id="${Number(c.id)}" title="Удалить комментарий">Удалить</button>
                        </div>
                        <div class="comment-body">${bodyHtml}</div>
                    </div>
                `;
                list?.prepend(article);
                textarea.value = '';
                const countEl = document.getElementById('commentsCount');
                if (countEl) countEl.textContent = String(data.count);
                showToast('Комментарий добавлен', 'success');
            } catch {
                showToast('Ошибка сети при отправке комментария', 'danger');
            } finally {
                submitBtn.disabled = false;
            }
        });
    }

    // Удаление комментария
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-delete-comment');
        if (!btn) return;
        const commentId = Number(btn.dataset.commentId || 0);
        if (!commentId) return;
        if (!confirm('Удалить этот комментарий?')) return;

        btn.disabled = true;
        try {
            const { data } = await apiPost('/api/comment.php', {
                action: 'delete',
                comment_id: commentId,
            });
            if (!data.ok) {
                showToast(data.error || 'Не удалось удалить комментарий', 'danger');
                btn.disabled = false;
                return;
            }
            const targetSelector = btn.dataset.removeRow || `#comment-${commentId}`;
            document.querySelector(targetSelector)?.remove();
            const countEl = document.getElementById('commentsCount');
            if (countEl && typeof data.count === 'number') {
                countEl.textContent = String(data.count);
            }
            showToast('Комментарий удалён', 'success');
        } catch {
            showToast('Ошибка сети при удалении комментария', 'danger');
            btn.disabled = false;
        }
    });

    // Удаление ролика
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-delete-video');
        if (!btn) return;
        const videoId = Number(btn.dataset.videoId || 0);
        if (!videoId) return;
        if (!confirm('Удалить этот видеоролик безвозвратно?')) return;

        btn.disabled = true;
        try {
            const { data } = await apiPost('/api/video_delete.php', { video_id: videoId });
            if (!data.ok) {
                showToast(data.error || 'Не удалось удалить видео', 'danger');
                btn.disabled = false;
                return;
            }
            if (btn.dataset.redirect) {
                window.location.href = btn.dataset.redirect;
                return;
            }
            if (btn.dataset.removeRow) {
                document.querySelector(btn.dataset.removeRow)?.remove();
            }
            showToast('Видеоролик удалён', 'success');
        } catch {
            showToast('Ошибка сети при удалении видео', 'danger');
            btn.disabled = false;
        }
    });

    // Модальное окно смены статуса в админке
    document.querySelectorAll('.js-open-restrict').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('restrictVideoId').value = btn.dataset.videoId || '';
            document.getElementById('restrictVideoTitle').textContent = btn.dataset.title || '';
            document.getElementById('restrictStatus').value = btn.dataset.status || 'active';
            document.getElementById('restrictReason').value = btn.dataset.reason || '';
            openModal('restrictModal');
        });
    });

    const restrictForm = document.getElementById('restrictForm');
    if (restrictForm) {
        restrictForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const videoId = Number(document.getElementById('restrictVideoId').value);
            const status = document.getElementById('restrictStatus').value;
            const reason = document.getElementById('restrictReason').value.trim();
            const saveBtn = document.getElementById('restrictSaveBtn');
            saveBtn.disabled = true;
            try {
                const { data } = await apiPost('/api/admin_restrict.php', {
                    video_id: videoId,
                    status,
                    reason,
                });
                if (!data.ok) {
                    showToast(data.error || 'Не удалось обновить статус', 'danger');
                    return;
                }
                const badgeEl = document.getElementById(`status-badge-${videoId}`);
                if (badgeEl) {
                    badgeEl.className = `status-stamp ${data.status_class}`;
                    badgeEl.textContent = data.status_short;
                }
                const reasonEl = document.getElementById(`status-reason-${videoId}`);
                if (reasonEl) reasonEl.textContent = data.reason || '';

                const triggerBtn = document.querySelector(`.js-open-restrict[data-video-id="${videoId}"]`);
                if (triggerBtn) {
                    triggerBtn.dataset.status = data.status;
                    triggerBtn.dataset.reason = data.reason || '';
                }

                if (data.stats) {
                    const activeEl = document.getElementById('kpiActiveVideos');
                    const restEl = document.getElementById('kpiRestrictedVideos');
                    const bdEl = document.getElementById('kpiRestrictedBreakdown');
                    if (activeEl) activeEl.textContent = String(data.stats.active_videos);
                    if (restEl) restEl.textContent = String(data.stats.restricted_videos);
                    if (bdEl) {
                        bdEl.textContent = `18+: ${data.stats.age18_videos} · Скрыто: ${data.stats.hidden_videos} · Блок: ${data.stats.blocked_videos}`;
                    }
                }

                closeModal('restrictModal');
                showToast(`Статус обновлён: ${data.status_label}`, 'success');
            } catch {
                showToast('Ошибка сети при сохранении статуса', 'danger');
            } finally {
                saveBtn.disabled = false;
            }
        });
    }

    // Загрузка видео: drag-and-drop и прогресс через XHR
    const dropzone = document.getElementById('videoDropzone');
    const videoInput = document.getElementById('videoDropInput');
    const dropText = document.getElementById('videoDropText');

    function updateDropLabel(file) {
        if (!dropText || !file) return;
        const sizeMb = (file.size / (1024 * 1024)).toFixed(1);
        dropText.innerHTML = `<strong>Выбран файл: ${escapeHtml(file.name)}</strong><span class="muted small">${sizeMb} МБ · нажмите, чтобы заменить</span>`;
    }

    if (dropzone && videoInput) {
        videoInput.addEventListener('change', () => {
            if (videoInput.files?.[0]) updateDropLabel(videoInput.files[0]);
        });
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('dragover');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer?.files;
            if (files && files.length > 0) {
                videoInput.files = files;
                updateDropLabel(files[0]);
            }
        });
    }

    const thumbInput = document.getElementById('thumbInput');
    const thumbPreview = document.getElementById('thumbPreview');
    const thumbPreviewImg = document.getElementById('thumbPreviewImg');
    if (thumbInput && thumbPreview && thumbPreviewImg) {
        thumbInput.addEventListener('change', () => {
            const file = thumbInput.files?.[0];
            if (!file) {
                thumbPreview.hidden = true;
                return;
            }
            const reader = new FileReader();
            reader.onload = () => {
                thumbPreviewImg.src = String(reader.result);
                thumbPreview.hidden = false;
            };
            reader.readAsDataURL(file);
        });
    }

    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', (e) => {
            if (!window.FormData || !window.XMLHttpRequest) return;
            e.preventDefault();
            const errBox = document.getElementById('uploadErrorBox');
            const progressWrap = document.getElementById('uploadProgress');
            const progressFill = document.getElementById('uploadProgressFill');
            const progressLabel = document.getElementById('uploadProgressLabel');
            const submitBtn = document.getElementById('uploadSubmitBtn');

            errBox.hidden = true;
            progressWrap.hidden = false;
            progressFill.style.width = '0%';
            progressLabel.textContent = 'Загрузка: 0%';
            submitBtn.disabled = true;

            const xhr = new XMLHttpRequest();
            xhr.open('POST', uploadForm.action, true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.onprogress = (ev) => {
                if (ev.lengthComputable) {
                    const pct = Math.round((ev.loaded / ev.total) * 100);
                    progressFill.style.width = `${pct}%`;
                    progressLabel.textContent = pct < 100 ? `Загрузка: ${pct}%` : 'Обработка на сервере';
                }
            };

            xhr.onload = () => {
                let data = {};
                try {
                    data = JSON.parse(xhr.responseText);
                } catch {
                    data = { ok: false, error: 'Неожиданный ответ сервера' };
                }
                if (xhr.status >= 200 && xhr.status < 300 && data.ok) {
                    window.location.href = data.redirect || '/index.php';
                    return;
                }
                errBox.textContent = data.error || 'Ошибка загрузки видео';
                errBox.hidden = false;
                progressWrap.hidden = true;
                submitBtn.disabled = false;
            };

            xhr.onerror = () => {
                errBox.textContent = 'Сетевая ошибка при загрузке файла';
                errBox.hidden = false;
                progressWrap.hidden = true;
                submitBtn.disabled = false;
            };

            xhr.send(new FormData(uploadForm));
        });
    }
})();
