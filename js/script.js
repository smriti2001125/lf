document.addEventListener('DOMContentLoaded', function () {

    // Auto-dismiss alerts
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 5500);
    });

    // Image preview
    ['image', 'proof_image'].forEach(function (id) {
        var input = document.getElementById(id);
        if (input) {
            input.addEventListener('change', function () {
                var preview = document.getElementById(id + '-preview');
                if (preview && this.files[0]) {
                    preview.src = URL.createObjectURL(this.files[0]);
                    preview.style.display = 'block';
                }
            });
        }
    });

    // Confidence bars
    document.querySelectorAll('.confidence-fill').forEach(function (bar) {
        var w = bar.getAttribute('data-width') || '0';
        setTimeout(function () { bar.style.width = w + '%'; }, 120);
    });

    // Build modal and attach all popups
    createConfirmModal();
    interceptConfirmActions();
});

// ── BUILD THE MODAL HTML ──────────────────────────────────
function createConfirmModal() {
    var modal = document.createElement('div');
    modal.id  = 'confirmModal';
    modal.innerHTML =
        '<div id="confirmBackdrop"></div>' +
        '<div id="confirmBox">' +
            '<div id="confirmIcon"></div>' +
            '<h3 id="confirmTitle"></h3>' +
            '<p id="confirmMessage"></p>' +
            '<div id="confirmButtons">' +
                '<button id="confirmCancel">Cancel</button>' +
                '<button id="confirmOk">Confirm</button>' +
            '</div>' +
        '</div>';
    document.body.appendChild(modal);
}

// ── SHOW THE MODAL ────────────────────────────────────────
function showConfirm(options, onConfirm) {
    var modal     = document.getElementById('confirmModal');
    var icon      = document.getElementById('confirmIcon');
    var title     = document.getElementById('confirmTitle');
    var message   = document.getElementById('confirmMessage');
    var okBtn     = document.getElementById('confirmOk');
    var cancelBtn = document.getElementById('confirmCancel');

    var types = {
        danger:  { icon: '\uD83D\uDDD1\uFE0F', color: '#e03535', label: 'Yes, delete'   },
        warning: { icon: '\u26A0\uFE0F',        color: '#d68a00', label: 'Yes, continue' },
        info:    { icon: '\u2139\uFE0F',        color: '#1d6ef5', label: 'Confirm'        },
        logout:  { icon: '',                    color: '#0f1923', label: 'Yes, log out'  },
        login:   { icon: '\uD83D\uDD10',        color: '#1d6ef5', label: 'Yes, sign in'  },
        approve: { icon: '\u2705',              color: '#0ea86b', label: 'Approve'        },
        reject:  { icon: '\u274C',              color: '#e03535', label: 'Reject'         }
    };

    var cfg = types[options.type] || types['info'];

    icon.textContent    = cfg.icon;
    title.textContent   = options.title   || 'Are you sure?';
    message.textContent = options.message || 'This action cannot be undone.';
    modal.classList.add('show');

    // Replace buttons to remove old event listeners
    var newOk     = okBtn.cloneNode(true);
    var newCancel = cancelBtn.cloneNode(true);
    okBtn.parentNode.replaceChild(newOk, okBtn);
    cancelBtn.parentNode.replaceChild(newCancel, cancelBtn);

    newOk.style.background = cfg.color;
    newOk.textContent      = options.okLabel || cfg.label;

    function close() { modal.classList.remove('show'); }

    newOk.addEventListener('click', function () {
        close();
        if (typeof onConfirm === 'function') onConfirm();
    });
    newCancel.addEventListener('click', close);
    document.getElementById('confirmBackdrop').addEventListener('click', close);
}

