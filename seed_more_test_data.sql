START TRANSACTION;

/* Giữ nguyên nhân viên và không tạo thêm dữ liệu xuất bán. */
INSERT INTO donvitinh (TENDVT)
SELECT 'lít' WHERE NOT EXISTS (SELECT 1 FROM donvitinh WHERE TENDVT='lít');
INSERT INTO donvitinh (TENDVT)
SELECT 'chai' WHERE NOT EXISTS (SELECT 1 FROM donvitinh WHERE TENDVT='chai');
INSERT INTO donvitinh (TENDVT)
SELECT 'gói' WHERE NOT EXISTS (SELECT 1 FROM donvitinh WHERE TENDVT='gói');

INSERT INTO loai_heo (TENLOAIHEO)
SELECT 'Heo Landrace' WHERE NOT EXISTS (SELECT 1 FROM loai_heo WHERE TENLOAIHEO='Heo Landrace');
INSERT INTO loai_heo (TENLOAIHEO)
SELECT 'Heo Pietrain' WHERE NOT EXISTS (SELECT 1 FROM loai_heo WHERE TENLOAIHEO='Heo Pietrain');
INSERT INTO loai_heo (TENLOAIHEO)
SELECT 'Heo lai 3 máu' WHERE NOT EXISTS (SELECT 1 FROM loai_heo WHERE TENLOAIHEO='Heo lai 3 máu');

INSERT INTO chuongnuoi (KHUVUC,SUCCHUA,TRANGTHAI) VALUES
('Khu C - Heo thịt', 70, 'Đang nuôi'),
('Khu D - Heo giống', 40, 'Đang nuôi'),
('Khu E - Heo cai sữa', 45, 'Trống'),
('Khu F - Heo hậu bị', 50, 'Trống'),
('Khu G - Cách ly', 20, 'Đang sửa chữa'),
('Khu H - Heo thịt', 65, 'Đang nuôi'),
('Khu I - Dự phòng', 35, 'Trống'),
('Khu J - Vệ sinh', 30, 'Đang sửa chữa');

