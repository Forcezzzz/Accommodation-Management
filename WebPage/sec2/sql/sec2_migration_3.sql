-- =====================================================================
-- sec2 migration ชุดที่ 3 (รันหลัง sec2_migration_2.sql) — รันซ้ำได้
-- =====================================================================

-- 1) ปักหมุดคนกับการจอง: ใช้เมื่อทีม/แอดมินเลือกโรงแรมให้คนนั้นโดยเฉพาะ
--    (หน้า "รายชื่อผู้เข้าพัก" ของ sec1, คำร้องเพิ่มคน/อยู่ต่อของ sec4)
ALTER TABLE `members`
  ADD COLUMN IF NOT EXISTS `stay_slot_date_id` int(11) NULL DEFAULT NULL;

-- 2) การจองที่ทีมจ่ายเอง (อยู่ต่อหลังตกรอบ / คนเกิน quota ที่แยกโรงแรม)
ALTER TABLE `slotdate`
  ADD COLUMN IF NOT EXISTS `self_pay` tinyint(1) NOT NULL DEFAULT 0;
