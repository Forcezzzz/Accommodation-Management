
<div class="flex flex-col  gap-3 items-center justify-center p-4">

    <div class="gap-5 flex  flex-col w-full max-w-[600px] rounded-2xl bg-white items-center justify-center">
        <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between">
            <h1 class="w-1/4 text font-bold text-4xl">Accommodation</h1>

            <div class="flex flex-row gap-2 w-1/4  h-full items-center justify-end ">
                <a onclick="openAddModal()"
                    class="flex flex-row gap-2 bg-green-500 px-3 h-2/3 w-32 rounded-full cursor-pointer items-center justify-center text-2xl">
                    <p>+ Add</p>
                </a>
            </div>
        </div>
        <div class=" h-12 w-full px-5 flex flex-row justify-between">
            <form action="index.php" method="get" class="w-full h-full gap-2 h-full flex items-center justify-center">
                <input type="hidden" name="controller" value="accommodation">
                <input type="hidden" name="action" value="search">
                <input class="px-5 w-3/6 h-full border border-gray-500 rounded-xl" type="text" name="name"
                    value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>"
                    class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search">
                <select name="zoneid" id="" class="w-2/6 h-full border border-gray-500 rounded-xl px-3">
                    <option value="all" <?php echo (($_GET['zoneid'] ?? 'all') === 'all') ? 'selected' : ''; ?>>All Zones</option>
                    <?php
                    foreach ($zone_rows as $row): ?>
                        <option value="<?php echo $row['id']; ?>" <?php echo (($_GET['zoneid'] ?? '') == $row['id']) ? 'selected' : ''; ?>><?php echo $row['name']; ?></option>
                        <?php
                    endforeach;
                    ?>
                </select>
                <div class="w-32  flex flex-row h-full px-2 justify-center items-center rounded-full bg-blue-500">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6 text-white">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>

                    <input type="submit" value=" search" class="text-xl text-white cursor-pointer ">

                </div>
            </form>
        </div>

        <div class="w-full flex flex-col bg-gray-200 gap-3">
            <?php
            $msg_map = [
                'added'   => ['Accommodation added successfully.', 'bg-green-100 text-green-700'],
                'updated' => ['Accommodation updated successfully.', 'bg-green-100 text-green-700'],
                'deleted' => ['Accommodation deleted successfully.', 'bg-green-100 text-green-700'],
                'in_use'  => ['Cannot delete because this accommodation is being used in the booking system.', 'bg-red-100 text-red-700'],
                'invalid' => ['Invalid information. Please check and try again.', 'bg-red-100 text-red-700'],
                'error'   => ['Failed to save. Please try again.', 'bg-red-100 text-red-700'],
            ];
            $msg_key = $_GET['msg'] ?? '';
            if (isset($msg_map[$msg_key])): ?>
                <div class="w-full px-5 py-2 text-sm <?php echo $msg_map[$msg_key][1]; ?>">
                    <?php echo $msg_map[$msg_key][0]; ?>
                </div>
            <?php endif; ?>
            <div class="w-full text-lg gap-3 flex flex-row items-center">
                <p>Total</p>
                <p><?php
                echo count($acc_rows);
                ?></p>
                <p>Accommodations</p>
                
            </div>
            <?php foreach ($acc_rows as $row): ?>
                <div class="flex flex-col bg-white rounded-xl  border  ">
                    <div class="px-5 w-full shadow flex flex-row items-center justify-between h-14  w-full ">

                        <div class="w-full flex flex-row items-center p-4 justify-between">
                            <p>
                                <?php echo ($row["acc_name"]); ?>
                            </p>

                        </div>
                        <div class="flex flex-row w-full gap-2 text-sm text-gray-400 flex item-center justify-end">
                            <p>Phone</p>
                            <p><?php echo ($row["phone"]); ?></p>
                            <!-- Expand/Collapse Button -->
                            <p class="text-black cursor-pointer hover:bg-gray-200 rounded-full transition-colors"
                                onclick="toggleAccordion('detail-<?php echo $row['acc_id']; ?>')">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                    class="size-6">
                                    <path fill-rule="evenodd"
                                        d="M12.53 16.28a.75.75 0 0 1-1.06 0l-7.5-7.5a.75.75 0 0 1 1.06-1.06L12 14.69l6.97-6.97a.75.75 0 1 1 1.06 1.06l-7.5 7.5Z"
                                        clip-rule="evenodd" />
                                </svg>
                            </p>
                        </div>

                    </div>

                    <!-- Hidden Details Section -->
                    <div id="detail-<?php echo $row['acc_id']; ?>"
                        class="accordion-content hidden w-full px-5 py-4 bg-gray-50 border-t border-gray-100 text-sm text-gray-700">
                        <!-- Accommodation Details -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="flex flex-col gap-2">
                                <p><span class="font-semibold text-gray-900">Email:</span> <?php echo ($row['gmail']); ?>
                                </p>
                                <p><span class="font-semibold text-gray-900">Capacity (guests/night):</span>
                                    <?php echo ($row['capacity']); ?></p>
                                <p><span class="font-semibold text-gray-900">Zone:</span> <?php echo ($row['zone_name']); ?>
                                </p>
                                <p><span class="font-semibold text-gray-900">Price:</span>
                                    ¥<?php echo number_format($row['price'], 2); ?></p>
                            </div>
                            <div class="flex flex-col gap-2">
                                <p><span class="font-semibold text-gray-900">Bank:</span>
                                    <?php echo ($row['bank_account']); ?></p>
                                <p><span class="font-semibold text-gray-900">Account No.:</span>
                                    <?php echo ($row['account_number']); ?></p>
                                <p><span class="font-semibold text-gray-900">Account Name:</span>
                                    <?php echo ($row['account_name']); ?></p>

                                <div class="mt-2 flex items-center gap-2">
                                    <span class="font-semibold text-gray-900">GPS:</span>
                                    <?php
                                    $lat = $row['lat'];
                                    $lng = $row['lng'];
                                    $maps_url = "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}&travelmode=walking&dir_action=navigate";
                                    ?>
                                    <?php if ($lat !== null && $lng !== null): ?>
                                    <a href="<?= $maps_url ?>" target="_blank"
                                        class="inline-flex items-center gap-1 bg-blue-100 text-blue-700 px-3 py-1 rounded-full hover:bg-blue-200 transition font-medium">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="1.5" stroke="currentColor" class="size-4">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                                        </svg>
                                        Open Map
                                    </a>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Edit and Delete Buttons -->
                        <div class="mt-4 pt-3 border-t border-gray-200 flex flex-row items-center justify-end gap-4">
                            <a class="flex items-center gap-1 text-yellow-600 hover:text-yellow-700 cursor-pointer font-medium"
                                onclick='openEditModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES); ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor" class="size-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                                Edit
                            </a>
                            <a class="flex items-center gap-1 text-red-600 hover:text-red-700 cursor-pointer font-medium"
                                onclick='openDeleteModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES); ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor" class="size-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                                Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg" style="max-height:90vh; display:flex; flex-direction:column; overflow:hidden;">
        <form action="index.php?controller=accommodation&action=newAccommodation" method="post"
            class="flex flex-col items-center justify-center" style="min-height:0; max-height:90vh;">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl " style="flex-shrink:0;">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Add Accommodation
                </p>
            </div>
            <div class="w-full px-8 py-4" style="overflow-y:auto; flex:1 1 auto; min-height:0;">
                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Accommodation Name</p>
                <input type="text" name="name" required maxlength="150" class="rounded-full px-6 h-12 w-full bg-white text-black"
                    placeholder="Name">


                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Zone</p>
                <select name="zone_id" required class="rounded-full px-6 h-12 w-full bg-white text-black">
                    <option value="" disabled selected>Select Zone</option>
                    <?php foreach ($zone_rows as $z): ?>
                        <option value="<?php echo $z['id']; ?>"><?php echo $z['name']; ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Price (¥ / night)</p>
                        <input type="number" name="price" required min="0" step="0.01" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="0.00">
                    </div>
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Capacity (guests/night)</p>
                        <input type="number" name="capacity" required min="0" step="1" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="0">
                    </div>
                </div>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Email</p>
                <input type="email" name="gmail" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Email">

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Phone</p>
                <input type="text" name="phone" maxlength="20" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="+81-00-0000-0000">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Latitude</p>
                        <input type="number" name="lat" min="-90" max="90" step="0.0000001" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="35.1724000">
                    </div>
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Longitude</p>
                        <input type="number" name="lng" min="-180" max="180" step="0.0000001" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="136.9083000">
                    </div>
                </div>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Bank</p>
                <select name="bank_account" class="rounded-full px-6 h-12 w-full bg-white text-black">
                    <option value="">-</option>
                    <option value="MUFG Bank">MUFG Bank</option><option value="SMBC">SMBC</option><option value="Mizuho Bank">Mizuho Bank</option><option value="Resona Bank">Resona Bank</option><option value="Japan Post Bank">Japan Post Bank</option><option value="Rakuten Bank">Rakuten Bank</option><option value="Other">Other</option>
                </select>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Account Number</p>
                <input type="text" name="account_number" maxlength="50" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Account Number">

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Account Name</p>
                <input type="text" name="account_name" maxlength="150" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Account Name">

            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2" style="flex-shrink:0;">
                <button type="button" onclick="closeAddModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Add" name="submitButton"
                    class="bg-blue-600 px-3 h-16 w-32 rounded-2xl text-2xl text-white cursor-pointer" />
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg" style="max-height:90vh; display:flex; flex-direction:column; overflow:hidden;">
        <form action="index.php?controller=accommodation&action=editAccommodation" method="post"
            class="flex flex-col items-center justify-center" style="min-height:0; max-height:90vh;">
            <input type="hidden" name="id" id="editId">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl " style="flex-shrink:0;">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Edit Accommodation
                </p>
            </div>
            <div class="w-full px-8 py-4" style="overflow-y:auto; flex:1 1 auto; min-height:0;">
                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Accommodation Name</p>
                <input type="text" name="name" id="editName" required
                    class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Name">


                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Zone</p>
                <select name="zone_id" id="editZone" required class="rounded-full px-6 h-12 w-full bg-white text-black">
                    <option value="" disabled selected>Select Zone</option>
                    <?php foreach ($zone_rows as $z): ?>
                        <option value="<?php echo $z['id']; ?>"><?php echo $z['name']; ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Price (¥ / night)</p>
                        <input type="number" name="price" id="editPrice" required min="0" step="0.01" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="0.00">
                    </div>
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Capacity (guests/night)</p>
                        <input type="number" name="capacity" id="editCapacity" required min="0" step="1" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="0">
                    </div>
                </div>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Email</p>
                <input type="email" name="gmail" id="editGmail" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Email">

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Phone</p>
                <input type="text" name="phone" id="editPhone" maxlength="20" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="+81-00-0000-0000">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Latitude</p>
                        <input type="number" name="lat" id="editLat" min="-90" max="90" step="0.0000001" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="35.1724000">
                    </div>
                    <div>
                        <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Longitude</p>
                        <input type="number" name="lng" id="editLng" min="-180" max="180" step="0.0000001" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="136.9083000">
                    </div>
                </div>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Bank</p>
                <select name="bank_account" id="editBank" class="rounded-full px-6 h-12 w-full bg-white text-black">
                    <option value="">-</option>
                    <option value="MUFG Bank">MUFG Bank</option><option value="SMBC">SMBC</option><option value="Mizuho Bank">Mizuho Bank</option><option value="Resona Bank">Resona Bank</option><option value="Japan Post Bank">Japan Post Bank</option><option value="Rakuten Bank">Rakuten Bank</option><option value="Other">Other</option>
                </select>

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Account Number</p>
                <input type="text" name="account_number" id="editAccNo" maxlength="50" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Account Number">

                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Account Name</p>
                <input type="text" name="account_name" id="editAccName" maxlength="150" class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Account Name">

            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2" style="flex-shrink:0;">
                <button type="button" onclick="closeEditModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Edit" name="submitButton"
                    class="bg-blue-600 px-3 h-16 w-32 rounded-2xl text-2xl text-white cursor-pointer" />
            </div>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg" style="max-height:90vh; display:flex; flex-direction:column; overflow:hidden;">
        <form action="index.php?controller=accommodation&action=deleteAccommodation" method="post"
            class="flex flex-col items-center justify-center" style="min-height:0; max-height:90vh;">
            <input type="hidden" name="id" id="deleteId">
            <div class="bg-red-500 w-full h-20 rounded-t-2xl " style="flex-shrink:0;">
                <p class="flex flex-row p-4 items-center justify-center  text-3xl text-white">
                    Delete
                </p>
            </div>
            <div class="w-full px-8 py-4" style="overflow-y:auto; flex:1 1 auto; min-height:0;">
                <p class="text-2xl ">
                    Are you sure you want to delete this accommodation?
                </p>
                <p class="flex flex-row px-4 py-2 items-center justify-start w-full">Accommodation Name</p>
                <input type="text" name="name" id="deleteName" readonly
                    class="rounded-full px-6 h-12 w-full bg-white text-black" placeholder="Name">

                <!-- Details of the accommodation to be deleted -->
                <div class="mt-4 rounded-xl bg-white border border-gray-200 p-4 text-sm text-gray-700 flex flex-col gap-1">
                    <p><span class="font-semibold text-gray-900">ID:</span> <span id="deleteInfoId"></span></p>
                    <p><span class="font-semibold text-gray-900">Zone:</span> <span id="deleteInfoZone"></span></p>
                    <p><span class="font-semibold text-gray-900">Phone:</span> <span id="deleteInfoPhone"></span></p>
                    <p><span class="font-semibold text-gray-900">Email:</span> <span id="deleteInfoGmail"></span></p>
                    <p><span class="font-semibold text-gray-900">Capacity (guests/night):</span> <span id="deleteInfoCapacity"></span></p>
                    <p><span class="font-semibold text-gray-900">Price:</span> <span id="deleteInfoPrice"></span></p>
                    <p><span class="font-semibold text-gray-900">Bank:</span> <span id="deleteInfoBank"></span></p>
                </div>

                <p class="mt-4 text-sm text-red-600">
                    This action cannot be undone. You cannot delete this accommodation if it is being used in the booking system.
                </p>
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2" style="flex-shrink:0;">
                <button type="button" onclick="closeDeleteModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Confirm !" name="submitButton"
                    class="bg-red-500 px-3 h-16 w-32 rounded-2xl text-2xl text-white cursor-pointer" />
            </div>
        </form>
    </div>
