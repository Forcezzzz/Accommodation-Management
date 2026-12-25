
<style>
  .sport-chevron { transition: transform .2s ease; }
  details[open] > summary .sport-chevron { transform: rotate(180deg); }
</style>

<div class="flex flex-col  gap-3 items-center justify-center ">
 
    <div class="flex flex-col w-full max-w-[600px] rounded-2xl bg-white items-center justify-center">
        <div class="w-full text-white h-20 bg-blue-600 px-5 rounded-t-2xl flex flex-row items-center justify-between">
            <h1 class="w-1/4 text font-bold text-4xl">SportCategory</h1>
            <form action="index.php" method="get" class="w-2/4 gap-2 h-full flex items-center justify-center">
                <input type="hidden" name="controller" value="sportCategory">
                <input type="hidden" name="action" value="search">
                <input type="text" name="name" value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>"
                    class="rounded-full px-5 h-2/3 w-full bg-white text-black" placeholder="Search sport / category">
                <div class="flex flex-row h-2/3 px-3 justify-center items-center rounded-full bg-blue-400">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>

                    <input type="submit" value=" search" class="text-2xl cursor-pointer ">

                </div>
            </form>
        </div>

    <div class="p-4 w-full  mx-auto space-y-3">
        <?php foreach ($sports as $sport): ?>
          <details class="group bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
            <summary class="flex items-center gap-4 p-4 cursor-pointer list-none hover:bg-gray-50">
              <img src="image/<?php echo strtolower($sport['image_path']); ?>.png"
                alt="<?php echo $sport['image_path']; ?>"
                class="w-10 h-10 object-contain">
              <div class="flex-1 flex flex-row items-center justify-between">
                <h3 class="text-xl font-semibold"><?= htmlspecialchars($sport['name']) ?></h3>
                <div class="flex flex-row gap-2 w-1/4  h-full items-center justify-end ">
                    <a onclick='event.preventDefault(); event.stopPropagation(); openAddCategoryModal(<?= (int)$sport["id"] ?>, <?= htmlspecialchars(json_encode($sport["name"]), ENT_QUOTES) ?>)'
                       class="flex flex-row gap-2 bg-blue-500 px-3 h-10 w-20 text-white rounded-full cursor-pointer items-center justify-center text-lg">
                        <p>+ Add</p>
                    </a>
            </div>
              </div>
              <!-- Expand/collapse arrow -->
              <svg class="sport-chevron w-5 h-5 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
              </svg>
            </summary>

            <div class="border-t border-gray-200 bg-gray-50 p-4">
              <?php if (empty($sport['categories'])): ?>
                <p class="text-gray-400 text-sm">No categories available yet.</p>
              <?php else: ?>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <?php foreach ($sport['categories'] as $cat): ?>
                    
                    <li class="px-3 py-2 rounded-lg bg-white border border-gray-200 text-gray-700 py-3 flex flex-row items-center justify-between">
                        <span><?= htmlspecialchars(ucwords(str_replace('_', ' ', $cat['name']))) ?></span>

                        <div class="flex flex-row items-center gap-3">
                            <a class="text-yellow-700 cursor-pointer"
                               onclick='openEditCategoryModal(<?= (int)$cat["id"] ?>, <?= htmlspecialchars(json_encode($cat["name"]), ENT_QUOTES) ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </a>
                            <a class="text-red-700 cursor-pointer"
                                onclick='openDeleteCategoryModal(<?= (int)$cat["id"] ?>, <?= htmlspecialchars(json_encode($cat["name"]), ENT_QUOTES) ?>, <?= (int)$cat["stage_count"] ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </a>
                        </div>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
    </div>

</div>

<div id="editCategoryModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sportCategory&action=editCategory" method="post"
              class="flex flex-col items-center justify-center">
              <input type="hidden" name="id" id="editCategoryId">
            <div class="bg-blue-600 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Edit Category Name
                </p>
            </div>
            <div class="w-full p-6">
                <p class="flex flex-row p-4 items-center justify-start w-full">Category Name</p>
                    <input type="text" name="name" id="editCategoryName" required
                    class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeEditCategoryModal()"
                        class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Edit" name="submitButton"
                        class="bg-blue-600 px-3 h-12 w-32 rounded-2xl text-2xl text-white"/>
            </div>
        </form>
    </div>

