-- =====================================================================
-- sec4 migration (รันหลัง sec1_migration.sql) — รันซ้ำได้
-- คอลัมน์ที่หน้า Admin ใช้ตอนอนุมัติคำร้องและปรับที่พัก
-- =====================================================================
ALTER TABLE `requestform`
  ADD COLUMN IF NOT EXISTS `accommodation_id` int(11) NULL DEFAULT NULL,   -- โรงแรมที่เลือกตอนอนุมัติ (ขออยู่ต่อ)
  ADD COLUMN IF NOT EXISTS `new_member_id` int(11) NULL DEFAULT NULL,      -- สมาชิกที่ถูกสร้างจากคำร้อง (เพิ่มคน / เปลี่ยนตัว)
  ADD COLUMN IF NOT EXISTS `housing_done` tinyint(1) NOT NULL DEFAULT 0,   -- ปรับที่พักแล้ว
  ADD COLUMN IF NOT EXISTS `housing_note` text NULL DEFAULT NULL;          -- สรุปสิ่งที่ระบบเปลี่ยน

-- หน้า Payment: จ่ายต่อ "การจอง" (slotdate) — buffer ไม่มี slot จึงให้ slot_id ว่างได้
ALTER TABLE `payment`
  MODIFY `slot_id` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `slot_date_id` int(11) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `note` varchar(255) NULL DEFAULT NULL;
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_slotdate` FOREIGN KEY IF NOT EXISTS (`slot_date_id`) REFERENCES `slotdate` (`id`);
