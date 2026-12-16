// Hành vi giao diện dùng chung cho toàn bộ website
(function () {
    'use strict';

    // 1. Nút cần xác nhận: <button data-confirm="Nội dung" data-action="url" data-id="1">
    document.addEventListener('click', function (ev) {
        const btn = ev.target.closest('[data-confirm]');
        if (!btn) return;
        ev.preventDefault();
        const form = document.getElementById('confirmForm');
        form.action = btn.dataset.action;
        form.querySelectorAll('input[name="id"]').forEach(el => el.remove());
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'id';
        input.value = btn.dataset.id;
        form.appendChild(input);
        document.getElementById('confirmMessage').textContent = btn.dataset.confirm;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmModal')).show();
    });

    // 2. Hộp thoại thêm/sửa: <div class="modal" data-record-modal data-pk="khoa_chinh">,
    //    nút mở hộp thoại truyền dữ liệu qua data-record='{"ten_truong": "gia tri"}'
    document.querySelectorAll('.modal[data-record-modal]').forEach(function (modal) {
        modal.addEventListener('show.bs.modal', function (ev) {
            const trigger = ev.relatedTarget;
            const record = JSON.parse((trigger && trigger.dataset.record) || '{}');
            const isEdit = !!record[modal.dataset.pk];
            const form = modal.querySelector('form');
            form.classList.remove('was-validated');

            form.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (!el.name || el.name === 'csrf' || el.hasAttribute('data-keep')) return;
                const value = record[el.name];
                if (el.type === 'checkbox') {
                    el.checked = Number(value) === 1;
                } else {
                    el.value = value ?? el.dataset.default ?? '';
                }
                if (el.hasAttribute('data-required-on-add')) el.required = !isEdit;
                if (el.hasAttribute('data-max-from-record')) el.max = value ?? '';
            });
            modal.querySelectorAll('[data-bind]').forEach(function (node) {
                node.textContent = record[node.dataset.bind] ?? '';
            });
            modal.querySelectorAll('[data-add-text]').forEach(function (node) {
                node.textContent = isEdit ? node.dataset.editText : node.dataset.addText;
            });
        });
    });

    // 3. Kiểm tra form phía client theo kiểu Bootstrap (class needs-validation)
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // 4. Xem trước ảnh logo trước khi tải lên
    const logoInput = document.getElementById('logo');
    if (logoInput) {
        logoInput.addEventListener('change', function () {
            const img = document.getElementById('logoPreview');
            if (this.files && this.files[0] && img) {
                img.src = URL.createObjectURL(this.files[0]);
                img.classList.remove('d-none');
            }
        });
    }

    // 5. Tính điểm tổng ngay khi kéo thanh điểm ở form đánh giá
    const scoreInputs = document.querySelectorAll('.score-input');
    if (scoreInputs.length) {
        const updateScore = function () {
            let sum = 0;
            scoreInputs.forEach(function (input) {
                sum += parseInt(input.value || 0, 10);
                const label = document.getElementById(input.name + '_val');
                if (label) label.textContent = input.value;
            });
            const out = document.getElementById('overallPreview');
            if (out) out.textContent = (sum / scoreInputs.length).toFixed(2);
        };
        scoreInputs.forEach(input => input.addEventListener('input', updateScore));
        updateScore();
    }

    // 6. Tính số tiền còn lại ngay khi nhập ở form giao dịch
    const totalInput = document.getElementById('total_amount');
    const paidInput = document.getElementById('paid_amount');
    if (totalInput && paidInput) {
        const updateRemain = function () {
            const remain = (parseFloat(totalInput.value) || 0) - (parseFloat(paidInput.value) || 0);
            const out = document.getElementById('remainPreview');
            if (out) out.textContent = remain.toLocaleString('vi-VN') + ' ₫';
        };
        totalInput.addEventListener('input', updateRemain);
        paidInput.addEventListener('input', updateRemain);
        updateRemain();
    }
})();
