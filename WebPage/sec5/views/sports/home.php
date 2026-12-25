<div class="flex flex-col  gap-3 items-center justify-center ">

    <div class="flex flex-col w-full max-w-[600px] rounded-2xl bg-white items-center justify-center">
        <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between">
            <h1 class="w-1/4 text font-bold text-4xl">Sports</h1>
            <form action="index.php" method="get" class="w-2/4 gap-2 h-full flex items-center justify-center">
                <input type="hidden" name="controller" value="sport">
                <input type="hidden" name="action" value="search">
                <input type="text" name="name" value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>"
                    class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search sport">
                <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>

                    <input type="submit" value=" search" class="text-2xl cursor-pointer ">

                </div>
            </form>
            <div class="flex flex-row gap-2 w-1/4  h-full items-center justify-end ">
                <a onclick="openAddModal()"
                    class="flex flex-row gap-2 bg-green-500 px-3 h-2/3 w-32 rounded-full cursor-pointer items-center justify-center text-2xl">
                    <p>+ Add</p>
                </a>
            </div>
        </div>
        <?php if (($_GET['error'] ?? '') === 'in_use'): ?>
            <div class="w-full px-4 pt-4">
                <div class="bg-red-100 text-red-700 rounded-xl p-3">
                    ลบไม่ได้ เพราะยังมีข้อมูลอื่นอ้างอิงกีฬานี้อยู่ (เช่น ทีม คำขอ หรือการชำระเงิน) ระบบยังไม่ลบข้อมูลใดๆ
                </div>
            </div>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <div class="flex flex-row items-center justify-between h-14 border-b px-16 w-full ">
                <img src="image/<?php echo strtolower($row['image_path']); ?>.png" alt="<?php echo $row['image_path']; ?>"
                    class="w-10 h-10 object-contain">
                <div class="w-full flex flex-row items-center p-4 justify-between">
                    <p>
                            <?php echo ($row["name"]); ?>
                    </p>
                    <p>
                            <?php echo ("quota: " . $row["people_count_quota"]); ?>
                    </p>
                </div>
                <div class="flex flex-row items-center justify-center gap-3">
                    <a class="text-yellow-700 cursor-pointer" onclick='openEditModal(<?php
                    echo (int) $row["id"]; ?>, <?php echo htmlspecialchars(json_encode($row["name"]), ENT_QUOTES);
                       ?>, <?php echo (int) $row["people_count_quota"]; ?>)'>

                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5}
                            stroke="currentColor" class="size-6">
                            <path strokeLinecap="round" strokeLinejoin="round"
                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                    </a>
                    <a class="text-red-700 cursor-pointer" onclick='openDeleteModal(<?php
                    echo (int) $row["id"]; ?>, <?php echo htmlspecialchars(json_encode($row["name"]), ENT_QUOTES);
                       ?>, <?php echo (int) $row["people_count_quota"]; ?>, <?php echo (int) $row["category_count"]; ?>, <?php echo (int) $row["stage_count"]; ?>)'>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>

                    </a>
                </div>

            </div>
        <?php endforeach; ?>
    </div>
</div>

<div id="addModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sport&action=newSport" method="post"
            class="flex flex-col items-center justify-center">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Add Sport
                </p>
            </div>
            <div class="w-full p-10">
                <p class="flex flex-row p-4 items-center justify-start w-full">Sport Name</p>
                <input type="text" name="name" required class="rounded-full px-6 h-16 w-full bg-white text-black"
                    placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Quota</p>
                <input type="number" name="people_count_quota" required min="1"
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Number of People in Quota">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeAddModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Add" name="submitButton"
                    class="bg-blue-600 px-3 h-16 w-32 rounded-2xl text-2xl text-white" />
            </div>
        </form>
    </div>

</div>

<div id="editModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sport&action=editSport" method="post"
            class="flex flex-col items-center justify-center">
            <input type="hidden" name="id" id="editId">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Edit Sport
                </p>
            </div>
            <div class="w-full p-10">
                <p class="flex flex-row p-4 items-center justify-start w-full">Sport Name</p>
                <input type="text" name="name" id="editName" required
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Quota</p>
                <input type="number" name="people_count_quota" id="editQuota" required min="1"
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Number of People in Quota">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeEditModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Edit" name="submitButton"
                    class="bg-blue-600 px-3 h-16 w-32 rounded-2xl text-2xl text-white" />
            </div>
        </form>
    </div>

</div>

<div id="deleteModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sport&action=deleteSport" method="post"
            class="flex flex-col items-center justify-center">
            <input type="hidden" name="id" id="deleteId">
            <div class="bg-red-500 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Delete
                </p>
            </div>
            <div class="w-full p-10">
                <p class="text-2xl font-bold">
                    Are you sure you want to delete?
                </p>
                
                <p class="flex flex-row p-4 items-center justify-start w-full">Sport Name</p>
                <input type="text" name="name" id="deleteName" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Quota</p>
                <input type="number" name="people_count_quota" id="deleteQuota" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Number of People in Quota">
                <div id="deleteWarning" class="hidden mt-4 bg-red-100 text-black rounded-xl p-3">
                    <p id="deleteWarningText" class="text-lg mt-1"></p>
                </div>
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeDeleteModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Confirm ! " name="submitButton"
                    class="bg-red-500 px-3 h-16 w-32 rounded-2xl text-2xl text-white" />
            </div>
        </form>
    </div>

</div>

<script>
    function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
    function closeAddModal() { document.getElementById('addModal').classList.add('hidden'); }
    function openEditModal(id, name, quota) {
        document.getElementById('editId').value = id;
        document.getElementById('editName').value = name;
        document.getElementById('editQuota').value = quota;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

    function openDeleteModal(id, name, quota, categoryCount, stageCount) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteName').value = name;
        document.getElementById('deleteQuota').value = quota;

        // แจ้งจำนวนข้อมูลลูกที่จะถูกลบไปด้วย
        const warning = document.getElementById('deleteWarning');
        if (categoryCount > 0) {
            document.getElementById('deleteWarningText').textContent =
                'If you delete this sport, all of its categories and stages will also be deleted permanently and cannot be recovered';
            warning.classList.remove('hidden');
        } else {
            warning.classList.add('hidden');
        }
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }

</script>