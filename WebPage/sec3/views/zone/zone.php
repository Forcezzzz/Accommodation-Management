<div class="w-full  bg-white rounded-3xl flex flex-col justify-between items-center overflow-hidden">

    <div class="w-full h-20 p-4 bg-blue-600 rounded-t-3xl flex flex-row gap-4 text-white items-center ">

        <h1 class="text-4xl font-bold ">ZONE</h1>



        <form action="index.php" method="get" class="w-2/4 gap-2 h-full flex items-center justify-center">
            <input type="hidden" name="controller" value="zone">
            <input type="hidden" name="action" value="search">
            <input type="text" name="name" value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>"
                class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search">

            <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>

                <input type="submit" value=" search" class=" cursor-pointer ">

            </div>

        </form>




        <div class="flex flex-row gap-2 w-1/4  h-full items-center justify-end ">
            <a onclick="openAddModal()"
                class="flex flex-row gap-2 bg-green-500 px-3 h-2/3 w-32 rounded-full cursor-pointer items-center justify-center text-2xl">
                <p>+ Add</p>
            </a>
        </div>

    </div>



    <div class="w-full px-6 py-6 bg-white flex-grow overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-blue-100 text-blue-900 text-center">
                    <th class="py-4 px-6 w-16"></th>
                    <th class="py-4 px-6 font-semibold text-lg">id</th>
                    <th class="py-4 px-6 font-semibold text-lg">name</th>
                    <th class="py-4 px-6 font-semibold text-lg">detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-center">
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $zone): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-6"></td>
                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($zone['id']); ?></td>
                            <td class="py-4 px-6 text-gray-700 text-base font-medium"><?= htmlspecialchars($zone['name']); ?>
                            </td>
                            <td class="py-4 px-6 text-gray-700 text-base"><?= htmlspecialchars($zone['detail']); ?></td>

                            <td class="py-4 px-6 text-center">
                                <div class="flex flex-row items-center justify-center gap-3">

                                    <!-- ปุ่มแก้ไข (Edit) -->
                                    <a class="text-yellow-700 cursor-pointer"
                                        onclick="openEditModal(<?php echo (int) $zone['id']; ?>, '<?php echo htmlspecialchars($zone['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($zone['detail'], ENT_QUOTES); ?>')">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="1.5" stroke="currentColor" class="size-6">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                                    </a>

                                    <!-- ปุ่มลบ (Delete) -->
                                    <a class="text-red-700 cursor-pointer"
                                        onclick="openDeleteModal(<?php echo (int) $zone['id']; ?>, '<?php echo htmlspecialchars($zone['name'], ENT_QUOTES); ?>')">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="1.5" stroke="currentColor" class="size-6">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </a>

                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="py-6 text-gray-500 text-base">No data available</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


    <div class="w-full h-16 p-4 bg-blue-600 rounded-b-3xl text-white ">
    </div>



</div>

<div id="addModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=zone&action=newZone" method="post"
            class="flex flex-col items-center justify-center">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Add Zone
                </p>
            </div>
            <div class="w-full p-10">
                <p class="flex flex-row p-4 items-center justify-start w-full">Name</p>
                <input type="text" name="name" required class="rounded-full px-6 h-16 w-full bg-white text-black"
                    placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Detail</p>
                <input type="text" name="detail" required min="1"
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="detail">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeAddModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Add" name="submitButton"
                    class="bg-blue-600 px-3 h-16 w-32 rounded-full text-2xl text-white" />
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=zone&action=editZone" method="post"
            class="flex flex-col items-center justify-center">
            <input type="hidden" name="id" id="editId">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Edit
                </p>
            </div>
            <div class="w-full p-10">
                <p class="flex flex-row p-4 items-center justify-start w-full">Name</p>
                <input type="text" name="name" id="editName" required
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Detail</p>
                <input type="text" name="detail" id="editDetail" required min="1"
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Detail">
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
        <form action="index.php?controller=zone&action=deleteZone" method="post"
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
                <p class="flex flex-row p-4 items-center justify-start w-full">Name</p>
                <input type="text" name="name" id="deleteName" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">

                <p class="flex flex-row p-4 items-center justify-start w-full">Detail</p>
                <input type="number" name="detail" id="deleteDetail" readonly
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Detail">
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
    function openEditModal(id, name, detail) {
        document.getElementById('editId').value = id;
        document.getElementById('editName').value = name;
        document.getElementById('editDetail').value = detail;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

    function openDeleteModal(id, name, detail) {
        console.log("Hello");
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteName').value = name;
        document.getElementById('deleteDetail').value = detail;
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); }

</script>