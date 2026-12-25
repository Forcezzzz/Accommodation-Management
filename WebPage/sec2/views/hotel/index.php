<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">Hotel Confirm</h1>
            <p class="text-blue-100 text-sm">สำหรับโรงแรม: ดูจำนวนคนที่ถูกจอง แล้วกรอกจำนวนห้องที่จะใช้ (แก้ได้เฉพาะจำนวนห้อง)</p>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec2_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row items-center gap-3">
                <input type="hidden" name="controller" value="hotel">
                <input type="hidden" name="action" value="index">
                <label class="font-semibold text-gray-700 whitespace-nowrap">โรงแรม</label>
                <select name="acc" onchange="this.form.submit()" class="flex-1 h-11 px-4 rounded-xl bg-white border border-gray-300">
                    <option value="">-- เลือกชื่อโรงแรม --</option>
                    <?php $lastZone = null; foreach ($hotels as $a):
                        if ($lastZone !== $a['zone_id']) { if ($lastZone !== null) echo '</optgroup>'; echo '<optgroup label="' . h($a['zone_name']) . '">'; $lastZone = $a['zone_id']; } ?>
                        <option value="<?php echo (int)$a['acc_id']; ?>" <?php echo (int)$a['acc_id'] === $acc_id ? 'selected' : ''; ?>><?php echo h($a['acc_name']); ?></option>
                    <?php endforeach; if ($lastZone !== null) echo '</optgroup>'; ?>
                </select>
            </form>
        </div>

        <?php if ($hotel): ?>
            <div class="px-6 text-sm text-gray-600">
                ความจุ <b><?php echo (int)$hotel['capacity']; ?></b> คน/คืน · ราคา ¥<?php echo number_format((float)$hotel['price']); ?> ต่อห้องต่อคืน ·
                <?php echo count($bookings); ?> รายการ (รอยืนยัน <?php echo count(array_filter($bookings, fn($b) => (int)$b['rooms'] === 0)); ?>)
            </div>
            <div class="px-6">
                <div class="overflow-x-auto border rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-200 text-gray-700">
                                <th class="p-3">สำหรับ</th>
                                <th class="p-3 text-center">คน</th>
                                <th class="p-3">เข้า → ออก</th>
                                <th class="p-3">ล็อกถึง</th>
                                <th class="p-3 text-center">คืน</th>
                                <th class="p-3">จำนวนห้อง</th>
                                <th class="p-3 text-right">ค่าใช้จ่าย</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$bookings): ?>
                                <tr><td colspan="7" class="p-6 text-center text-gray-400">ยังไม่มีการจองที่โรงแรมนี้</td></tr>
                            <?php endif; ?>
                            <?php foreach ($bookings as $b): ?>
                                <tr class="border-t <?php echo (int)$b['rooms'] === 0 ? 'bg-amber-50' : ''; ?>">
                                    <td class="p-3"><?php echo h(BookingModel::label($b)); ?></td>
                                    <td class="p-3 text-center font-semibold"><?php echo (int)$b['people']; ?></td>
                                    <td class="p-3 whitespace-nowrap"><?php echo h($b['checkin_date']); ?> → <?php echo h($b['checkout_date']); ?></td>
                                    <td class="p-3 whitespace-nowrap"><?php echo $b['hold_end'] > $b['checkout_date'] ? h($b['hold_end']) : '-'; ?></td>
                                    <td class="p-3 text-center"><?php echo (int)$b['nights']; ?></td>
                                    <td class="p-3">
                                        <form action="index.php?controller=hotel&action=setRooms" method="post" class="flex flex-row items-center gap-2">
                                            <input type="hidden" name="acc" value="<?php echo (int)$acc_id; ?>">
                                            <input type="hidden" name="slot_date_id" value="<?php echo (int)$b['slot_date_id']; ?>">
                                            <input type="number" name="rooms" min="0" required value="<?php echo (int)$b['rooms'] ?: ''; ?>" placeholder="ห้อง" class="h-9 w-20 px-2 rounded-lg bg-white border border-gray-300">
                                            <input type="submit" value="<?php echo (int)$b['rooms'] > 0 ? 'แก้ไข' : 'ยืนยัน'; ?>" class="h-9 px-3 rounded-lg bg-blue-600 text-white cursor-pointer">
                                        </form>
                                    </td>
                                    <td class="p-3 text-right"><?php echo $b['cost'] !== null ? '¥' . number_format($b['cost']) : '<span class="text-amber-600">รอยืนยัน</span>'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
