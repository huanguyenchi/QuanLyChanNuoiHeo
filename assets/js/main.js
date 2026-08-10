/**
 * ==========================================================================
 * FILE JAVASCRIPT TỔNG HỢP - HỆ THỐNG QUẢN LÝ CHĂN NUÔI (PIG MANAGEMENT)
 * Đường dẫn: assets/js/main.js
 * Tác giả: Hứa Nguyên Chí - Đồ án Niên luận CNTT
 * ==========================================================================
 */

document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    /* ====================================================================
       1. SỬA LỖI GIAO DIỆN: ĐẨY NỘI DUNG KHI SIDEBAR MỞ RỘNG
       ==================================================================== */
    const sidebar = document.getElementById('sidebar');
    const mainWrapper = document.getElementById('main-wrapper');

    if (sidebar && mainWrapper) {
        sidebar.addEventListener('mouseenter', function () {
            mainWrapper.style.marginLeft = '270px';
        });
        sidebar.addEventListener('mouseleave',function () {
            mainWrapper.style.marginLeft = '80px';
        });
    }

    /* ====================================================================
       2. TỰ ĐỘNG TÍNH TOÁN THÀNH TIỀN (MODULE XUẤT BÁN & NHẬP VẬT TƯ)
       ==================================================================== */
    const inputSoLuong = document.getElementById("soluongxuatban");
    const inputTrongLuong = document.querySelector("input[name='trongluong']");
    const inputDonGia = document.getElementById("dongiaxuat");
    const inputThanhTien = document.getElementById("thanhtien");

    function calculateTotal() {
        if (inputThanhTien && inputDonGia) {
            let weight = 0;
            if (inputTrongLuong && inputTrongLuong.value) {
                weight = parseFloat(inputTrongLuong.value) || 0;
            } else if (inputSoLuong && inputSoLuong.value) {
                weight = parseFloat(inputSoLuong.value) || 0;
            }
            
            let price = parseFloat(inputDonGia.value) || 0;
            let total = weight * price;
            inputThanhTien.value = Math.round(total);
        }
    }

    if (inputSoLuong) inputSoLuong.addEventListener("input", calculateTotal);
    if (inputTrongLuong) inputTrongLuong.addEventListener("input", calculateTotal);
    if (inputDonGia) inputDonGia.addEventListener("input", calculateTotal);


    /* ====================================================================
       3. UX TỐI ƯU: TỰ ĐỘNG ẨN THÔNG BÁO (ALERTS) SAU 4 GIÂY
       ==================================================================== */
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        alerts.forEach(function(alert) {
            // Giữ lại trên màn hình 4 giây, sau đó bắt đầu hiệu ứng làm mờ
            setTimeout(() => {
                alert.style.transition = "opacity 0.6s ease-out, transform 0.6s ease-out";
                alert.style.opacity = "0";
                alert.style.transform = "translateY(-10px)";
                
                setTimeout(() => alert.remove(), 600); 
            }, 4000);
        });
    }


    /* ====================================================================
       4. BẢO MẬT DỮ LIỆU: CHỐNG SPAM CLICK (DOUBLE SUBMISSION)
       ==================================================================== */
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                const currentWidth = submitBtn.offsetWidth;
                submitBtn.style.width = currentWidth + "px";
                submitBtn.innerHTML = 'Đang xử lý...'; // Có thể chèn thêm icon spinner nếu muốn
                
                // Làm mờ nút và ngăn chặn click thêm lần nữa
                submitBtn.classList.add('disabled');
                submitBtn.style.pointerEvents = "none";
                submitBtn.style.opacity = "0.7";
            }
        });
    });


    /* ====================================================================
       5. ĐỊNH DẠNG NHẬP LIỆU: NGĂN CHẶN NHẬP SỐ ÂM CHO CÁC Ô TÍNH TOÁN
       ==================================================================== */
    const numberInputs = document.querySelectorAll('input[type="number"]');
    numberInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            if (this.value < 0) {
                this.value = 0;
            }
        });
    });

    /* ====================================================================
       6. PHÂN TRANG DANH SÁCH: TỐI ĐA 4 DÒNG MỖI TRANG
       ==================================================================== */
    document.querySelectorAll('.table tbody').forEach(function(tbody) {
        const rows = Array.from(tbody.querySelectorAll(':scope > tr'));
        const perPage = 4;
        if (rows.length <= perPage || rows.some(row => row.querySelector('[colspan]'))) return;

        const pager = document.createElement('nav');
        pager.className = 'mt-3 client-pagination';
        const list = document.createElement('ul');
        list.className = 'pagination justify-content-center mb-0';
        pager.appendChild(list);
        tbody.closest('.table-responsive, .card')?.after(pager);

        const totalPages = Math.ceil(rows.length / perPage);
        function render(page) {
            rows.forEach(function(row, index) {
                row.style.display = (index >= (page - 1) * perPage && index < page * perPage) ? '' : 'none';
            });
            list.innerHTML = '';
            for (let i = 1; i <= totalPages; i++) {
                const item = document.createElement('li');
                item.className = 'page-item' + (i === page ? ' active' : '');
                const button = document.createElement('button');
                button.type = 'button'; button.className = 'page-link'; button.textContent = i;
                button.addEventListener('click', function() { render(i); });
                item.appendChild(button); list.appendChild(item);
            }
        }
        render(1);
    });

});
