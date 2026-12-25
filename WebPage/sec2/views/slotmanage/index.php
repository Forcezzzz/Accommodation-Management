<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">Manage Slot</h1>
            <p class="text-blue-100 text-sm">สร้าง slot ของแต่ละรอบ (1 slot = ที่ของ 1 ทีม) แอดมินกรอกเอง ระบบช่วยเสนอค่าจากตารางแข่ง</p>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec2_flash(); ?>
            <?php $picker_controller = 'manageslot'; require("views/_category_picker.php"); ?>
        </div>

        <?php if (!$category): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">เลือกประเภทกีฬาเพื่อดูตารางแข่งและสร้าง slot</div>
        <?php elseif (!$stages): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">ประเภทนี้ยังไม่มีรอบแข่งขัน (เพิ่มได้ที่หน้า Stage ของ sec5)</div>
        <?php else: ?>
            <div class="px-6 text-sm text-gray-600">
                quota กีฬา <?php echo h($category['sport_name']); ?>: <b><?php echo (int)$category['quota']; ?></b> คน ·
                มี <?php echo (int)$category['category_count']; ?> ประเภท → เสนอ <b><?php echo SlotModel::suggestedPeople($category); ?></b> คน/slot (ใช้ในหน้าจอง)
            </div>

            <div class="px-6 flex flex-col gap-3">
                <?php foreach ($stages as $s):
                    $seats = (int)$s['seats'];
                    $need  = (int)$s['count_team'];
                    $multiZone = count($s['zones']) > 1;
                    $badge = $seats === 0 ? 'bg-gray-100 text-gray-600' : ($seats === $need ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800');
                ?>
                <div class="border border-gray-200 rounded-xl overflow-hidden">
                    <div class="flex flex-row flex-wrap items-center justify-between gap-3 px-5 py-3 bg-gray-50">
                        <div class="flex flex-col">
                            <span class="font-semibold text-gray-800"><?php echo h($s['stage_name']); ?></span>
                            <span class="text-sm text-gray-500">
                                แข่ง <?php echo h(sec2_short_date($s['start_date'])); ?><?php echo $s['end_date'] !== $s['start_date'] ? ' – ' . h(sec2_short_date($s['end_date'])) : ''; ?>
                                · <?php echo h($s['arenas'] ?: 'ยังไม่กำหนดสนาม'); ?>
                            </span>
                        </div>
                        <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
                            <?php foreach ($s['zones'] as $zid => $zname): ?>
                                <span class="bg-blue-100 text-blue-800 px-2.5 py-1 rounded-full">โซน <?php echo h($zname); ?></span>
                            <?php endforeach; ?>
                            <span class="px-2.5 py-1 rounded-full font-semibold <?php echo $badge; ?>">slot <?php echo $seats; ?> / <?php echo $need; ?> ทีม</span>
                            <span class="bg-indigo-100 text-indigo-800 px-2.5 py-1 rounded-full">จองแล้ว <?php echo (int)$s['seats_booked']; ?></span>
                            <span class="bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full">มีทีม <?php echo (int)$s['seats_team']; ?></span>
                        </div>
                    </div>

                    <div class="px-5 py-3 flex flex-col gap-3 text-sm">
                        <div class="text-gray-600">
                            ค่าที่ระบบเสนอสำหรับการจอง: เช็กอิน <b><?php echo h($s['suggest_checkin']); ?></b>
                            · เช็กเอาต์ <b><?php echo h($s['suggest_checkout']); ?></b>
                            · ล็อกถึง <b><?php echo h($s['suggest_lock_to']); ?></b>
                            <?php if ($s['next_stage']): ?>
                                <span class="text-gray-400">(รอบถัดไป <?php echo h($s['next_stage']['stage_name']); ?> แข่ง <?php echo h($s['next_stage']['start_date']); ?>)</span>
                            <?php else: ?>
                                <span class="text-gray-400">(รอบสุดท้าย)</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($multiZone): ?>
                            <div class="text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                รอบนี้มีสนามมากกว่า 1 โซน แบ่ง slot ตามโซนเอง (เช่น <?php echo $need; ?> ทีม → โซนละ <?php echo (int)ceil($need / count($s['zones'])); ?>)
                            </div>
                        <?php endif; ?>

                        <?php if ($s['seats_per_zone']): ?>
                            <div class="flex flex-row flex-wrap gap-2">
                                <?php foreach ($s['seats_per_zone'] as $pz): ?>
                                    <span class="border border-gray-300 rounded-lg px-2 py-1"><?php echo h($pz['zone_name'] ?? 'ไม่ระบุโซน'); ?>: <?php echo (int)$pz['n']; ?> slot</span>
                                <?php endforeach; ?>
                                <a class="text-blue-600 underline px-2 py-1" href="index.php?controller=slotteam&action=index&cat=<?php echo (int)$category_id; ?>&stage=<?php echo (int)$s['stage_id']; ?>">ดู slot / ใส่ทีม →</a>
                            </div>
                        <?php endif; ?>

                        <?php if ($s['slot_list']): ?>
                            <div class="flex flex-row flex-wrap items-center gap-2">
                                <span class="text-gray-500">slot ของรอบนี้:</span>
                                <?php $empty = 0; foreach ($s['slot_list'] as $sl):
                                    $free = $sl['country_name'] === null && !$sl['booked']; if ($free) $empty++; ?>
                                    <span class="inline-flex items-center gap-1 border rounded-lg pl-2 <?php echo $free ? 'border-gray-300' : 'border-blue-200 bg-blue-50'; ?>">
                                        #<?php echo (int)$sl['seat_no']; ?>
                                        <span class="text-gray-400"><?php echo h($sl['zone_name']); ?></span>
                                        <?php if ($sl['country_name']): ?><span class="text-emerald-700"><?php echo h($sl['country_name']); ?></span><?php endif; ?>
                                        <?php if ($sl['booked']): ?><span class="text-indigo-600 text-xs">จองแล้ว</span><?php endif; ?>
                                        <?php if ($free): ?>
                                            <form action="index.php?controller=manageslot&action=deleteSeat" method="post" class="inline">
                                                <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                                                <input type="hidden" name="slot_id" value="<?php echo (int)$sl['slot_id']; ?>">
                                                <button type="submit" title="ลบ slot นี้" class="px-2 py-1 text-red-600 cursor-pointer">✕</button>
                                            </form>
                                        <?php else: ?><span class="px-1"></span><?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if ($empty > 0): ?>
                                    <form action="index.php?controller=manageslot&action=deleteEmpty" method="post" onsubmit="return confirm('ลบ slot ที่ยังว่างทั้งหมด <?php echo $empty; ?> อันของรอบนี้?');">
                                        <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                                        <input type="hidden" name="stage_id" value="<?php echo (int)$s['stage_id']; ?>">
                                        <button type="submit" class="px-3 py-1 rounded-lg text-red-600 border border-red-300 cursor-pointer">ลบ slot ว่างทั้งหมด (<?php echo $empty; ?>)</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs text-gray-400">ลบได้เฉพาะ slot ที่ยังไม่มีทีมและยังไม่จอง (slot ที่จองแล้วให้ยกเลิกการจองที่หน้า Advance Booking ก่อน)</div>
                        <?php endif; ?>

                        <?php if ($s['zones']): ?>
                        <form action="index.php?controller=manageslot&action=createSeats" method="post" class="flex flex-row flex-wrap items-end gap-3">
                            <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                            <input type="hidden" name="stage_id" value="<?php echo (int)$s['stage_id']; ?>">
                            <div>
                                <label class="block text-gray-600 mb-1">โซนของ slot</label>
                                <select name="zone_id" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                                    <?php foreach ($s['zones'] as $zid => $zname): ?>
                                        <option value="<?php echo (int)$zid; ?>"><?php echo h($zname); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-600 mb-1">จำนวน slot</label>
                                <input type="number" name="count" min="1" max="64" required
                                    value="<?php echo max(1, $multiZone ? (int)ceil($need / count($s['zones'])) : max(1, $need - $seats)); ?>"
                                    class="h-10 w-24 px-3 rounded-lg bg-white border border-gray-300">
                            </div>
                            <input type="submit" value="+ สร้าง slot" class="h-10 px-4 rounded-lg bg-green-500 hover:bg-green-600 text-white font-semibold cursor-pointer">
                        </form>
                        <?php else: ?>
                            <div class="text-red-600">รอบนี้ยังไม่ได้ผูกสนาม (sportarena) จึงไม่รู้โซน ให้ sec5 เพิ่มสนามก่อน</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