</div>

<div id="deleteModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100  rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sportCategory&action=deleteCategory" method="post"
              class="flex flex-col items-center justify-center">
              <input type="hidden" name="id" id="deleteId">
            <div class="bg-red-500 w-full h-20 rounded-t-2xl ">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Delete
                </p>
            </div>
            <div class="w-full px-6 p-4">
                <p class="text-2xl font-bold">
                    Are you sure you want to delete?
                </p>
                <p class="flex flex-row p-4 items-center justify-start w-full">Category Name</p>
                <input type="text" name="name" id="deleteName" readonly
                class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="Name">
                <p id="deleteWarning" class="hidden mt-3 p-3 rounded-xl bg-red-100 text-black"></p>

            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeDeleteCategoryModal()"
                        class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Confirm!" name="submitButton" 
                        class="bg-red-500 px-3 h-16 w-32 rounded-2xl text-2xl text-white"/>
            </div>
        </form>
    </div>

</div>

<div id="addModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-gray-100 rounded-2xl w-full max-w-lg">
        <form action="index.php?controller=sportCategory&action=newCategory" method="post"
              class="flex flex-col items-center justify-center">
            <input type="hidden" name="sport_id" id="addSportId">

            <div class="bg-blue-600 w-full h-20 rounded-t-2xl">
                <p class="flex flex-row p-4 items-center justify-center font-bold text-4xl text-white">
                    Add Category
                </p>
            </div>
            <div class="w-full p-10">
                <p class="flex flex-row p-4 items-center justify-start w-full">Sport</p>
                <input type="text" id="addSportName" readonly
                       class="rounded-full px-6 h-16 w-full bg-gray-200 text-black">

                <p class="flex flex-row p-4 items-center justify-start w-full">New Category Name</p>
                <input type="text" name="name" id="addCategoryName" required
                       class="rounded-full px-6 h-16 w-full bg-white text-black" placeholder="e.g. single_male">
            </div>
            <div class="bg-gray-200 flex flex-row p-4 w-full rounded-b-2xl items-center justify-end gap-2">
                <button type="button" onclick="closeAddModal()" class="px-3 h-16 rounded-2xl">Cancel</button>
                <input type="submit" value="Add"
                       class="bg-blue-600 px-3 h-16 w-32 rounded-2xl text-2xl text-white"/>
            </div>
        </form>
    </div>
</div>

<script>
function openAddCategoryModal(sportId, sportName) {
  document.getElementById('addSportId').value = sportId;
  document.getElementById('addSportName').value = sportName;
  document.getElementById('addCategoryName').value = '';
  const m = document.getElementById('addModal');
  m.classList.remove('hidden'); m.classList.add('flex');
}
function closeAddModal() {
  const m = document.getElementById('addModal');
  m.classList.add('hidden'); m.classList.remove('flex');
}
function openEditCategoryModal(id, name) {
  document.getElementById('editCategoryId').value = id;
  document.getElementById('editCategoryName').value = name;
  const m = document.getElementById('editCategoryModal');
  m.classList.remove('hidden'); m.classList.add('flex');
}
function closeEditCategoryModal() {
  const m = document.getElementById('editCategoryModal');
  m.classList.add('hidden'); m.classList.remove('flex');
}
function openDeleteCategoryModal(id, name, stageCount) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteName').value = name;

    const warn = document.getElementById('deleteWarning');
    if (stageCount > 0) {
        warn.textContent = 'Deleting this category will also permanently delete all stages under it. This action cannot be undone.';
        warn.classList.remove('hidden');
    } else {
        warn.classList.add('hidden');
    }

    document.getElementById('deleteModal').classList.remove('hidden');
}
function closeDeleteCategoryModal() { document.getElementById('deleteModal').classList.add('hidden'); }
</script>
