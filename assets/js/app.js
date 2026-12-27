/**
 * FlowDesk Kurumsal - İstemci Tarafı Etkileşim ve Kanban Sürükle-Bırak Motoru
 *
 * - Modern Web Guidance uyumlu <meta name="color-scheme"> tema değiştirici
 * - Top-layer <dialog> açılış/kapanış animasyonu & closedby="any" fallback
 * - Pointer Capture tabanlı Kanban sütunlar arası sürükle-bırak + FLIP yay fiziği
 * - Stagger giriş indeksleri, KPI sayaç animasyonu ve klavye kısayolları (/, N, Esc)
 * - Görev detay, alt görev, yorum ve hareket geçmişi AJAX senkronizasyonu (sıfır innerHTML)
 * - Etkileşim sonrası form doğrulama (:user-invalid + aria-invalid eşitlemesi)
 */
(() => {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.content : '';
    const announcer = document.getElementById('a11yAnnouncer');
    const toastStack = document.getElementById('toastStack');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function announce(text) {
        if (!announcer) return;
        announcer.textContent = '';
        window.setTimeout(() => {
            announcer.textContent = text;
        }, 120);
    }

    function showToast(message, isError = false) {
        if (!toastStack) return;
        const item = document.createElement('div');
        item.className = 'toast-item' + (isError ? ' toast-error' : '');
        item.textContent = message;
        toastStack.appendChild(item);
        window.setTimeout(() => {
            item.remove();
        }, 3400);
    }

    async function apiPost(payload) {
        const res = await fetch('api/kanban_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ ...payload, csrf_token: csrfToken })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.message || 'İşlem sırasında bir hata oluştu.');
        }
        return data;
    }

    // ========================================================================
    // 0. STAGGER GİRİŞ İNDEKSLERİ & KPI SAYAÇ ANİMASYONU
    // ========================================================================
    function applyStaggerDelays() {
        document.querySelectorAll('.kpi-card').forEach((el, idx) => {
            el.style.setProperty('--stagger', String(idx));
        });
        document.querySelectorAll('.project-card').forEach((el, idx) => {
            el.style.setProperty('--stagger', String(Math.min(idx, 6)));
        });
        document.querySelectorAll('.kanban-task-list').forEach((list) => {
            list.querySelectorAll('.kanban-card').forEach((card, idx) => {
                card.style.setProperty('--stagger', String(Math.min(idx, 6)));
            });
        });
    }

    function animateKpiCounters() {
        if (prefersReducedMotion) return;
        document.querySelectorAll('[data-count-to]').forEach((el) => {
            const target = Number(el.getAttribute('data-count-to'));
            if (!Number.isFinite(target) || target <= 0) return;
            const prefix = el.getAttribute('data-count-prefix') || '';
            const suffix = el.getAttribute('data-count-suffix') || '';
            const duration = 520;
            const start = performance.now();

            const tick = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                const current = Math.round(eased * target);
                el.textContent = `${prefix}${current}${suffix}`;
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = `${prefix}${target}${suffix}`;
                }
            };
            requestAnimationFrame(tick);
        });
    }

    applyStaggerDelays();
    animateKpiCounters();

    // ========================================================================
    // 1. AÇIK / KOYU TEMA DEĞİŞTİRİCİ (<meta name="color-scheme">)
    // ========================================================================
    const metaScheme = document.querySelector('meta[name="color-scheme"]');
    const themeToggleBtn = document.getElementById('themeToggleBtn');

    if (themeToggleBtn && metaScheme) {
        themeToggleBtn.addEventListener('click', () => {
            const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const systemScheme = systemDark ? 'dark' : 'light';
            let stored = null;
            try {
                stored = localStorage.getItem('color-scheme');
            } catch (e) {}

            const currentRendered = (stored === 'dark' || stored === 'light') ? stored : systemScheme;
            const targetScheme = currentRendered === 'dark' ? 'light' : 'dark';

            try {
                if (targetScheme === systemScheme) {
                    localStorage.removeItem('color-scheme');
                    metaScheme.content = 'light dark';
                } else {
                    localStorage.setItem('color-scheme', targetScheme);
                    metaScheme.content = targetScheme;
                }
            } catch (e) {
                metaScheme.content = targetScheme;
            }

            announce(targetScheme === 'dark' ? 'Koyu tema etkinleştirildi.' : 'Açık tema etkinleştirildi.');
        });

        window.addEventListener('storage', (e) => {
            if (e.key === 'color-scheme') {
                metaScheme.content = e.newValue ?? 'light dark';
            }
        });
    }

    // ========================================================================
    // 2. MOBİL KENAR ÇUBUĞU VE FLASH BİLDİRİM KAPATMA
    // ========================================================================
    const sidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    function toggleSidebar(open) {
        if (!sidebar || !sidebarBackdrop) return;
        sidebar.classList.toggle('is-open', open);
        sidebarBackdrop.hidden = !open;
        sidebarOpenBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    sidebarOpenBtn?.addEventListener('click', () => toggleSidebar(true));
    sidebarCloseBtn?.addEventListener('click', () => toggleSidebar(false));
    sidebarBackdrop?.addEventListener('click', () => toggleSidebar(false));

    document.addEventListener('click', (e) => {
        const flashBtn = e.target.closest('[data-dismiss-flash]');
        if (flashBtn) {
            flashBtn.closest('.flash-alert')?.remove();
        }
    });

    // ========================================================================
    // 3. ŞİFRE GÖSTER/GİZLE VE HIZLI DEMO HESAP DOLDURUCU
    // ========================================================================
    document.addEventListener('click', (e) => {
        const pwdBtn = e.target.closest('[data-toggle-password]');
        if (pwdBtn) {
            const targetId = pwdBtn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (input) {
                const reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                pwdBtn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                pwdBtn.textContent = reveal ? 'Gizle' : 'Göster';
            }
            return;
        }

        const demoBtn = e.target.closest('[data-fill-email]');
        if (demoBtn) {
            const emailEl = document.getElementById('email');
            const passEl = document.getElementById('password');
            if (emailEl && passEl) {
                emailEl.value = demoBtn.getAttribute('data-fill-email') || '';
                passEl.value = demoBtn.getAttribute('data-fill-pass') || '';
                emailEl.dispatchEvent(new Event('input', { bubbles: true }));
                passEl.dispatchEvent(new Event('input', { bubbles: true }));
                passEl.focus();
            }
        }
    });

    // ========================================================================
    // 4. NATIVE <dialog> YÖNETİMİ, ANİMASYONLU KAPANIŞ & closedby FALLBACK
    // ========================================================================
    let supportsDisplayTransition;
    function canTransitionDisplay() {
        if (supportsDisplayTransition !== undefined) return supportsDisplayTransition;
        if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
            return false;
        }
        const probe = document.createElement('div');
        probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
        document.body.appendChild(probe);
        getComputedStyle(probe).display;
        probe.style.display = 'none';
        supportsDisplayTransition = getComputedStyle(probe).display === 'block';
        probe.remove();
        return supportsDisplayTransition;
    }

    function supportsTopLayerExit() {
        return Boolean(window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay());
    }

    async function closeTopLayer(dialog) {
        if (!dialog || !dialog.open) return;
        if (!supportsTopLayerExit()) {
            dialog.setAttribute('data-closing', '');
            const animations = dialog.getAnimations ? dialog.getAnimations({ subtree: true }) : [];
            if (animations.length > 0) {
                await Promise.race([
                    Promise.allSettled(animations.map((a) => a.finished)),
                    new Promise((r) => window.setTimeout(r, 400)),
                ]);
            }
            if (!dialog.hasAttribute('data-closing')) return;
            dialog.removeAttribute('data-closing');
        }
        dialog.close();
    }

    document.querySelectorAll('dialog.app-dialog').forEach((dlg) => {
        dlg.addEventListener('cancel', (event) => {
            event.preventDefault();
            closeTopLayer(dlg);
        });
    });

    if (typeof HTMLDialogElement !== 'undefined' && !('closedBy' in HTMLDialogElement.prototype)) {
        document.querySelectorAll('dialog[closedby="any"]').forEach((dlg) => {
            dlg.addEventListener('click', (event) => {
                if (event.target !== dlg) return;
                const rect = dlg.getBoundingClientRect();
                const inside = (
                    rect.top <= event.clientY &&
                    event.clientY <= rect.top + rect.height &&
                    rect.left <= event.clientX &&
                    event.clientX <= rect.left + rect.width
                );
                if (!inside) {
                    closeTopLayer(dlg);
                }
            });
        });
    }

    document.addEventListener('click', (e) => {
        const closeBtn = e.target.closest('[data-close-dialog]');
        if (closeBtn) {
            const id = closeBtn.getAttribute('data-close-dialog');
            const dlg = id ? document.getElementById(id) : null;
            if (dlg) closeTopLayer(dlg);
        }
    });

    // Görev Oluştur / Düzenle / Sil Modalları
    const taskFormDialog = document.getElementById('taskFormDialog');
    const deleteTaskDialog = document.getElementById('deleteTaskDialog');

    function openCreateTaskModal(defaultStatus = 'todo') {
        if (!taskFormDialog) return;
        const form = document.getElementById('taskCrudForm');
        form?.reset();
        document.getElementById('taskFormTitle').textContent = 'Yeni Görev Oluştur';
        document.getElementById('tf_action').value = 'create_task';
        document.getElementById('tf_task_id').value = '0';
        document.getElementById('tf_durum').value = defaultStatus;
        document.getElementById('tf_submit_btn').textContent = 'Görevi Oluştur';
        const subGroup = document.getElementById('tf_subtasks_group');
        if (subGroup) subGroup.hidden = false;
        taskFormDialog.removeAttribute('data-closing');
        taskFormDialog.showModal();
    }

    document.addEventListener('click', (e) => {
        const createBtn = e.target.closest('[data-open-create-task]');
        if (createBtn && taskFormDialog) {
            openCreateTaskModal(createBtn.getAttribute('data-open-create-task') || 'todo');
            return;
        }

        const editBtn = e.target.closest('[data-open-edit]');
        if (editBtn && taskFormDialog) {
            try {
                const data = JSON.parse(editBtn.getAttribute('data-open-edit') || '{}');
                document.getElementById('taskFormTitle').textContent = 'Görevi Düzenle';
                document.getElementById('tf_action').value = 'update_task';
                document.getElementById('tf_task_id').value = String(data.id || 0);
                document.getElementById('tf_proje').value = String(data.proje_id || '');
                document.getElementById('tf_atanan').value = data.atanan_id !== '' ? String(data.atanan_id) : '';
                document.getElementById('tf_baslik').value = data.baslik || '';
                document.getElementById('tf_aciklama').value = data.aciklama || '';
                document.getElementById('tf_durum').value = data.durum || 'todo';
                document.getElementById('tf_oncelik').value = data.oncelik || 'orta';
                document.getElementById('tf_etiket').value = data.etiket || 'Genel';
                document.getElementById('tf_saat').value = String(data.tahmini_saat || 2);
                document.getElementById('tf_tarih').value = data.son_tarih || '';
                document.getElementById('tf_submit_btn').textContent = 'Değişiklikleri Kaydet';
                const subGroup = document.getElementById('tf_subtasks_group');
                if (subGroup) subGroup.hidden = true;
                taskFormDialog.removeAttribute('data-closing');
                taskFormDialog.showModal();
            } catch (err) {
                showToast('Görev düzenleme verisi okunamadı.', true);
            }
            return;
        }

        const delBtn = e.target.closest('[data-open-delete]');
        if (delBtn && deleteTaskDialog) {
            document.getElementById('del_task_id').value = delBtn.getAttribute('data-open-delete') || '0';
            document.getElementById('del_task_title').textContent = delBtn.getAttribute('data-delete-title') || 'Seçili görev';
            deleteTaskDialog.removeAttribute('data-closing');
            deleteTaskDialog.showModal();
        }
    });

    // Proje Modalları (projeler.php)
    const projectFormDialog = document.getElementById('projectFormDialog');
    const deleteProjectDialog = document.getElementById('deleteProjectDialog');

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-open-create-project]') && projectFormDialog) {
            document.getElementById('projectCrudForm')?.reset();
            document.getElementById('prjDialogTitle').textContent = 'Yeni Kurumsal Proje Oluştur';
            document.getElementById('pf_action').value = 'create_project';
            document.getElementById('pf_id').value = '0';
            document.getElementById('pf_submit').textContent = 'Projeyi Oluştur';
            projectFormDialog.removeAttribute('data-closing');
            projectFormDialog.showModal();
            return;
        }

        const editPrjBtn = e.target.closest('[data-edit-project]');
        if (editPrjBtn && projectFormDialog) {
            const p = JSON.parse(editPrjBtn.getAttribute('data-edit-project') || '{}');
            document.getElementById('prjDialogTitle').textContent = 'Projeyi Düzenle';
            document.getElementById('pf_action').value = 'update_project';
            document.getElementById('pf_id').value = String(p.id || 0);
            document.getElementById('pf_kod').value = p.kod || '';
            document.getElementById('pf_durum').value = p.durum || 'aktif';
            document.getElementById('pf_baslik').value = p.baslik || '';
            document.getElementById('pf_aciklama').value = p.aciklama || '';
            document.getElementById('pf_baslangic').value = p.baslangic_tarihi || '';
            document.getElementById('pf_bitis').value = p.bitis_tarihi || '';
            const radio = projectFormDialog.querySelector(`input[name="renk"][value="${p.renk}"]`);
            if (radio) radio.checked = true;
            document.getElementById('pf_submit').textContent = 'Değişiklikleri Kaydet';
            projectFormDialog.removeAttribute('data-closing');
            projectFormDialog.showModal();
            return;
        }

        const delPrjBtn = e.target.closest('[data-delete-project]');
        if (delPrjBtn && deleteProjectDialog) {
            document.getElementById('del_prj_id').value = delPrjBtn.getAttribute('data-delete-project') || '0';
            document.getElementById('del_prj_title').textContent = delPrjBtn.getAttribute('data-delete-project-title') || 'Seçili proje';
            deleteProjectDialog.removeAttribute('data-closing');
            deleteProjectDialog.showModal();
        }
    });

    // Kullanıcı Modalları (kullanicilar.php - Admin)
    const userFormDialog = document.getElementById('userFormDialog');
    const deleteUserDialog = document.getElementById('deleteUserDialog');

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-open-create-user]') && userFormDialog) {
            document.getElementById('userCrudForm')?.reset();
            document.getElementById('usrDialogTitle').textContent = 'Yeni Kullanıcı Hesabı Oluştur';
            document.getElementById('uf_action').value = 'create_user';
            document.getElementById('uf_id').value = '0';
            document.getElementById('uf_aktif').checked = true;
            const pwdInput = document.getElementById('uf_password');
            pwdInput.required = true;
            document.getElementById('uf_pwd_label').textContent = 'Şifre *';
            document.getElementById('uf_pwd_hint').textContent = 'En az 8 karakter; büyük harf, küçük harf ve rakam içermelidir.';
            document.getElementById('uf_submit').textContent = 'Kullanıcıyı Oluştur';
            userFormDialog.removeAttribute('data-closing');
            userFormDialog.showModal();
            return;
        }

        const editUsrBtn = e.target.closest('[data-edit-user]');
        if (editUsrBtn && userFormDialog) {
            const u = JSON.parse(editUsrBtn.getAttribute('data-edit-user') || '{}');
            document.getElementById('usrDialogTitle').textContent = 'Kullanıcı ve Rol Bilgilerini Düzenle';
            document.getElementById('uf_action').value = 'update_user';
            document.getElementById('uf_id').value = String(u.id || 0);
            document.getElementById('uf_ad').value = u.ad_soyad || '';
            document.getElementById('uf_eposta').value = u.eposta || '';
            document.getElementById('uf_departman').value = u.departman || 'Yazılım Geliştirme';
            document.getElementById('uf_unvan').value = u.unvan || '';
            document.getElementById('uf_rol').value = u.rol || 'kullanici';
            document.getElementById('uf_aktif').checked = Boolean(u.aktif);
            const pwdInput = document.getElementById('uf_password');
            pwdInput.value = '';
            pwdInput.required = false;
            document.getElementById('uf_pwd_label').textContent = 'Yeni Şifre (Değiştirmek istemiyorsanız boş bırakın)';
            document.getElementById('uf_pwd_hint').textContent = 'Doldurulursa yeni şifre password_hash() ile güncellenir.';
            const radio = userFormDialog.querySelector(`input[name="avatar_renk"][value="${u.avatar_renk}"]`);
            if (radio) radio.checked = true;
            document.getElementById('uf_submit').textContent = 'Güncellemeleri Kaydet';
            userFormDialog.removeAttribute('data-closing');
            userFormDialog.showModal();
            return;
        }

        const delUsrBtn = e.target.closest('[data-delete-user]');
        if (delUsrBtn && deleteUserDialog) {
            document.getElementById('del_usr_id').value = delUsrBtn.getAttribute('data-delete-user') || '0';
            document.getElementById('del_usr_name').textContent = delUsrBtn.getAttribute('data-delete-user-name') || 'Seçili kullanıcı';
            deleteUserDialog.removeAttribute('data-closing');
            deleteUserDialog.showModal();
        }
    });

    // ========================================================================
    // 5. ÜRETKENLİK KLAVYE KISAYOLLARI (/, N, ESC)
    // ========================================================================
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar?.classList.contains('is-open')) {
            toggleSidebar(false);
            return;
        }

        const target = e.target;
        const isTyping = target && target.matches && target.matches('input, textarea, select, [contenteditable="true"]');
        if (isTyping || e.ctrlKey || e.metaKey || e.altKey) return;

        const hasOpenModal = Boolean(document.querySelector('dialog[open]'));
        if (hasOpenModal) return;

        if (e.key === '/') {
            const searchEl = document.getElementById('filter_q')
                || document.getElementById('log_q')
                || document.getElementById('usr_q');
            if (searchEl) {
                e.preventDefault();
                searchEl.focus();
                searchEl.select?.();
            }
        } else if ((e.key === 'n' || e.key === 'N') && taskFormDialog) {
            e.preventDefault();
            openCreateTaskModal('todo');
        }
    });

    // ========================================================================
    // 6. GÖREV DETAY, ALT GÖREVLER VE HAREKET GEÇMİŞİ MODALI
    // ========================================================================
    const taskDetailDialog = document.getElementById('taskDetailDialog');
    let activeDetailTaskId = 0;
    let activeDetailCanModify = false;

    function updateCardSubtaskBar(taskId, doneCount, totalCount) {
        const subText = document.querySelector(`[data-card-subtext="${taskId}"]`);
        const subFill = document.querySelector(`[data-card-subfill="${taskId}"]`);
        if (subText && subFill) {
            subText.textContent = `${doneCount}/${totalCount}`;
            const pct = totalCount > 0 ? Math.round((doneCount / totalCount) * 100) : 0;
            subFill.style.width = `${pct}%`;
        }
    }

    function renderSubtasks(subtasks) {
        const list = document.getElementById('detSubtaskList');
        const counter = document.getElementById('detSubtaskCounter');
        if (!list || !counter) return;

        list.textContent = '';
        const doneCount = subtasks.filter((s) => s.tamamlandi).length;
        counter.textContent = `${doneCount}/${subtasks.length}`;
        updateCardSubtaskBar(activeDetailTaskId, doneCount, subtasks.length);

        if (subtasks.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'hint';
            empty.textContent = 'Bu görev için henüz alt kontrol adımı eklenmemiş.';
            list.appendChild(empty);
            return;
        }

        subtasks.forEach((sub) => {
            const li = document.createElement('li');
            li.className = 'subtask-item' + (sub.tamamlandi ? ' is-done' : '');

            const label = document.createElement('label');
            const chk = document.createElement('input');
            chk.type = 'checkbox';
            chk.checked = Boolean(sub.tamamlandi);
            chk.disabled = !activeDetailCanModify;
            chk.addEventListener('change', async () => {
                try {
                    await apiPost({ action: 'toggle_subtask', subtask_id: sub.id });
                    await loadTaskDetails(activeDetailTaskId, false);
                } catch (err) {
                    chk.checked = !chk.checked;
                    showToast(err.message, true);
                }
            });

            const span = document.createElement('span');
            span.textContent = sub.baslik;
            label.append(chk, span);
            li.appendChild(label);

            if (activeDetailCanModify) {
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'card-icon-btn card-icon-danger';
                delBtn.title = 'Alt görevi sil';
                delBtn.setAttribute('aria-label', `${sub.baslik} alt görevini sil`);
                delBtn.textContent = '×';
                delBtn.addEventListener('click', async () => {
                    try {
                        await apiPost({ action: 'delete_subtask', subtask_id: sub.id });
                        await loadTaskDetails(activeDetailTaskId, false);
                    } catch (err) {
                        showToast(err.message, true);
                    }
                });
                li.appendChild(delBtn);
            }

            list.appendChild(li);
        });
    }

    function renderComments(comments) {
        const container = document.getElementById('detCommentList');
        if (!container) return;
        container.textContent = '';

        if (comments.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'hint';
            empty.textContent = 'Henüz yorum yazılmamış. İlk teknik notu siz ekleyebilirsiniz.';
            container.appendChild(empty);
            return;
        }

        comments.forEach((c) => {
            const card = document.createElement('article');
            card.className = 'comment-card';

            const head = document.createElement('div');
            head.className = 'comment-head';

            const userWrap = document.createElement('div');
            userWrap.className = 'user-inline';

            const av = document.createElement('span');
            av.className = 'avatar avatar-xs';
            av.style.setProperty('--avatar-bg', c.avatar_renk || '#27272a');
            av.textContent = c.initials || 'KU';

            const nameEl = document.createElement('strong');
            nameEl.textContent = c.ad_soyad;
            userWrap.append(av, nameEl);

            const rightWrap = document.createElement('div');
            rightWrap.className = 'user-inline';
            const dateEl = document.createElement('small');
            dateEl.className = 'hint';
            dateEl.textContent = c.tarih_tr;
            rightWrap.appendChild(dateEl);

            if (c.can_delete) {
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'card-icon-btn card-icon-danger';
                delBtn.title = 'Yorumu sil';
                delBtn.textContent = '×';
                delBtn.addEventListener('click', async () => {
                    try {
                        await apiPost({ action: 'delete_comment', comment_id: c.id });
                        await loadTaskDetails(activeDetailTaskId, false);
                    } catch (err) {
                        showToast(err.message, true);
                    }
                });
                rightWrap.appendChild(delBtn);
            }

            head.append(userWrap, rightWrap);

            const body = document.createElement('p');
            body.className = 'comment-body';
            body.textContent = c.yorum;

            card.append(head, body);
            container.appendChild(card);
        });
    }

    function renderActivities(activities) {
        const list = document.getElementById('detActivityList');
        if (!list) return;
        list.textContent = '';

        activities.forEach((act) => {
            const li = document.createElement('li');
            li.className = 'activity-item';

            const title = document.createElement('strong');
            title.textContent = `${act.ad_soyad} • ${act.islem_etiket}`;

            const desc = document.createElement('span');
            desc.textContent = act.aciklama;

            const time = document.createElement('small');
            time.textContent = act.tarih_tr;

            li.append(title, desc, time);
            list.appendChild(li);
        });
    }

    async function loadTaskDetails(taskId, openDialog = true) {
        if (!taskDetailDialog) return;
        try {
            const data = await apiPost({ action: 'get_task_details', task_id: taskId });
            const t = data.task;
            activeDetailTaskId = t.id;
            activeDetailCanModify = Boolean(t.can_modify);

            const prjChip = document.getElementById('detProjectChip');
            prjChip.textContent = t.proje_kod;
            prjChip.style.setProperty('--prj-color', t.proje_renk);

            const prioPill = document.getElementById('detPriorityPill');
            prioPill.className = `priority-pill priority-${t.oncelik}`;
            prioPill.textContent = `${t.oncelik_etiket} Öncelik`;

            const stPill = document.getElementById('detStatusPill');
            stPill.className = `status-pill status-${t.durum}`;
            stPill.textContent = t.durum_etiket;

            document.getElementById('detailTitle').textContent = t.baslik;
            document.getElementById('detDescription').textContent = t.aciklama || 'Bu görev için ek açıklama girilmemiş.';
            document.getElementById('detMetaProject').textContent = t.proje_baslik;
            document.getElementById('detMetaAssignee').textContent = t.atanan_ad;
            document.getElementById('detMetaCreator').textContent = t.olusturan_ad;
            document.getElementById('detMetaTag').textContent = `#${t.etiket}`;
            document.getElementById('detMetaHours').textContent = `${t.tahmini_saat} Saat`;
            document.getElementById('detMetaDue').textContent = t.son_tarih_tr;
            document.getElementById('detMetaCreated').textContent = t.olusturulma_tr;

            const addSubForm = document.getElementById('addSubtaskForm');
            if (addSubForm) addSubForm.hidden = !activeDetailCanModify;

            renderSubtasks(data.subtasks || []);
            renderComments(data.comments || []);
            renderActivities(data.activities || []);

            if (openDialog && !taskDetailDialog.open) {
                taskDetailDialog.removeAttribute('data-closing');
                taskDetailDialog.showModal();
            }
        } catch (err) {
            showToast(err.message, true);
        }
    }

    document.addEventListener('click', (e) => {
        const detailBtn = e.target.closest('[data-open-detail]');
        if (detailBtn) {
            const taskId = Number(detailBtn.getAttribute('data-open-detail') || 0);
            if (taskId > 0) {
                loadTaskDetails(taskId, true);
            }
        }
    });

    document.getElementById('addSubtaskForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('newSubtaskInput');
        const val = input.value.trim();
        if (val.length < 2 || activeDetailTaskId <= 0) return;
        try {
            await apiPost({ action: 'add_subtask', task_id: activeDetailTaskId, baslik: val });
            input.value = '';
            await loadTaskDetails(activeDetailTaskId, false);
            showToast('Alt görev eklendi.');
        } catch (err) {
            showToast(err.message, true);
        }
    });

    document.getElementById('addCommentForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('newCommentInput');
        const val = input.value.trim();
        if (val.length < 2 || activeDetailTaskId <= 0) return;
        try {
            await apiPost({ action: 'add_comment', task_id: activeDetailTaskId, yorum: val });
            input.value = '';
            await loadTaskDetails(activeDetailTaskId, false);
            showToast('Yorum kaydedildi.');
        } catch (err) {
            showToast(err.message, true);
        }
    });

    // ========================================================================
    // 7. KANBAN SÜTUN SAYAÇLARI, HIZLI OK TAŞIMA VE SÜRÜKLE-BIRAK MOTORU
    // ========================================================================
    const kanbanBoard = document.getElementById('kanbanBoard');

    const statusFlow = {
        todo: { prev: null, next: 'in_progress', label: 'Yapılacaklar' },
        in_progress: { prev: 'todo', next: 'done', label: 'Yapılıyor' },
        done: { prev: 'in_progress', next: null, label: 'Tamamlandı' }
    };

    const flipEasing = window.CSS?.supports?.('transition-timing-function', 'linear(0, 1)')
        ? 'linear(0, 0.52 18%, 1.04 48%, 0.99 74%, 1)'
        : 'cubic-bezier(0.2, 0.8, 0.2, 1)';

    function moveDomNode(container, item, referenceNode) {
        if ('moveBefore' in Element.prototype) {
            try {
                container.moveBefore(item, referenceNode || null);
                return;
            } catch (e) {}
        }
        if (referenceNode) {
            referenceNode.before(item);
        } else {
            container.append(item);
        }
    }

    function bumpBadge(badge) {
        if (!badge || prefersReducedMotion) return;
        badge.classList.remove('is-bumped');
        void badge.offsetWidth;
        badge.classList.add('is-bumped');
    }

    function refreshBoardCounters(bumpedColKey = null) {
        if (!kanbanBoard) return;
        const cols = ['todo', 'in_progress', 'done'];
        const counts = { todo: 0, in_progress: 0, done: 0 };

        cols.forEach((colKey) => {
            const list = kanbanBoard.querySelector(`[data-task-list="${colKey}"]`);
            if (!list) return;
            const cards = list.querySelectorAll('.kanban-card');
            counts[colKey] = cards.length;

            const badge = kanbanBoard.querySelector(`[data-col-count="${colKey}"]`);
            if (badge) {
                const changed = badge.textContent !== String(cards.length);
                badge.textContent = String(cards.length);
                if (changed || colKey === bumpedColKey) {
                    bumpBadge(badge);
                }
            }

            const emptySlot = list.querySelector(`[data-empty-slot="${colKey}"]`);
            if (emptySlot) emptySlot.hidden = cards.length > 0;
        });

        const total = counts.todo + counts.in_progress + counts.done;
        const rate = total > 0 ? Math.round((counts.done / total) * 100) : 0;

        const elTodo = document.getElementById('kpiTodoCount');
        const elProg = document.getElementById('kpiProgressCount');
        const elDone = document.getElementById('kpiDoneCount');
        const elRate = document.getElementById('kpiRateValue');
        const elFill = document.getElementById('kpiRateFill');

        if (elTodo) elTodo.textContent = String(counts.todo);
        if (elProg) elProg.textContent = String(counts.in_progress);
        if (elDone) elDone.textContent = String(counts.done);
        if (elRate) elRate.textContent = `%${rate}`;
        if (elFill) elFill.style.width = `${rate}%`;
    }

    function rebuildQuickMoveButtons(card, newStatus) {
        const group = card.querySelector('.step-move-group');
        if (!group) return;
        const taskId = card.getAttribute('data-task-id');
        const flow = statusFlow[newStatus];
        if (!flow) return;

        group.textContent = '';

        const makeBtn = (targetSt, arrow) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'step-move-btn';
            btn.setAttribute('data-ajax-move', targetSt);
            btn.setAttribute('data-task-id', taskId);
            const lbl = `${statusFlow[targetSt].label} sütununa taşı`;
            btn.title = lbl;
            btn.setAttribute('aria-label', lbl);
            btn.textContent = arrow;
            return btn;
        };

        if (flow.prev) group.appendChild(makeBtn(flow.prev, '←'));
        if (flow.next) group.appendChild(makeBtn(flow.next, '→'));
    }

    async function persistCardMove(card, targetList, newStatus) {
        const taskId = Number(card.getAttribute('data-task-id') || 0);
        const orderedIds = Array.from(targetList.querySelectorAll('.kanban-card'))
            .map((el) => Number(el.getAttribute('data-task-id') || 0))
            .filter((n) => n > 0);

        card.setAttribute('data-task-status', newStatus);
        const editBtn = card.querySelector('[data-open-edit]');
        if (editBtn) {
            try {
                const parsed = JSON.parse(editBtn.getAttribute('data-open-edit') || '{}');
                parsed.durum = newStatus;
                editBtn.setAttribute('data-open-edit', JSON.stringify(parsed));
            } catch (e) {}
        }

        rebuildQuickMoveButtons(card, newStatus);
        refreshBoardCounters(newStatus);

        const res = await apiPost({
            action: 'move_task',
            task_id: taskId,
            new_status: newStatus,
            ordered_ids: orderedIds
        });

        showToast(res.message);
        announce(res.message);
    }

    function animateFlip(card, fromRect) {
        if (prefersReducedMotion || !fromRect) return;
        const toRect = card.getBoundingClientRect();
        const dx = fromRect.left - toRect.left;
        const dy = fromRect.top - toRect.top;
        if (Math.hypot(dx, dy) < 2) return;
        card.animate(
            [{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'translate(0, 0)' }],
            { duration: 300, easing: flipEasing }
        );
    }

    if (kanbanBoard) {
        kanbanBoard.addEventListener('click', async (e) => {
            const moveBtn = e.target.closest('[data-ajax-move]');
            if (!moveBtn) return;
            e.preventDefault();

            const newStatus = moveBtn.getAttribute('data-ajax-move');
            const card = moveBtn.closest('.kanban-card');
            const targetList = kanbanBoard.querySelector(`[data-task-list="${newStatus}"]`);
            if (!card || !targetList || !newStatus) return;

            const prevList = card.parentElement;
            const prevNextSibling = card.nextElementSibling;
            const prevStatus = card.getAttribute('data-task-status');

            const firstRect = card.getBoundingClientRect();
            const emptySlot = targetList.querySelector('[data-empty-slot]');
            moveDomNode(targetList, card, emptySlot);
            animateFlip(card, firstRect);

            try {
                await persistCardMove(card, targetList, newStatus);
            } catch (err) {
                moveDomNode(prevList, card, prevNextSibling);
                card.setAttribute('data-task-status', prevStatus);
                rebuildQuickMoveButtons(card, prevStatus);
                refreshBoardCounters();
                showToast(err.message, true);
            }
        });

        let dragState = null;
        const dropIndicator = document.createElement('div');
        dropIndicator.className = 'kanban-drop-indicator';

        function clearDragVisuals() {
            document.documentElement.classList.remove('is-dragging-card');
            dropIndicator.remove();
            kanbanBoard.querySelectorAll('.kanban-column.is-drop-target').forEach((c) => c.classList.remove('is-drop-target'));
        }

        kanbanBoard.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 || dragState) return;
            const handle = e.target.closest('[data-drag-handle]');
            if (!handle) return;

            const card = handle.closest('.kanban-card');
            if (!card || card.getAttribute('data-can-modify') !== '1') return;

            e.preventDefault();
            handle.setPointerCapture(e.pointerId);

            dragState = {
                pointerId: e.pointerId,
                handle,
                card,
                originList: card.parentElement,
                originNext: card.nextElementSibling,
                originStatus: card.getAttribute('data-task-status'),
                startX: e.clientX,
                startY: e.clientY,
                targetList: card.parentElement,
                refNode: card.nextElementSibling,
                moved: false
            };

            card.classList.add('is-dragging');
            document.documentElement.classList.add('is-dragging-card');
        });

        document.addEventListener('pointermove', (e) => {
            if (!dragState || e.pointerId !== dragState.pointerId) return;

            const dx = e.clientX - dragState.startX;
            const dy = e.clientY - dragState.startY;
            if (!dragState.moved && Math.hypot(dx, dy) < 4) return;
            dragState.moved = true;

            const tilt = prefersReducedMotion ? 0 : 1.1;
            dragState.card.style.transform = `translate(${dx}px, ${dy}px) rotate(${tilt}deg) scale(1.015)`;

            const hitEl = document.elementFromPoint(e.clientX, e.clientY);
            const hitCol = hitEl ? hitEl.closest('.kanban-column') : null;

            kanbanBoard.querySelectorAll('.kanban-column').forEach((c) => {
                c.classList.toggle('is-drop-target', c === hitCol);
            });

            if (!hitCol) return;
            const list = hitCol.querySelector('.kanban-task-list');
            if (!list) return;

            dragState.targetList = list;
            const siblings = Array.from(list.querySelectorAll('.kanban-card')).filter((c) => c !== dragState.card);
            let nextRef = list.querySelector('[data-empty-slot]');

            for (const sib of siblings) {
                const r = sib.getBoundingClientRect();
                const midY = r.top + r.height / 2;
                if (e.clientY < midY) {
                    nextRef = sib;
                    break;
                }
            }

            dragState.refNode = nextRef;
            if (nextRef) {
                list.insertBefore(dropIndicator, nextRef);
            } else {
                list.appendChild(dropIndicator);
            }
        });

        async function finishPointerDrag(cancelled = false) {
            if (!dragState) return;
            const st = dragState;
            dragState = null;

            const { card, originList, originNext, originStatus, targetList, refNode, moved } = st;
            const releasedRect = card.getBoundingClientRect();
            card.classList.remove('is-dragging');
            card.style.transform = '';
            clearDragVisuals();

            if (cancelled || !moved || !targetList) {
                animateFlip(card, releasedRect);
                if (cancelled) announce('Görev taşıma işlemi iptal edildi.');
                return;
            }

            const newStatus = targetList.getAttribute('data-task-list') || originStatus;
            if (targetList === originList && refNode === originNext) {
                animateFlip(card, releasedRect);
                return;
            }

            moveDomNode(targetList, card, refNode);
            animateFlip(card, releasedRect);

            try {
                await persistCardMove(card, targetList, newStatus);
            } catch (err) {
                moveDomNode(originList, card, originNext);
                card.setAttribute('data-task-status', originStatus);
                rebuildQuickMoveButtons(card, originStatus);
                refreshBoardCounters();
                showToast(err.message, true);
            }
        }

        document.addEventListener('pointerup', (e) => {
            if (dragState && e.pointerId === dragState.pointerId) {
                finishPointerDrag(false);
            }
        });

        document.addEventListener('pointercancel', (e) => {
            if (dragState && e.pointerId === dragState.pointerId) {
                finishPointerDrag(true);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && dragState) {
                e.preventDefault();
                finishPointerDrag(true);
            }
        });
    }

    // ========================================================================
    // 8. ETKİLEŞİM SONRASI DOĞRULAMA (:user-invalid + aria-invalid Eşitleme)
    // ========================================================================
    function linkFieldError(el, shown) {
        const errorId = el.dataset ? el.dataset.error : '';
        if (!errorId) return;
        const ids = (el.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== errorId);
        if (shown) ids.push(errorId);
        if (ids.length > 0) {
            el.setAttribute('aria-describedby', ids.join(' '));
        } else {
            el.removeAttribute('aria-describedby');
        }
    }

    function syncFieldValidity(el) {
        if (!el || !el.matches || !el.matches('input, select, textarea')) return;
        let isInvalid = false;
        try {
            isInvalid = el.matches(':user-invalid');
        } catch (e) {
            isInvalid = !el.validity.valid;
        }
        el.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
        linkFieldError(el, isInvalid);
    }

    document.querySelectorAll('input, select, textarea').forEach((el) => {
        if (!el.hasAttribute('aria-invalid')) {
            el.setAttribute('aria-invalid', 'false');
        }
    });

    document.addEventListener('blur', (e) => syncFieldValidity(e.target), true);
    document.addEventListener('input', (e) => {
        if (e.target && e.target.getAttribute && e.target.getAttribute('aria-invalid') === 'true') {
            syncFieldValidity(e.target);
        }
    });
    document.addEventListener('invalid', (e) => syncFieldValidity(e.target), true);
})();
