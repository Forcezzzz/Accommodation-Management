
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-6xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-4xl">Manage Slot</h1>
        </div>

        <div class="px-6 flex flex-col gap-3">
            <?php sec2_flash(); ?>
            <?php $picker_controller = 'manageslot'; require("views/_category_picker.php"); ?>
        </div>

        <?php if (!$category): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">Select a sport category to view the competition schedule and create slots.</div>
        <?php elseif (!$stages): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">No competition stages available for this category yet. (Add stages on the Sec5 Stage page.)</div>
        <?php else: ?>
            <div class="px-6 text-sm text-gray-600">
                Sport quota for <?php echo h($category['sport_name']); ?>: <b><?php echo (int)$category['quota']; ?></b> people ·
                <?php echo (int)$category['category_count']; ?> categories → Suggested <b><?php echo ManageSlotModel::suggestedPeople($category); ?></b> people/slot (used on the booking page)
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
                                Competition: <?php echo h(sec2_short_date($s['start_date'])); ?><?php echo $s['end_date'] !== $s['start_date'] ? ' – ' . h(sec2_short_date($s['end_date'])) : ''; ?>
                                · <?php echo h($s['arenas'] ?: 'No arenas assigned yet'); ?>
                            </span>
                        </div>
                        <div class="flex flex-row flex-wrap items-center gap-2 text-sm">
                            <?php foreach ($s['zones'] as $zid => $zname): ?>
                                <span class="bg-blue-100 text-blue-800 px-2.5 py-1 rounded-full">Zone <?php echo h($zname); ?></span>
                            <?php endforeach; ?>
                            <span class="px-2.5 py-1 rounded-full font-semibold <?php echo $badge; ?>">Slots <?php echo $seats; ?> / <?php echo $need; ?> teams</span>
                            <span class="bg-indigo-100 text-indigo-800 px-2.5 py-1 rounded-full">Booked: <?php echo (int)$s['seats_booked']; ?></span>
                            <span class="bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-full">Teams assigned: <?php echo (int)$s['seats_team']; ?></span>
                        </div>
                    </div>

                    <div class="px-5 py-3 flex flex-col gap-3 text-sm">
                        <div class="text-gray-600">
                            Suggested booking details: Check-in <b><?php echo h($s['suggest_checkin']); ?></b>
                            · Check-out <b><?php echo h($s['suggest_checkout']); ?></b>
                            · Lock until <b><?php echo h($s['suggest_lock_to']); ?></b>
                            <?php if ($s['next_stage']): ?>
                                <span class="text-gray-400">(Next stage: <?php echo h($s['next_stage']['stage_name']); ?>, starts <?php echo h($s['next_stage']['start_date']); ?>)</span>
                            <?php else: ?>
                                <span class="text-gray-400">(Final stage)</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($multiZone): ?>
                            <div class="text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                This stage has arenas in more than one zone. Distribute the slots among the zones manually (e.g. <?php echo $need; ?> teams → <?php echo (int)ceil($need / count($s['zones'])); ?> slots per zone).
                            </div>
                        <?php endif; ?>

                        <?php if ($s['seats_per_zone']): ?>
                            <div class="flex flex-row flex-wrap gap-2">
                                <?php foreach ($s['seats_per_zone'] as $pz): ?>
                                    <span class="border border-gray-300 rounded-lg px-2 py-1"><?php echo h($pz['zone_name'] ?? 'Unassigned Zone'); ?>: <?php echo (int)$pz['n']; ?> slots</span>
                                <?php endforeach; ?>
                                <a class="text-blue-600 underline px-2 py-1" href="index.php?controller=slotteam&action=index&cat=<?php echo (int)$category_id; ?>&stage=<?php echo (int)$s['stage_id']; ?>">View Slots / Assign Teams →</a>
                            </div>
                        <?php endif; ?>

                        <?php if ($s['slot_list']): ?>
                            <div class="flex flex-row flex-wrap items-center gap-2">
                                <span class="text-gray-500">Slots for this stage:</span>
                                <?php $empty = 0; foreach ($s['slot_list'] as $sl):
                                    $free = $sl['country_name'] === null && !$sl['booked']; if ($free) $empty++; ?>
                                    <span class="inline-flex items-center gap-1 border rounded-lg pl-2 <?php echo $free ? 'border-gray-300' : 'border-blue-200 bg-blue-50'; ?>">
                                        #<?php echo (int)$sl['seat_no']; ?>
                                        <span class="text-gray-400"><?php echo h($sl['zone_name']); ?></span>
                                        <?php if ($sl['country_name']): ?><span class="text-emerald-700"><?php echo h($sl['country_name']); ?></span><?php endif; ?>
                                        <?php if ($sl['booked']): ?><span class="text-indigo-600 text-xs">Booked</span><?php endif; ?>
                                        <?php if ($free): ?>
                                            <form action="index.php?controller=manageslot&action=deleteSeat" method="post" class="inline">
                                                <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                                                <input type="hidden" name="slot_id" value="<?php echo (int)$sl['slot_id']; ?>">
                                                <button type="submit" title="Delete this slot" class="px-2 py-1 text-red-600 cursor-pointer">✕</button>
                                            </form>
                                        <?php else: ?><span class="px-1"></span><?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if ($empty > 0): ?>
                                    <form action="index.php?controller=manageslot&action=deleteEmpty" method="post" onsubmit="return confirm('Delete all <?php echo $empty; ?> empty slots for this stage?');">
                                        <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                                        <input type="hidden" name="stage_id" value="<?php echo (int)$s['stage_id']; ?>">
                                        <button type="submit" class="px-3 py-1 rounded-lg text-red-600 border border-red-300 cursor-pointer">Delete All Empty Slots (<?php echo $empty; ?>)</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs text-gray-400">Only slots without assigned teams or bookings can be deleted. (Cancel booked slots on the Advance Booking page first.)</div>
                        <?php endif; ?>

                        <?php if ($s['zones']): ?>
                        <form action="index.php?controller=manageslot&action=createSeats" method="post" class="flex flex-row flex-wrap items-end gap-3">
                            <input type="hidden" name="cat" value="<?php echo (int)$category_id; ?>">
                            <input type="hidden" name="stage_id" value="<?php echo (int)$s['stage_id']; ?>">
                            <div>
                                <label class="block text-gray-600 mb-1">Slot Zone</label>
                                <select name="zone_id" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                                    <?php foreach ($s['zones'] as $zid => $zname): ?>
                                        <option value="<?php echo (int)$zid; ?>"><?php echo h($zname); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-600 mb-1">Number of Slots</label>
                                <input type="number" name="count" min="1" max="64" required
                                    value="<?php echo max(1, $multiZone ? (int)ceil($need / count($s['zones'])) : max(1, $need - $seats)); ?>"
                                    class="h-10 w-24 px-3 rounded-lg bg-white border border-gray-300">
                            </div>
                            <input type="submit" value="+ Create Slots" class="h-10 px-4 rounded-lg bg-green-500 hover:bg-green-600 text-white font-semibold cursor-pointer">
                        </form>
                        <?php else: ?>
                            <div class="text-red-600">No arenas (sportarena) are assigned to this stage, so the zone cannot be determined. Ask Sec5 to add an arena first.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
