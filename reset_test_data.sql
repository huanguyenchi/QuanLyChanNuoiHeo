START TRANSACTION;

DELETE FROM ctxuatban;
DELETE FROM phieuxuatban;
DELETE FROM ctphieusudung;
DELETE FROM phieusudungvattu;
DELETE FROM ctphieunhapvattu;
DELETE FROM phieunhapvattu;
DELETE FROM chitietvattu;
DELETE FROM chitietdotnuoi;
DELETE FROM heo;
DELETE FROM dotnuoi;
DELETE FROM vattu;
DELETE FROM loai_heo;
DELETE FROM chuongnuoi;
DELETE FROM donvitinh;
DELETE FROM nhatkyhethong;

ALTER TABLE ctxuatban AUTO_INCREMENT = 1;
ALTER TABLE phieuxuatban AUTO_INCREMENT = 1;
ALTER TABLE ctphieusudung AUTO_INCREMENT = 1;
ALTER TABLE phieusudungvattu AUTO_INCREMENT = 1;
ALTER TABLE ctphieunhapvattu AUTO_INCREMENT = 1;
ALTER TABLE phieunhapvattu AUTO_INCREMENT = 1;
ALTER TABLE chitietvattu AUTO_INCREMENT = 1;
ALTER TABLE chitietdotnuoi AUTO_INCREMENT = 1;
ALTER TABLE heo AUTO_INCREMENT = 1;
ALTER TABLE dotnuoi AUTO_INCREMENT = 1;
ALTER TABLE vattu AUTO_INCREMENT = 1;
ALTER TABLE loai_heo AUTO_INCREMENT = 1;
ALTER TABLE chuongnuoi AUTO_INCREMENT = 1;
ALTER TABLE donvitinh AUTO_INCREMENT = 1;
ALTER TABLE nhatkyhethong AUTO_INCREMENT = 1;

INSERT INTO donvitinh (TENDVT) VALUES ('kg'), ('bao'), ('liều');
INSERT INTO loai_heo (TENLOAIHEO) VALUES ('Heo siêu nạc Yorkshire'), ('Heo Duroc');
INSERT INTO chuongnuoi (KHUVUC, SUCCHUA, TRANGTHAI) VALUES
('Khu A - Heo thịt', 60, 'Đang nuôi'),
('Khu B - Heo giống', 50, 'Trống'),
('Khu C - Cách ly', 20, 'Đang sửa chữa');
INSERT INTO vattu (TENVT, LOAIVATTU, SOLUONGTON, DONGIABUON, MADVT) VALUES
('Cám tăng trọng 25kg', 'Thức ăn', 140, 350000, 2),
('Vắc-xin dịch tả', 'Thuốc thú y', 47, 95000, 3),
('Chất sát trùng chuồng trại', 'Vệ sinh', 30, 120000, 1);

INSERT INTO phieunhapvattu (NGAYNHAP, MANV) VALUES ('2026-06-08', 1), ('2026-06-09', 2);
INSERT INTO ctphieunhapvattu (MAPN, MAVT, SOLUONGNHAP, DONGIANHAP, NGAYSX, NGAYHSD) VALUES
(1, 1, 200, 340000, '2026-05-20', '2027-05-20'),
(1, 2, 50, 90000, '2026-05-15', '2027-05-15'),
(2, 3, 30, 115000, '2026-06-01', '2028-06-01');
INSERT INTO chitietvattu (maVT, maPN, soLuongNhap, soLuongTonCTVT, donGiaNhap, ngaySX, ngayHSD) VALUES
(1, 1, 200, 140, 340000, '2026-05-20', '2027-05-20'),
(2, 1, 50, 47, 90000, '2026-05-15', '2027-05-15'),
(3, 2, 30, 30, 115000, '2026-06-01', '2028-06-01');

INSERT INTO dotnuoi (NGAYBATDAU, NGAYXUATDUKIEN, SOLUONGHEO, DONGIAGIONG, TRANGTHAI, MACHUONG) VALUES
('2026-06-10', '2026-10-10', 50, 1200000, 'Đang nuôi', 1),
('2026-03-01', '2026-06-15', 45, 1150000, 'Đã xuất bán', 2);
INSERT INTO heo (MALOAIHEO, MACHUONG, MADOT, NGAYSINH, TRONGLUONG, DON_GIA_HEO, TRANGTHAI) VALUES
(1, 1, 1, '2026-04-15', 2650, 1200000, 'Đang nuôi'),
(2, 2, 2, '2026-01-15', 0, 1150000, 'Đã xuất bán');
INSERT INTO chitietdotnuoi (MADOT, NGAYGHINHAN, TRONGLUONGBINHQUAN, SOLUONGHAOHUT, LUONGCAMTIEUTHU, GHICHUBIENDONG) VALUES
(1, '2026-07-10', 53.00, 0, 60, 'Đàn phát triển ổn định'),
(2, '2026-06-14', 60.00, 1, 0, 'Hoàn tất đợt nuôi');

INSERT INTO phieusudungvattu (NGAYSUDUNG, MADOT, MANV) VALUES ('2026-07-10', 1, 1);
INSERT INTO ctphieusudung (MAPSD, maCTVatTu, SOLUONGXUAT, ghiChu) VALUES
(1, 1, 60, 'Cám tăng trọng cho đàn heo Khu A'),
(1, 2, 3, 'Tiêm phòng định kỳ cho đàn heo Khu A');

INSERT INTO phieuxuatban (NGAYXUAT, TONGTIENXUATBAN, MANV) VALUES ('2026-06-15', 175500000, 1);
INSERT INTO ctxuatban (MAPXB, MADOT, PHANLOAIHEO, SOLUONGXUATBAN, TRONGLUONGXUAT, DON_GIA_XUAT, THANHTIENXUAT) VALUES
(1, 2, 'Heo thịt', 45, 2700, 65000, 175500000);

INSERT INTO nhatkyhethong (NOIDUNG) VALUES
('Khởi tạo lại dữ liệu mẫu hệ thống'),
('Nhập kho vật tư mẫu'),
('Tạo đợt nuôi mẫu và phiếu xuất bán mẫu');

COMMIT;
