<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-3xl">Accommodation Confirm</h1>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec2_flash(); ?>
            <form action="index.php" method="get" class="flex flex-row items-center gap-3">
                <input type="hidden" name="controller" value="accommodationconfirm">
                <input type="hidden" name="action" value="index">
                <label class="font-semibold text-gray-700 whitespace-nowrap">Accommodation</label>
                <div style="position:relative">
                    <input type="text" id="accSearch" placeholder="Search accommodation..." autocomplete="off"
                           class="h-11 px-4 rounded-xl bg-white border border-gray-300" style="width:260px">
                    <div id="accSearchList" class="bg-white border border-gray-300 rounded-lg text-sm shadow-md"
                         style="display:none;position:absolute;left:0;top:100%;margin-top:4px;z-index:40;width:360px;max-height:260px;overflow-y:auto;color:#1f2937"></div>
                </div>
                <select name="acc" id="accSelect" onchange="this.form.submit()" class="flex-1 h-11 px-4 rounded-xl bg-white border border-gray-300">
                    <option value="">-- Select Accommodation --</option>
                    <?php $lastZone = null; foreach ($hotels as $a):
                        if ($lastZone !== $a['zone_id']) { if ($lastZone !== null) echo '</optgroup>'; echo '<optgroup label="' . h($a['zone_name']) . '">'; $lastZone = $a['zone_id']; } ?>
                        <option value="<?php echo (int)$a['acc_id']; ?>" <?php echo (int)$a['acc_id'] === $acc_id ? 'selected' : ''; ?>><?php echo h($a['acc_name']); ?></option>
                    <?php endforeach; if ($lastZone !== null) echo '</optgroup>'; ?>
                </select>
            </form>
            <?php require("views/_select_search.php"); ?>
            <script>selectSearch('accSearch', 'accSelect', 'accSearchList');</script>
        </div>

        <?php if ($hotel): ?>
            <div class="px-6 text-sm text-gray-600">
                Capacity <b><?php echo (int)$hotel['capacity']; ?></b> people/night · Price ¥<?php echo number_format((float)$hotel['price']); ?> per room per night ·
                <?php echo count($bookings); ?> bookings (<?php echo count(array_filter($bookings, fn($b) => (int)$b['rooms'] === 0)); ?> awaiting confirmation)
            </div>
            <div class="px-6">
                <div class="overflow-x-auto border rounded-xl">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-200 text-gray-700">
                                <th class="p-3">For</th>
                                <th class="p-3 text-center">People</th>
                                <th class="p-3">In → Out</th>
                                <th class="p-3">Locked Until</th>
                                <th class="p-3 text-center">Nights</th>
                                <th class="p-3">Number of Rooms</th>
                                <th class="p-3 text-right">Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$bookings): ?>
                                <tr><td colspan="7" class="p-6 text-center text-gray-400">No bookings at this accommodation yet</td></tr>
                            <?php endif; ?>
                            <?php foreach ($bookings as $b): ?>
                                <tr class="border-t <?php echo (int)$b['rooms'] === 0 ? 'bg-amber-50' : ''; ?>">
                                    <td class="p-3"><?php echo h(BookingModel::label($b)); ?></td>
                                    <td class="p-3 text-center font-semibold"><?php echo (int)$b['people']; ?></td>
                                    <td class="p-3 whitespace-nowrap"><?php echo h($b['checkin_date']); ?> → <?php echo h($b['checkout_date']); ?></td>
                                    <td class="p-3 whitespace-nowrap"><?php echo $b['hold_end'] > $b['checkout_date'] ? h($b['hold_end']) : '-'; ?></td>
                                    <td class="p-3 text-center"><?php echo (int)$b['nights']; ?></td>
                                    <td class="p-3">
                                        <form action="index.php?controller=accommodationconfirm&action=setRooms" method="post" class="flex flex-row items-center gap-2">
                                            <input type="hidden" name="acc" value="<?php echo (int)$acc_id; ?>">
                                            <input type="hidden" name="slot_date_id" value="<?php echo (int)$b['slot_date_id']; ?>">
                                            <input type="number" name="rooms" min="0" required value="<?php echo (int)$b['rooms'] ?: ''; ?>" placeholder="Rooms" class="h-9 w-20 px-2 rounded-lg bg-white border border-gray-300">
                                            <input type="submit" value="<?php echo (int)$b['rooms'] > 0 ? 'Edit' : 'Confirm'; ?>" class="h-9 px-3 rounded-lg bg-blue-600 text-white cursor-pointer">
                                        </form>
                                    </td>
                                    <td class="p-3 text-right"><?php echo $b['cost'] !== null ? '¥' . number_format($b['cost']) : '<span class="text-amber-600">Pending</span>'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>