<?php
$steps = [
    ['Accommodation', 'index.php?controller=accommodation&action=index', 'Enter hotel information and capacity in guests per night.'],
    ['Manage Slot', 'index.php?controller=manageslot&action=index', 'Select a sport category, then create slots for every round based on the number of teams (team names are not needed yet).'],
    ['Advance Booking', 'index.php?controller=booking&action=home', 'Assign slots to hotels by guest count, set the booking lock date, and reserve buffer capacity for each zone.'],
    ['Accommodation Confirm', 'index.php?controller=accommodationconfirm&action=index', 'Hotels enter the number of rooms they will use.'],
    ['Manage Slot Teams', 'index.php?controller=slotteam&action=index', 'Assign teams to the first round and rearrange slots so teams from the same country stay together · During the competition: Winner → assign to the next round slot, Loser → release the room.'],
    ['Cube View', 'index.php?controller=cube&action=index', 'Check each zone for fully booked nights (date × hotel, filter by sport category).'],
];
?>
<div class="flex flex-col items-center p-4">
    <div class="flex flex-col gap-4 w-full max-w-4xl rounded-2xl bg-white shadow-md pb-6">
        <div class="px-6 flex flex-col gap-2">
            <?php foreach ($steps as $i => [$name, $href, $desc]): ?>
                <a href="<?php echo $href; ?>"
                    class="flex flex-row items-center gap-4 border border-gray-200 rounded-xl px-4 py-3">
                    <span
                        class="bg-blue-600 text-white font-bold rounded-full w-8 h-8 flex items-center justify-center"><?php echo $i + 1; ?></span>
                    <span class="flex flex-col">
                        <span class="font-semibold text-gray-800"><?php echo h($name); ?></span>
                        <span class="text-sm text-gray-500"><?php echo h($desc); ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>