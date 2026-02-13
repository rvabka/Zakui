<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import { Folder, FolderPlus } from "lucide-vue-next";
import Modal from "@/Components/Modal.vue";

const props = defineProps({
    folders: { type: Array, default: () => [] },
    uploadId: { type: Number, required: true },
    show: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "moved"]);

const toast = useToast();
const showNewFolderModal = ref(false);
const newFolderName = ref("");
const creatingFolder = ref(false);

const moveToFolder = (folderId) => {
    router.post(
        "/folders/move-upload",
        { upload_id: props.uploadId, folder_id: folderId },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    folderId
                        ? "Materiał przeniesiony do folderu"
                        : "Materiał usunięty z folderu",
                );
                emit("close");
                emit("moved");
            },
            onError: () => toast.error("Błąd przenoszenia"),
        },
    );
};

const createFolder = () => {
    if (!newFolderName.value.trim() || creatingFolder.value) return;
    creatingFolder.value = true;
    router.post(
        "/folders",
        { name: newFolderName.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Folder utworzony!");
                showNewFolderModal.value = false;
                newFolderName.value = "";
                creatingFolder.value = false;
            },
            onError: () => {
                toast.error("Błąd tworzenia folderu");
                creatingFolder.value = false;
            },
        },
    );
};

const openNewFolderModal = () => {
    emit("close");
    showNewFolderModal.value = true;
};
</script>

<template>
    <!-- Dropdown menu -->
    <div
        v-if="show"
        class="absolute right-0 top-8 z-20 bg-white dark:lg:bg-gray-800 rounded-lg shadow-lg border py-1 min-w-[160px]"
    >
        <button
            @click="moveToFolder(null)"
            class="w-full text-left px-3 py-2 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-2"
        >
            <Folder :size="14" class="text-gray-400" /> Bez folderu
        </button>
        <button
            v-for="folder in folders"
            :key="folder.id"
            @click="moveToFolder(folder.id)"
            class="w-full text-left px-3 py-2 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center gap-2"
        >
            <div
                class="w-2 h-2 rounded-full"
                :style="{ backgroundColor: folder.color }"
            ></div>
            {{ folder.name }}
        </button>
        <div class="border-t my-1"></div>
        <button
            @click="openNewFolderModal"
            class="w-full text-left px-3 py-2 text-sm hover:bg-indigo-50 dark:hover:bg-gray-700 text-indigo-600 dark:text-indigo-400 flex items-center gap-2"
        >
            <FolderPlus :size="14" /> Nowy folder
        </button>
    </div>

    <!-- New Folder Modal -->
    <Modal
        :show="showNewFolderModal"
        @close="showNewFolderModal = false"
        max-width="sm"
    >
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                Nowy folder
            </h3>
            <input
                v-model="newFolderName"
                @keyup.enter="createFolder"
                type="text"
                placeholder="Nazwa folderu..."
                class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-indigo-500 focus:ring-0 text-sm"
                autofocus
            />
            <div class="flex justify-end gap-3 mt-4">
                <button
                    @click="showNewFolderModal = false"
                    class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg"
                >
                    Anuluj
                </button>
                <button
                    @click="createFolder"
                    :disabled="!newFolderName.trim() || creatingFolder"
                    class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50"
                >
                    {{ creatingFolder ? "Tworzenie..." : "Utwórz" }}
                </button>
            </div>
        </div>
    </Modal>
</template>
