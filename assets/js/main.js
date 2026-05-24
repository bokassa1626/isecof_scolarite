// ISECOF Scolarité - JavaScript principal

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation du thème au chargement
    initTheme();

    // Confirmation suppression
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ? Cette action est irréversible.')) {
                e.preventDefault();
            }
        });
    });

    // Confirmation validation paiement
    document.querySelectorAll('form[action*="valider.php"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm('Confirmer la validation de ce paiement ?')) {
                e.preventDefault();
            }
        });
    });

    // Confirmation rejet paiement
    document.querySelectorAll('form[action*="rejeter.php"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm('Confirmer le rejet de ce paiement ? Cette action est irréversible.')) {
                e.preventDefault();
            }
        });
    });

    // Recherche en temps réel sur tableaux
    const searchInputs = document.querySelectorAll('.table-search');
    searchInputs.forEach(input => {
        input.addEventListener('keyup', function() {
            const tableId = this.dataset.table;
            const table = document.getElementById(tableId);
            const term = this.value.toLowerCase();

            if (table) {
                table.querySelectorAll('tbody tr').forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(term) ? '' : 'none';
                });
            }
        });
    });

    // Validation numérique notes
    document.querySelectorAll('.note-input').forEach(input => {
        input.addEventListener('input', function() {
            let val = parseFloat(this.value);
            const max = parseFloat(this.dataset.max) || 20;
            if (val > max) this.value = max;
            if (val < 0) this.value = 0;
        });
    });

    // Toggle sidebar mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-open');
        });
    }

    document.querySelectorAll('#sidebar .nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768 && !this.dataset.bsToggle) {
                document.body.classList.remove('sidebar-open');
            }
        });
    });

    // Auto-hide flash messages
    setTimeout(() => {
        document.querySelectorAll('.alert-dismissible').forEach(alert => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        });
    }, 5000);

    // Initialisation des fonctionnalités modernes
    setupThemeToggle();
    setupNotifications();
    setupOnePagePrint();
});

// Thème Sombre/Clair
function initTheme() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    const themeIcon = document.getElementById('themeIcon');
    if (themeIcon) {
        if (savedTheme === 'dark') {
            themeIcon.className = 'bi bi-sun-fill fs-5 text-warning';
        } else {
            themeIcon.className = 'bi bi-moon-fill fs-5';
        }
    }
}

function setupThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    if (!themeToggle) return;

    themeToggle.addEventListener('click', function(e) {
        e.preventDefault();
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        
        const themeIcon = document.getElementById('themeIcon');
        if (themeIcon) {
            if (newTheme === 'dark') {
                themeIcon.className = 'bi bi-sun-fill fs-5 text-warning';
            } else {
                themeIcon.className = 'bi bi-moon-fill fs-5';
            }
        }
    });
}

// Gestion des notifications interactives
function setupNotifications() {
    const notifBell = document.getElementById('notifBell');
    if (!notifBell) return;

    const notifBadge = document.getElementById('notifBadge');
    const notifListContainer = document.getElementById('notifListContainer');
    const markAllReadBtn = document.getElementById('markAllReadBtn');

    // Mettre à jour au clic sur la cloche
    notifBell.addEventListener('click', function() {
        loadNotifications();
    });

    // Tout marquer comme lu
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            fetch(BASE_URL + 'api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_read' })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (notifBadge) notifBadge.classList.add('d-none');
                    markAllReadBtn.disabled = true;
                    loadNotifications();
                }
            });
        });
    }

    // Attacher des écouteurs sur les éléments de notification individuels
    function attachNotifItemHandlers() {
        document.querySelectorAll('.notif-item').forEach(item => {
            item.addEventListener('click', function(e) {
                const notifId = this.dataset.id;
                if (!notifId) return;

                if (this.classList.contains('notif-unread')) {
                    fetch(BASE_URL + 'api/notifications.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'mark_read', id: notifId })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            this.classList.remove('notif-unread');
                            // Décrémenter ou recalculer le badge
                            loadNotifications();
                        }
                    });
                }
            });
        });
    }

    function loadNotifications() {
        fetch(BASE_URL + 'api/notifications.php?action=list')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Mettre à jour le badge
                if (data.unread_count > 0) {
                    notifBadge.textContent = data.unread_count;
                    notifBadge.classList.remove('d-none');
                    if (markAllReadBtn) markAllReadBtn.disabled = false;
                } else {
                    notifBadge.classList.add('d-none');
                    if (markAllReadBtn) markAllReadBtn.disabled = true;
                }

                // Mettre à jour la liste
                if (data.notifications.length === 0) {
                    notifListContainer.innerHTML = `
                        <li class="p-3 text-center text-muted notif-empty-state">
                            <i class="bi bi-bell-slash d-block fs-4 mb-1"></i>
                            Aucune notification
                        </li>
                    `;
                } else {
                    let html = '';
                    data.notifications.forEach(n => {
                        const unreadClass = n.est_lue ? '' : 'notif-unread';
                        html += `
                            <li class="p-3 border-bottom notif-item ${unreadClass}" data-id="${n.id}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small">${escapeHTML(n.titre)}</strong>
                                    <span class="text-muted" style="font-size: 0.7rem;">${n.date_friendly}</span>
                                </div>
                                <p class="text-muted mb-0 small text-truncate-2">${escapeHTML(n.message)}</p>
                            </li>
                        `;
                    });
                    notifListContainer.innerHTML = html;
                    attachNotifItemHandlers();
                }
            }
        });
    }

    function escapeHTML(str) {
        return str.replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    }

    // Charger initialement et actualiser toutes les 60 secondes
    attachNotifItemHandlers();
    setInterval(loadNotifications, 60000);
}

function setupOnePagePrint() {
    const printable = document.querySelector('.print-sheet, .student-id-card');
    if (!printable) return;

    const prepare = () => {
        document.body.classList.remove('print-compact', 'print-ultra-compact');

        const sheet = document.querySelector('.print-sheet');
        if (!sheet) return;

        const tableRows = sheet.querySelectorAll('tbody tr').length;
        const contentHeight = sheet.scrollHeight;
        const visibleHeight = sheet.clientHeight || 1060;

        if (tableRows > 18 || contentHeight > visibleHeight * 1.22) {
            document.body.classList.add('print-ultra-compact');
        } else if (tableRows > 10 || contentHeight > visibleHeight * 1.04) {
            document.body.classList.add('print-compact');
        }
    };

    window.addEventListener('beforeprint', prepare);
    window.addEventListener('afterprint', () => {
        document.body.classList.remove('print-compact', 'print-ultra-compact');
    });
}

// Fonction d'impression
function printDocument(elementId) {
    const content = document.getElementById(elementId).innerHTML;
    const original = document.body.innerHTML;
    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = original;
    location.reload();
}

// Export CSV
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csv = [];
    table.querySelectorAll('tr').forEach(row => {
        let cols = [];
        row.querySelectorAll('td, th').forEach(cell => {
            cols.push('"' + cell.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(cols.join(';'));
    });

    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
}
