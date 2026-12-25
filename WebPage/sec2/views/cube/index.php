
<?php
$zone_name = '';
foreach ($zones as $z) if ((int)$z['zone_id'] === $zone_id) $zone_name = $z['zone_name'];

// Colors based on booking-to-capacity ratio
$cell_class = function (int $used, int $cap): string {
    if ($used <= 0) return 'bg-white text-gray-300';
    $r = $cap > 0 ? $used / $cap : 2;
    if ($r > 1)    return 'bg-red-300 text-red-900 font-bold';
    if ($r >= 0.9) return 'bg-red-200 text-red-800 font-semibold';
    if ($r >= 0.7) return 'bg-amber-100 text-amber-800';
    return 'bg-blue-50 text-blue-800';
};
?>
<div class="flex flex-col gap-5 items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-7xl rounded-2xl bg-white shadow-md pb-6">

        <div class="w-full text-white bg-blue-600 px-6 py-4 rounded-t-2xl">
            <h1 class="font-bold text-4xl">Cube View</h1>
        </div>

        <form action="index.php" method="get" class="px-6 flex flex-row flex-wrap items-center gap-3 text-sm">
            <input type="hidden" name="controller" value="cube">
            <input type="hidden" name="action" value="index">
            <label class="font-semibold text-black text-xl">Zone</label>
            <select name="zone" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                <?php foreach ($zones as $z): ?>
                    <option value="<?php echo (int)$z['zone_id']; ?>" <?php echo (int)$z['zone_id'] === $zone_id ? 'selected' : ''; ?>><?php echo h($z['zone_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <label class="font-semibold text-black text-xl ml-4">Sport Category</label>
            <select name="cat" onchange="this.form.submit()" class="h-10 px-3 rounded-lg bg-white border border-gray-300">
                <option value="0">All Categories</option>
                <?php foreach ($cube['categories'] as $cid => $cname): ?>
                    <option value="<?php echo (int)$cid; ?>" <?php echo (int)$cid === $category_id ? 'selected' : ''; ?>><?php echo h($cname); ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="px-6 flex flex-row flex-wrap gap-3 text-xs text-gray-600">
            <span class="px-2 py-1 rounded bg-blue-50 text-blue-800">&lt; 70%</span>
            <span class="px-2 py-1 rounded bg-amber-100 text-amber-800">70–89%</span>
            <span class="px-2 py-1 rounded bg-red-200 text-red-800">90–100%</span>
            <span class="px-2 py-1 rounded bg-red-300 text-red-900">Over Capacity</span>
            <span class="px-2 py-1 rounded border border-indigo-400 text-indigo-700">Purple border = Capacity reserved for the next round</span>
            <?php if ($category_id): ?><span class="px-2 py-1">Top = Selected Category · Bottom = Total</span><?php endif; ?>
            <span class="px-2 py-1">Hover over a cell to view details</span>
        </div>

        <?php if (!$cube['hotels']): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">No hotels in this zone yet.</div>
        <?php elseif (!$cube['dates']): ?>
            <div class="mx-6 p-8 text-center bg-gray-50 rounded-xl border text-gray-500">No bookings in zone <?php echo h($zone_name); ?> yet.</div>
        <?php else: ?>
            <div class="mx-6 overflow-x-auto border rounded-xl">
                <table class="border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-200 text-gray-700">
                            <th class="p-2 text-left sticky left-0 bg-gray-200" style="min-width:200px">Accommodation (Capacity)</th>
                            <?php foreach ($cube['dates'] as $d): ?>
                                <th class="p-2 text-center whitespace-nowrap" style="min-width:52px"><?php echo h(sec2_short_date($d)); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cube['hotels'] as $hotel):
                            $cap = (int)$hotel['capacity']; ?>
                            <tr class="border-t">
                                <td class="p-2 sticky left-0 bg-white border-r"><?php echo h($hotel['acc_name']); ?> <span class="text-gray-400">(<?php echo $cap; ?>)</span></td>
                                <?php foreach ($cube['dates'] as $d):
                                    $c = $cube['cells'][(int)$hotel['acc_id']][$d] ?? null;
                                    $all = (int)($c['all'] ?? 0);
                                    $tip = $c ? h($hotel['acc_name'] . ' ' . $d . "\nBooked: " . $all . '/' . $cap . " guests\n" . implode("\n", $c['items'])) : '';
                                    $holdBorder = ($c['hold'] ?? 0) > 0 ? 'border:2px solid #818cf8;' : '';
                                ?>
                                    <td class="p-1 text-center border-l <?php echo $cell_class($all, $cap); ?>" style="<?php echo $holdBorder; ?>" title="<?php echo $tip; ?>">
                                        <?php if ($all > 0): ?>
                                            <?php if ($category_id): ?>
                                                <div class="font-semibold"><?php echo (int)$c['cat'] ?: '·'; ?></div>
                                                <div class="text-gray-500"><?php echo $all; ?></div>
                                            <?php else: ?>
                                                <?php echo $all; ?>
                                            <?php endif; ?>
                                        <?php else: ?>·<?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="border-t-2 border-gray-400 bg-gray-100 font-semibold">
                            <td class="p-2 sticky left-0 bg-gray-100 border-r">Zone Total (<?php echo (int)$cube['capacity']; ?>)</td>
                            <?php foreach ($cube['dates'] as $d): ?>
                                <td class="p-1 text-center border-l <?php echo $cell_class($cube['totals'][$d], (int)$cube['capacity']); ?>"><?php echo (int)$cube['totals'][$d]; ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
