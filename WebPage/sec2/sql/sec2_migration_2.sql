-- =====================================================================
-- sec2 migration ชุดที่ 2 (รันหลัง sec2_migration.sql)
-- เลิกใช้ teamrequirements / requirementmembers
-- แล้วเก็บวันมา-วันกลับของแต่ละคนในตาราง members แทน
-- =====================================================================

-- 1) ตัดความสัมพันธ์ slotdate -> teamrequirements ก่อน
ALTER TABLE `slotdate` DROP FOREIGN KEY `fk_slotDate_teamReq`;
ALTER TABLE `slotdate` DROP COLUMN `team_req_id`;

-- 2) ลบ 2 ตาราง (ลูกก่อนแม่)
DROP TABLE IF EXISTS `requirementmembers`;
DROP TABLE IF EXISTS `teamrequirements`;

-- 3) วันมา-วันกลับรายคน (NULL = ทีมยังไม่ยืนยันการเดินทางของคนนี้)
ALTER TABLE `members`
  ADD COLUMN `date_in`  DATE NULL DEFAULT NULL,
  ADD COLUMN `date_out` DATE NULL DEFAULT NULL;