</div>

<script>
    // Accordion functionality
    function toggleAccordion(targetId) {
        const allContents = document.querySelectorAll('.accordion-content');
        allContents.forEach(content => {
            if (content.id !== targetId) {
                content.classList.add('hidden');
            }
        });
        const targetContent = document.getElementById(targetId);
        if (targetContent) {
            targetContent.classList.toggle('hidden');
        }
    }

    // Add Modal
    function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
    function closeAddModal() { document.getElementById('addModal').classList.add('hidden'); }

    // Edit Modal (Receives the accommodation row and fills in the form)
    function openEditModal(row) {
        document.getElementById('editId').value = row.acc_id;
        document.getElementById('editName').value = row.acc_name ?? '';
        document.getElementById('editZone').value = row.zone_id ?? '';
        document.getElementById('editPrice').value = row.price ?? '';
        document.getElementById('editCapacity').value = row.capacity ?? '';
        document.getElementById('editGmail').value = row.gmail ?? '';
        document.getElementById('editPhone').value = row.phone ?? '';
        document.getElementById('editLat').value = row.lat ?? '';
        document.getElementById('editLng').value = row.lng ?? '';
        document.getElementById('editBank').value = row.bank_account ?? '';
        document.getElementById('editAccNo').value = row.account_number ?? '';
        document.getElementById('editAccName').value = row.account_name ?? '';
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

    // Delete Modal (Receives the full row to display the accommodation details)
    function openDeleteModal(row) {
        const setText = (id, v) => { document.getElementById(id).textContent = (v === null || v === undefined || v === '') ? '-' : v; };
        document.getElementById('deleteId').value = row.acc_id;
        document.getElementById('deleteName').value = row.acc_name ?? '';
        setText('deleteInfoId', row.acc_id);
        setText('deleteInfoZone', row.zone_name);
        setText('deleteInfoPhone', row.phone);
        setText('deleteInfoGmail', row.gmail);
        setText('deleteInfoCapacity', row.capacity);
        setText('deleteInfoPrice', '¥' + Number(row.price).toLocaleString('en-US', { minimumFractionDigits: 2 }));
        setText('deleteInfoBank', [row.bank_account, row.account_number, row.account_name].filter(Boolean).join(' / '));
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }
</script>
