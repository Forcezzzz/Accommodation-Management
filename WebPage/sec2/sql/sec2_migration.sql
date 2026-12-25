-- =====================================================================
-- sec2 migration: ปรับตาราง slot ให้เป็น "seat" (ที่นั่งของทีมในรอบนั้น)
-- รันครั้งเดียวใน phpMyAdmin (ฐานข้อมูล housinghub) ก่อนใช้หน้า sec2 ชุดใหม่
-- =====================================================================

-- 1) seat ที่ยังไม่รู้ทีม: team_id ว่างได้
--    รอบชิง / ตกรอบ / ยังไม่รู้ผล: next_slot_id ว่างได้
ALTER TABLE `slot`
  MODIFY `team_id` int(11) NULL DEFAULT NULL,
  MODIFY `next_slot_id` int(11) NULL DEFAULT NULL;

-- 2) seat อยู่โซนไหน (บางรอบมีสนาม 2 โซน) และเป็น seat ที่เท่าไรของรอบ
ALTER TABLE `slot`
  ADD COLUMN `zone_id` int(11) NULL DEFAULT NULL AFTER `stage_id`,
  ADD COLUMN `seat_no` int(11) NOT NULL DEFAULT 1 AFTER `zone_id`,
  ADD KEY `zone_id` (`zone_id`),
  ADD CONSTRAINT `fk_slot_zone` FOREIGN KEY (`zone_id`) REFERENCES `zone` (`id`);

-- หมายเหตุหน่วย: ตั้งแต่ชุดนี้ accommodation.capacity = จำนวน "คน" สูงสุดต่อคืน
-- slotdate.realquantity_room = 0 หมายถึง "รอโรงแรมยืนยันจำนวนห้อง"
