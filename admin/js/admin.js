
(function() {
'use strict';

window.openModal = function(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.add('show');
    m.querySelector('.modal').style.animation = 'modalIn 0.45s cubic-bezier(0.34,1.56,0.64,1)';
};
window.closeModal = function(id) {
    var m = document.getElementById(id);
    if (!m) return;
    var box = m.querySelector('.modal');
    box.style.animation = 'modalOut 0.25s ease forwards';
    setTimeout(function(){ m.classList.remove('show'); box.style.animation=''; }, 250);
};
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        var box = e.target.querySelector('.modal');
        if (box) box.style.animation = 'modalOut 0.25s ease forwards';
        setTimeout(function(){ e.target.classList.remove('show'); if(box) box.style.animation=''; }, 250);
    }
});

window.deleteItem = function(apiUrl, id) {
    if (!confirm('Are you sure you want to delete this item?')) return;
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = apiUrl;
    form.style.display = 'none';
    var actionInput = document.createElement('input');
    actionInput.name = 'action';
    actionInput.value = 'delete';
    form.appendChild(actionInput);
    var idInput = document.createElement('input');
    idInput.name = 'id';
    idInput.value = id;
    form.appendChild(idInput);
    document.body.appendChild(form);
    form.submit();
};

window.previewUpload = function(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        var box = input.closest('.upload-box');
        reader.onload = function(e) {

            var existingImg = box.querySelector('img');
            if (existingImg) existingImg.remove();

            var svgEl = box.querySelector('svg');
            if (svgEl) svgEl.remove();
            var pEl = box.querySelector('p');
            if (pEl) pEl.remove();

            var img = document.createElement('img');
            img.src = e.target.result;
            img.alt = 'Preview';
            img.style.maxWidth = '100%';
            img.style.maxHeight = '200px';
            img.style.borderRadius = '8px';
            box.insertBefore(img, input);
        };
        reader.readAsDataURL(input.files[0]);
    }
};

window.filterTable = function(input, tableId) {
    var filter = input.value.toLowerCase();
    var rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(function(row) {
        var text = row.textContent.toLowerCase();
        var show = text.indexOf(filter) > -1;
        row.style.display = show ? '' : 'none';
        row.style.opacity = show ? '1' : '0';
    });
};

function initGelatinEffects() {

    var style = document.createElement('style');
    style.textContent = '@keyframes modalOut{from{opacity:1;transform:scale(1) translateY(0)}to{opacity:0;transform:scale(0.92) translateY(14px)}}';
    document.head.appendChild(style);

    document.querySelectorAll('.stat-card').forEach(function(card) {
        card.addEventListener('mouseenter', function() {
            this.style.transition = 'transform 0.5s cubic-bezier(0.34,1.56,0.64,1), border-color 0.3s, box-shadow 0.3s';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transition = 'transform 0.6s cubic-bezier(0.34,1.56,0.64,1), border-color 0.3s, box-shadow 0.3s';
        });
    });

    document.querySelectorAll('.dash-panel').forEach(function(panel) {
        panel.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.45s cubic-bezier(0.34,1.56,0.64,1)';
        });
    });

    document.querySelectorAll('.btn-add, .btn-submit, .btn-publish').forEach(function(btn) {
        btn.addEventListener('mousedown', function() {
            this.style.transform = 'scale(0.93)';
        });
        btn.addEventListener('mouseup', function() {
            this.style.transform = 'scale(1.06)';
            var el = this;
            setTimeout(function(){ el.style.transform = ''; }, 200);
        });
        btn.addEventListener('mouseleave', function() {
            this.style.transform = '';
        });
    });

    document.querySelectorAll('.btn-icon').forEach(function(btn) {
        btn.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.4s cubic-bezier(0.34,1.56,0.64,1)';
        });
    });

    document.querySelectorAll('.admin-table tbody tr').forEach(function(row) {
        row.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.35s cubic-bezier(0.25,0.46,0.45,0.94)';
        });
    });

    document.querySelectorAll('.badge').forEach(function(badge) {
        badge.addEventListener('mouseenter', function() {
            this.style.transition = 'transform 0.35s cubic-bezier(0.34,1.56,0.64,1)';
        });
    });

    document.querySelectorAll('.sidebar-nav a').forEach(function(link) {
        link.addEventListener('click', function() {
            this.style.transform = 'scale(0.94)';
            var el = this;
            setTimeout(function(){ el.style.transform = ''; }, 150);
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGelatinEffects);
} else {
    initGelatinEffects();
}

})();