INSERT INTO dotnuoi (NGAYBATDAU,NGAYXUATDUKIEN,SOLUONGHEO,DONGIAGIONG,TRANGTHAI,MACHUONG)
VALUES ('2026-06-15','2026-10-15',65,1180000,'Đang nuôi',(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu C - Heo thịt' LIMIT 1));
SET @dot_c = LAST_INSERT_ID();
INSERT INTO dotnuoi (NGAYBATDAU,NGAYXUATDUKIEN,SOLUONGHEO,DONGIAGIONG,TRANGTHAI,MACHUONG)
VALUES ('2026-06-25','2026-11-01',35,1450000,'Đang nuôi',(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu D - Heo giống' LIMIT 1));
SET @dot_d = LAST_INSERT_ID();
INSERT INTO dotnuoi (NGAYBATDAU,NGAYXUATDUKIEN,SOLUONGHEO,DONGIAGIONG,TRANGTHAI,MACHUONG)
VALUES ('2026-07-01','2026-11-10',60,1250000,'Đang nuôi',(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu H - Heo thịt' LIMIT 1));
SET @dot_h = LAST_INSERT_ID();

INSERT INTO heo (MALOAIHEO,MACHUONG,MADOT,NGAYSINH,TRONGLUONG,DON_GIA_HEO,TRANGTHAI) VALUES
((SELECT MALOAIHEO FROM loai_heo WHERE TENLOAIHEO='Heo Landrace'),(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu C - Heo thịt'),@dot_c,'2026-04-20',3200,1180000,'Đang nuôi'),
((SELECT MALOAIHEO FROM loai_heo WHERE TENLOAIHEO='Heo Pietrain'),(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu D - Heo giống'),@dot_d,'2026-04-25',1500,1450000,'Đang nuôi'),
((SELECT MALOAIHEO FROM loai_heo WHERE TENLOAIHEO='Heo lai 3 máu'),(SELECT MACHUONG FROM chuongnuoi WHERE KHUVUC='Khu H - Heo thịt'),@dot_h,'2026-05-01',2850,1250000,'Đang nuôi');

INSERT INTO chitietdotnuoi (MADOT,NGAYGHINHAN,TRONGLUONGBINHQUAN,SOLUONGHAOHUT,LUONGCAMTIEUTHU,GHICHUBIENDONG) VALUES
(@dot_c,'2026-07-01',49.20,0,85,'Đàn khỏe mạnh, tăng trọng tốt'),
(@dot_c,'2026-07-10',52.10,1,92,'Theo dõi một con biếng ăn'),
(@dot_d,'2026-07-05',42.85,0,48,'Đàn heo giống ổn định'),
(@dot_h,'2026-07-12',47.50,0,76,'Đã vệ sinh chuồng định kỳ');

INSERT INTO vattu (TENVT,LOAIVATTU,SOLUONGTON,DONGIABUON,MADVT) VALUES
('Cám tập ăn cho heo con','Thức ăn',0,420000,(SELECT MADVT FROM donvitinh WHERE TENDVT='bao' LIMIT 1)),
('Men tiêu hóa','Thuốc thú y',0,180000,(SELECT MADVT FROM donvitinh WHERE TENDVT='gói' LIMIT 1)),
('Vitamin C tổng hợp','Thuốc thú y',0,85000,(SELECT MADVT FROM donvitinh WHERE TENDVT='chai' LIMIT 1)),
('Dung dịch sát khuẩn','Vệ sinh',0,135000,(SELECT MADVT FROM donvitinh WHERE TENDVT='lít' LIMIT 1)),
('Cám nái nuôi con','Thức ăn',0,390000,(SELECT MADVT FROM donvitinh WHERE TENDVT='bao' LIMIT 1));

INSERT INTO phieunhapvattu (NGAYNHAP,MANV) VALUES ('2026-06-20',1),('2026-06-28',2),('2026-07-03',3),('2026-07-08',1),('2026-07-12',2);
SET @pn_1 = LAST_INSERT_ID();
SET @pn_2 = @pn_1 + 1;
SET @pn_3 = @pn_1 + 2;
SET @pn_4 = @pn_1 + 3;
SET @pn_5 = @pn_1 + 4;

INSERT INTO ctphieunhapvattu (MAPN,MAVT,SOLUONGNHAP,DONGIANHAP,NGAYSX,NGAYHSD) VALUES
(@pn_1,(SELECT MAVT FROM vattu WHERE TENVT='Cám tập ăn cho heo con'),80,410000,'2026-05-15','2027-05-15'),
(@pn_1,(SELECT MAVT FROM vattu WHERE TENVT='Men tiêu hóa'),40,170000,'2026-05-20','2027-05-20'),
(@pn_2,(SELECT MAVT FROM vattu WHERE TENVT='Vitamin C tổng hợp'),60,80000,'2026-05-25','2027-05-25'),
(@pn_2,(SELECT MAVT FROM vattu WHERE TENVT='Dung dịch sát khuẩn'),100,130000,'2026-06-01','2028-06-01'),
(@pn_3,(SELECT MAVT FROM vattu WHERE TENVT='Cám nái nuôi con'),90,380000,'2026-06-10','2027-06-10'),
(@pn_3,1,120,345000,'2026-06-12','2027-06-12'),
(@pn_4,2,80,92000,'2026-06-18','2027-06-18'),
(@pn_4,3,50,118000,'2026-06-20','2028-06-20'),
(@pn_5,(SELECT MAVT FROM vattu WHERE TENVT='Cám tập ăn cho heo con'),60,415000,'2026-06-25','2027-06-25'),
(@pn_5,(SELECT MAVT FROM vattu WHERE TENVT='Vitamin C tổng hợp'),40,82000,'2026-06-28','2027-06-28');

INSERT INTO chitietvattu (maVT,maPN,soLuongNhap,soLuongTonCTVT,donGiaNhap,ngaySX,ngayHSD)
SELECT MAVT,MAPN,SOLUONGNHAP,SOLUONGNHAP,DONGIANHAP,NGAYSX,NGAYHSD FROM ctphieunhapvattu WHERE MAPN BETWEEN @pn_1 AND @pn_5;
UPDATE vattu v SET SOLUONGTON=(SELECT COALESCE(SUM(l.soLuongTonCTVT),0) FROM chitietvattu l WHERE l.maVT=v.MAVT);

INSERT INTO phieusudungvattu (NGAYSUDUNG,MADOT,MANV) VALUES ('2026-07-04',@dot_c,1),('2026-07-06',@dot_d,2),('2026-07-09',@dot_h,3),('2026-07-11',@dot_c,1);
SET @psd_1 = LAST_INSERT_ID();
SET @psd_2 = @psd_1 + 1;
SET @psd_3 = @psd_1 + 2;
SET @psd_4 = @psd_1 + 3;

INSERT INTO ctphieusudung (MAPSD,maCTVatTu,SOLUONGXUAT,ghiChu) VALUES
(@psd_1,(SELECT maCTVatTu FROM chitietvattu WHERE maVT=(SELECT MAVT FROM vattu WHERE TENVT='Cám tập ăn cho heo con') ORDER BY maCTVatTu LIMIT 1),15,'Cám tuần đầu cho Khu C'),
(@psd_1,(SELECT maCTVatTu FROM chitietvattu WHERE maVT=(SELECT MAVT FROM vattu WHERE TENVT='Men tiêu hóa') ORDER BY maCTVatTu LIMIT 1),4,'Hỗ trợ tiêu hóa Khu C'),
(@psd_2,(SELECT maCTVatTu FROM chitietvattu WHERE maVT=(SELECT MAVT FROM vattu WHERE TENVT='Vitamin C tổng hợp') ORDER BY maCTVatTu LIMIT 1),6,'Bổ sung vitamin Khu D'),
(@psd_3,(SELECT maCTVatTu FROM chitietvattu WHERE maVT=(SELECT MAVT FROM vattu WHERE TENVT='Dung dịch sát khuẩn') ORDER BY maCTVatTu LIMIT 1),12,'Sát khuẩn định kỳ Khu H'),
(@psd_4,(SELECT maCTVatTu FROM chitietvattu WHERE maVT=1 ORDER BY maCTVatTu LIMIT 1),20,'Cám tăng trọng Khu C');

UPDATE chitietvattu l JOIN (SELECT maCTVatTu,SUM(SOLUONGXUAT) AS used_qty FROM ctphieusudung WHERE MAPSD BETWEEN @psd_1 AND @psd_4 GROUP BY maCTVatTu) u ON u.maCTVatTu=l.maCTVatTu SET l.soLuongTonCTVT=GREATEST(0,l.soLuongTonCTVT-u.used_qty);
UPDATE vattu v SET SOLUONGTON=(SELECT COALESCE(SUM(l.soLuongTonCTVT),0) FROM chitietvattu l WHERE l.maVT=v.MAVT);

INSERT INTO nhatkyhethong (NOIDUNG) VALUES
('Bổ sung bộ dữ liệu mẫu mở rộng cho chức năng chăn nuôi'),
('Tạo dữ liệu chuồng, đợt nuôi và đàn heo mẫu'),
('Tạo dữ liệu vật tư, lô kho, nhập kho và xuất dùng mẫu');

COMMIT;
