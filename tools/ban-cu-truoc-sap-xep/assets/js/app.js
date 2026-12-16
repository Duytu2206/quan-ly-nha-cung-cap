// Nút xoá: <button data-confirm="Nội dung" data-action="x_delete.php" data-id="1">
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

// Kiểm tra form phía client theo kiểu Bootstrap (class needs-validation)
document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
        if (!form.checkValidity()) {
            ev.preventDefault();
            ev.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});

// Xem trước ảnh logo trước khi upload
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

// Tính điểm tổng realtime ở form đánh giá
const scoreInputs = document.querySelectorAll('.score-input');
if (scoreInputs.length) {
    const update = () => {
        let sum = 0;
        scoreInputs.forEach(i => sum += parseInt(i.value || 0, 10));
        const out = document.getElementById('overallPreview');
        if (out) out.textContent = (sum / scoreInputs.length).toFixed(2);
    };
    scoreInputs.forEach(i => i.addEventListener('input', update));
    update();
}

// Tính số tiền còn lại realtime ở form giao dịch
const totalInput = document.getElementById('total_amount');
const paidInput = document.getElementById('paid_amount');
if (totalInput && paidInput) {
    const upd = () => {
        const remain = (parseFloat(totalInput.value) || 0) - (parseFloat(paidInput.value) || 0);
        const out = document.getElementById('remainPreview');
        if (out) out.textContent = remain.toLocaleString('vi-VN') + ' ₫';
    };
    totalInput.addEventListener('input', upd);
    paidInput.addEventListener('input', upd);
    upd();
}