// ── ALL POPUP ACTIONS ─────────────────────────────────────
function interceptConfirmActions() {

    // ── LOGOUT ──
    document.querySelectorAll('a[href*="logout"]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var href = this.href;
            showConfirm({
                type:    'logout',
                title:   'Log out?',
                message: 'Are you sure you want to log out?',
                okLabel: 'Yes, log out'
            }, function () {
                window.location.href = href;
            });
        });
    });

    // ── LOGIN ──
    var loginForm = document.getElementById('loginForm');
    if (loginForm) {
        var loginSubmit = loginForm.querySelector('button[type="submit"]');
        var loginEmail  = loginForm.querySelector('input[name="email"]');
        var loginPass   = loginForm.querySelector('input[name="password"]');

        if (loginSubmit) {
            loginSubmit.addEventListener('click', function (e) {
                if (!loginEmail || !loginEmail.value.trim()) return;
                if (!loginPass  || !loginPass.value.trim())  return;
                e.preventDefault();
                showConfirm({
                    type:    'login',
                    title:   'Sign in?',
                    message: 'Signing in as: ' + loginEmail.value.trim(),
                    okLabel: 'Yes, sign in'
                }, function () {
                    loginForm.submit();
                });
            });
        }
    }

    // ── DELETE (data-href attribute) ──
    document.querySelectorAll('a[data-href]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var href   = this.getAttribute('data-href');
            var isUser = href.includes('manage_users');
            showConfirm({
                type:    'danger',
                title:   isUser ? 'Delete user?' : 'Delete item?',
                message: isUser
                    ? 'This permanently deletes the user and all their data.'
                    : 'This permanently deletes the item and all its claims.',
                okLabel: 'Yes, delete'
            }, function () {
                window.location.href = href;
            });
        });
    });

    // ── DELETE (regular href) ──
    document.querySelectorAll('a[href*="delete"]').forEach(function (el) {
        if (el.hasAttribute('data-href')) return;
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var href   = this.href;
            var isUser = href.includes('manage_users');
            showConfirm({
                type:    'danger',
                title:   isUser ? 'Delete user?' : 'Delete item?',
                message: isUser
                    ? 'This permanently deletes the user and all their data.'
                    : 'This permanently deletes the item and all its claims.',
                okLabel: 'Yes, delete'
            }, function () {
                window.location.href = href;
            });
        });
    });

    // ── APPROVE CLAIM ──
    document.querySelectorAll('button[value="approved"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var form = this.closest('form');
            showConfirm({
                type:    'approve',
                title:   'Approve this claim?',
                message: 'The item will be marked as closed and other pending claims will be rejected.',
                okLabel: 'Approve'
            }, function () {
                var h   = document.createElement('input');
                h.type  = 'hidden';
                h.name  = 'action';
                h.value = 'approved';
                form.appendChild(h);
                form.submit();
            });
        });
    });

    // ── REJECT CLAIM ──
    document.querySelectorAll('button[value="rejected"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var form = this.closest('form');
            showConfirm({
                type:    'reject',
                title:   'Reject this claim?',
                message: 'The claimant will be notified that their claim was not approved.',
                okLabel: 'Reject'
            }, function () {
                var h   = document.createElement('input');
                h.type  = 'hidden';
                h.name  = 'action';
                h.value = 'rejected';
                form.appendChild(h);
                form.submit();
            });
        });
    });

    // ── UPDATE ITEM STATUS ──
    document.querySelectorAll('button[name="update_status"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var form   = this.closest('form');
            var sel    = form.querySelector('select[name="status"]');
            var status = sel ? sel.value : 'unknown';
            showConfirm({
                type:    'info',
                title:   'Update status?',
                message: 'Change this item\'s status to "' + status + '"?',
                okLabel: 'Update'
            }, function () {
                form.submit();
            });
        });
    });

    // ── MARK AS RETURNED ──
    document.querySelectorAll('button[name="mark_returned"]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var form = this.closest('form');
            showConfirm({
                type:    'approve',
                title:   'Mark as returned?',
                message: 'This will close the item and show a celebration message.',
                okLabel: 'Yes, mark returned'
            }, function () {
                form.submit();
            });
        });
    });

    // ── SUBMIT CLAIM ──
    var stmtField = document.querySelector('textarea[name="statement"]');
    if (stmtField) {
        var claimForm   = stmtField.closest('form');
        var claimSubmit = claimForm ? claimForm.querySelector('button[type="submit"]') : null;
        if (claimSubmit) {
            claimSubmit.addEventListener('click', function (e) {
                e.preventDefault();
                showConfirm({
                    type:    'info',
                    title:   'Submit your claim?',
                    message: 'Your answers will be sent to the admin for review.',
                    okLabel: 'Submit claim'
                }, function () {
                    claimForm.submit();
                });
            });
        }
    }

    // ── SUBMIT REPORT (lost / found) ──
    document.querySelectorAll('form').forEach(function (form) {
        var t = form.querySelector('input[name="title"]');
        var c = form.querySelector('select[name="category"]');
        var s = form.querySelector('textarea[name="statement"]');
        if (!t || !c || s) return;
        var sb = form.querySelector('button[type="submit"]');
        if (!sb) return;
        sb.addEventListener('click', function (e) {
            if (!t.value.trim()) return;
            e.preventDefault();
            showConfirm({
                type:    'info',
                title:   'Submit this report?',
                message: 'Your item will be posted and visible to other users.',
                okLabel: 'Yes, submit'
            }, function () {
                form.submit();
            });
        });
    });

    // ── REGISTER ──
    var cpf = document.querySelector('input[name="confirm_password"]');
    if (cpf) {
        var regForm   = cpf.closest('form');
        var regSubmit = regForm ? regForm.querySelector('button[type="submit"]') : null;
        if (regSubmit) {
            regSubmit.addEventListener('click', function (e) {
                var em = regForm.querySelector('input[name="email"]');
                if (!em || !em.value.trim()) return;
                e.preventDefault();
                showConfirm({
                    type:    'info',
                    title:   'Create your account?',
                    message: 'You will be registered with: ' + em.value.trim(),
                    okLabel: 'Create account'
                }, function () {
                    regForm.submit();
                });
            });
        }
    }
}