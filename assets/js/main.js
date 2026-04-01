// Alumni Information System — Main JS

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// Modal helpers
function openModal(id) {
    document.getElementById(id).classList.add('open');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    const form = document.querySelector('#' + id + ' form');
    if (form) form.reset();
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});

// Auto-dismiss alerts after 4s
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.4s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 400);
    }, 4000);
});

// Confirm delete
function confirmDelete(form) {
    if (confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
        form.submit();
    }
}

// Populate edit modal fields
function populateEdit(modalId, data) {
    const modal = document.getElementById(modalId);
    for (const [key, val] of Object.entries(data)) {
        const el = modal.querySelector('[name="' + key + '"]');
        if (el) el.value = val;
    }
    openModal(modalId);
}

// Simple client-side table search
function tableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;
    input.addEventListener('keyup', function() {
        const q = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
