<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DragOverlay from "@/Components/DragOverlay.vue";
import UploadToast from "@/Components/UploadToast.vue";
import MaterialIcons from "@/Components/MaterialIcons.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import { useFileUpload } from "@/Composables/useFileUpload";
import {
    Upload,
    Search,
    Plus,
    FileText,
    Image,
    File,
    Loader,
    ArrowUpRight,
    Folder,
    FolderInput,
} from "lucide-vue-next";
import FolderDropdown from "@/Components/FolderDropdown.vue";
import FolderNav from "@/Components/FolderNav.vue";

const props = defineProps({
    uploads: Object,
    stats: Object,
    filters: Object,
    folders: Array,
    currentFolder: Object,
});

const toast = useToast();
const searchQuery = ref(props.filters?.search || "");
const activeContextMenu = ref(null);
const draggedUpload = ref(null);
const dropTargetFolder = ref(null);
const showNewFolderModal = ref(false);
const newFolderName = ref("");
const creatingFolder = ref(false);
const pendingUploadId = ref(null);

// Create folder and optionally assign upload
const createFolderQuick = () => {
    if (!newFolderName.value.trim() || creatingFolder.value) return;
    creatingFolder.value = true;
    router.post(
        "/folders",
        { name: newFolderName.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Folder utworzony!");
                // If we have pending upload, move it after page reloads
                if (pendingUploadId.value) {
                    // New folder will be available after reload
                }
                showNewFolderModal.value = false;
                newFolderName.value = "";
                pendingUploadId.value = null;
                creatingFolder.value = false;
            },
            onError: () => {
                toast.error("Błąd tworzenia folderu");
                creatingFolder.value = false;
            },
        },
    );
};

const openNewFolderModal = (uploadId = null) => {
    pendingUploadId.value = uploadId;
    activeContextMenu.value = null;
    showNewFolderModal.value = true;
};

// Move upload to folder
const moveToFolder = async (uploadId, folderId) => {
    router.post(
        "/folders/move-upload",
        { upload_id: uploadId, folder_id: folderId },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    folderId
                        ? "Materiał przeniesiony do folderu"
                        : "Materiał usunięty z folderu",
                );
                activeContextMenu.value = null;
            },
            onError: () => toast.error("Błąd przenoszenia"),
        },
    );
};

// Drag and drop handlers
const handleDragStart = (e, upload) => {
    draggedUpload.value = upload;
    e.dataTransfer.effectAllowed = "move";
};

const handleFolderDragOver = (e, folderId) => {
    if (draggedUpload.value) {
        e.preventDefault();
        dropTargetFolder.value = folderId;
    }
};

const handleFolderDragLeave = () => {
    dropTargetFolder.value = null;
};

const handleFolderDrop = (e, folderId) => {
    e.preventDefault();
    if (draggedUpload.value) {
        moveToFolder(draggedUpload.value.id, folderId);
        draggedUpload.value = null;
        dropTargetFolder.value = null;
    }
};

const handleDragEnd = () => {
    draggedUpload.value = null;
    dropTargetFolder.value = null;
};

// ==========================================
// 📎 FILE UPLOAD (Composable)
// ==========================================
const {
    isDragging,
    isUploading,
    uploadProgress,
    handlePaste,
    handleDragOver,
    handleDragLeave,
    handleDrop,
    handleFileInput,
    cleanup,
} = useFileUpload();

// ==========================================
// 🔄 AUTO REFRESH POLLING
// ==========================================
const hasProcessing = computed(() => {
    return props.uploads.data.some(
        (upload) =>
            upload.status === "processing" || upload.status === "pending",
    );
});

let pollingInterval = null;
const completedUploads = ref(new Set());

onMounted(() => {
    // Only paste gesture here - drag/drop conflicts with folder drag
    document.addEventListener("paste", handlePaste);

    props.uploads.data.forEach((upload) => {
        if (upload.status === "completed") {
            completedUploads.value.add(upload.id);
        }
    });

    if (hasProcessing.value) {
        pollingInterval = setInterval(() => {
            router.reload({
                only: ["uploads", "stats"],
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    page.props.uploads.data.forEach((upload) => {
                        if (
                            upload.status === "completed" &&
                            !completedUploads.value.has(upload.id)
                        ) {
                            toast.success(
                                `📄 Gotowe: ${upload.ai_title || upload.filename}`,
                                {
                                    timeout: 8000,
                                    onClick: () =>
                                        router.visit(`/uploads/${upload.id}`),
                                },
                            );
                            completedUploads.value.add(upload.id);
                        }
                    });

                    const stillProcessing = page.props.uploads.data.some(
                        (u) =>
                            u.status === "processing" || u.status === "pending",
                    );
                    if (!stillProcessing && pollingInterval) {
                        clearInterval(pollingInterval);
                        pollingInterval = null;
                    }
                },
            });
        }, 5000);
    }
});

onUnmounted(() => {
    document.removeEventListener("paste", handlePaste);
    cleanup();
    if (pollingInterval) clearInterval(pollingInterval);
});

// ==========================================
// 🔍 FILTERS & SEARCH
// ==========================================
const selectedStatus = ref(props.filters?.status || "all");

const filterByStatus = (status) => {
    selectedStatus.value = status;
    router.get(
        "/uploads",
        { status, search: searchQuery.value },
        { preserveState: true },
    );
};

let searchTimeout;
const search = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            "/uploads",
            { search: searchQuery.value, status: selectedStatus.value },
            { preserveState: true },
        );
    }, 500);
};

// ==========================================
// 📅 GRUPOWANIE PO DNIACH
// ==========================================
const groupedUploads = computed(() => {
    const groups = {
        today: { label: "Dziś", items: [] },
        yesterday: { label: "Wczoraj", items: [] },
        thisWeek: { label: "Ten tydzień", items: [] },
        earlier: { label: "Wcześniej", items: [] },
    };

    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    const weekAgo = new Date(today);
    weekAgo.setDate(weekAgo.getDate() - 7);

    props.uploads.data.forEach((upload) => {
        const uploadDate = new Date(upload.created_at);
        const uploadDay = new Date(
            uploadDate.getFullYear(),
            uploadDate.getMonth(),
            uploadDate.getDate(),
        );

        if (uploadDay.getTime() === today.getTime()) {
            groups.today.items.push(upload);
        } else if (uploadDay.getTime() === yesterday.getTime()) {
            groups.yesterday.items.push(upload);
        } else if (uploadDay > weekAgo) {
            groups.thisWeek.items.push(upload);
        } else {
            groups.earlier.items.push(upload);
        }
    });

    return Object.values(groups).filter((g) => g.items.length > 0);
});

// ==========================================
// 🎨 HELPERS
// ==========================================
const getFileIcon = (mimeType) => {
    if (mimeType?.startsWith("image/")) return Image;
    if (mimeType === "application/pdf") return FileText;
    return File;
};

const formatDate = (date) => {
    const now = new Date();
    const uploadDate = new Date(date);
    const diffInSeconds = Math.floor((now - uploadDate) / 1000);

    if (diffInSeconds < 60) return "przed chwilą";
    if (diffInSeconds < 3600)
        return `${Math.floor(diffInSeconds / 60)} min temu`;
    if (diffInSeconds < 86400)
        return `${Math.floor(diffInSeconds / 3600)}h temu`;

    return uploadDate.toLocaleDateString("pl-PL", {
        day: "numeric",
        month: "short",
    });
};
</script>

<template>
    <Head title="Materiały" />

    <DashboardLayout>
        <DragOverlay v-if="isDragging" />
        <UploadToast v-if="isUploading" :progress="uploadProgress" />

        <div class="space-y-6">
            <!-- Header z inline stats -->
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white mb-2"
                    >
                        Materiały
                    </h1>
                    <!-- Inline stats -->
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center"
                            >
                                <Upload
                                    :size="16"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats?.total || 0 }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >plików</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center"
                            >
                                <FileText
                                    :size="16"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats?.completed || 0 }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >gotowych</span
                                >
                            </div>
                        </div>
                        <div
                            v-if="stats?.processing > 0"
                            class="flex items-center gap-2"
                        >
                            <div
                                class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center"
                            >
                                <Loader
                                    :size="16"
                                    class="text-amber-600 dark:text-amber-400 animate-spin"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats.processing }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >w trakcie</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-col lg:flex-row">
                    <!-- Search -->
                    <div class="relative w-full lg:w-auto">
                        <Search
                            :size="18"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500"
                        />
                        <input
                            v-model="searchQuery"
                            @input="search"
                            type="text"
                            placeholder="Szukaj..."
                            class="lg:w-56 w-full rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-2.5 pl-10 pr-4 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 dark:focus:border-indigo-400 focus:outline-none transition-colors"
                        />
                    </div>
                    <AddMaterialButton class="mb-0" variant="sidebar" />
                </div>
            </div>

            <!-- Filters + Folders in one row -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Filters -->
                <button
                    @click="filterByStatus('all')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'all'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    Wszystkie
                </button>
                <button
                    @click="filterByStatus('completed')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'completed'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    Ukończone
                </button>
                <button
                    @click="filterByStatus('processing')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'processing'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    W trakcie
                </button>

                <!-- Separator -->
                <div
                    v-if="folders && folders.length > 0"
                    class="h-6 w-px bg-gray-300 dark:bg-gray-600 mx-2"
                ></div>

                <!-- Folder Filters (drop zones) -->
                <template v-if="folders && folders.length > 0">
                    <button
                        @click="router.get('/uploads')"
                        @dragover="handleFolderDragOver($event, null)"
                        @dragleave="handleFolderDragLeave"
                        @drop="handleFolderDrop($event, null)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            dropTargetFolder === null && draggedUpload
                                ? 'ring-2 ring-indigo-500 bg-indigo-50 dark:bg-indigo-900/30'
                                : '',
                            !currentFolder && !draggedUpload
                                ? 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-indigo-300 dark:hover:border-indigo-600',
                        ]"
                    >
                        <Folder :size="14" />
                        Wszystkie
                    </button>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="router.get(`/uploads?folder=${folder.id}`)"
                        @dragover="handleFolderDragOver($event, folder.id)"
                        @dragleave="handleFolderDragLeave"
                        @drop="handleFolderDrop($event, folder.id)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            dropTargetFolder === folder.id
                                ? 'ring-2 ring-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 scale-105'
                                : '',
                            currentFolder?.id === folder.id && !draggedUpload
                                ? 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-indigo-300 dark:hover:border-indigo-600',
                        ]"
                    >
                        <div
                            class="w-2 h-2 rounded-full"
                            :style="{ backgroundColor: folder.color }"
                        ></div>
                        {{ folder.name }}
                        <span class="text-xs opacity-60">{{
                            folder.uploads_count
                        }}</span>
                    </button>
                </template>
            </div>

            <!-- Drag hint -->
            <div
                v-if="draggedUpload"
                class="bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 rounded-lg px-4 py-2 text-sm text-indigo-700 dark:text-indigo-300"
            >
                🎯 Przeciągnij na folder aby przenieść "{{
                    draggedUpload.ai_title || draggedUpload.filename
                }}"
            </div>

            <!-- Processing banner -->
            <div
                v-if="hasProcessing"
                class="rounded-xl bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 p-4"
            >
                <div class="flex items-center gap-3">
                    <Loader
                        :size="18"
                        class="animate-spin text-indigo-600 dark:text-indigo-400"
                    />
                    <p
                        class="text-sm text-indigo-900 dark:text-indigo-200 font-light"
                    >
                        Przetwarzanie w tle... Strona automatycznie się
                        odświeży.
                    </p>
                </div>
            </div>

            <!-- Uploads grouped by date -->
            <div v-if="groupedUploads.length > 0" class="space-y-8">
                <div v-for="group in groupedUploads" :key="group.label">
                    <h2
                        class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-3"
                    >
                        {{ group.label }}
                    </h2>
                    <div
                        class="grid gap-4 grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3"
                    >
                        <div
                            v-for="upload in group.items"
                            :key="upload.id"
                            draggable="true"
                            @dragstart="handleDragStart($event, upload)"
                            @dragend="handleDragEnd"
                            class="group bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 hover:border-indigo-400 dark:hover:border-indigo-500 transition-all p-4 cursor-grab active:cursor-grabbing relative"
                            :class="{
                                'opacity-50 border-dashed':
                                    draggedUpload?.id === upload.id,
                            }"
                        >
                            <!-- Folder menu button -->
                            <div
                                class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity"
                            >
                                <div class="relative">
                                    <button
                                        @click.stop="
                                            activeContextMenu =
                                                activeContextMenu === upload.id
                                                    ? null
                                                    : upload.id
                                        "
                                        class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                                    >
                                        <FolderInput :size="16" />
                                    </button>
                                    <FolderDropdown
                                        :folders="folders"
                                        :upload-id="upload.id"
                                        :show="activeContextMenu === upload.id"
                                        @close="activeContextMenu = null"
                                        @moved="activeContextMenu = null"
                                    />
                                </div>
                            </div>

                            <Link :href="`/uploads/${upload.id}`" class="block">
                                <!-- File icon + Title -->
                                <div class="flex items-start gap-3 mb-3">
                                    <div
                                        class="rounded-lg bg-indigo-50 dark:bg-indigo-900/30 p-2 flex-shrink-0"
                                    >
                                        <component
                                            :is="getFileIcon(upload.mime_type)"
                                            :size="20"
                                            class="text-indigo-600 dark:text-indigo-400"
                                        />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3
                                            class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors leading-snug w-[90%]"
                                        >
                                            {{
                                                upload.ai_title ||
                                                upload.filename
                                            }}
                                        </h3>
                                    </div>
                                </div>

                                <!-- Status: Processing -->
                                <div
                                    v-if="
                                        upload.status === 'processing' ||
                                        upload.status === 'pending'
                                    "
                                    class="flex items-center gap-2 text-gray-500 dark:text-gray-400 mb-3"
                                >
                                    <Loader :size="14" class="animate-spin" />
                                    <span class="text-xs font-light"
                                        >Przetwarzanie...</span
                                    >
                                </div>

                                <!-- Materials Icons -->
                                <div
                                    v-else-if="upload.status === 'completed'"
                                    class="mb-3"
                                >
                                    <MaterialIcons
                                        :materials="upload.materials"
                                        :show-pending="true"
                                        :has-requested-summary="
                                            upload.has_requested_summary
                                        "
                                        :has-requested-flashcards="
                                            upload.has_requested_flashcards
                                        "
                                        :has-requested-quiz="
                                            upload.has_requested_quiz
                                        "
                                        :has-requested-podcast="
                                            upload.has_requested_podcast
                                        "
                                        :summary-ready="upload.summary_ready"
                                        :flashcards-ready="
                                            upload.flashcards_ready
                                        "
                                        :quiz-ready="upload.quiz_ready"
                                        :podcast-status="upload.podcast_status"
                                    />
                                </div>

                                <!-- Footer -->
                                <div
                                    class="flex items-center justify-between text-xs pt-3 border-t border-gray-100 dark:border-gray-700"
                                >
                                    <span
                                        class="text-gray-400 dark:text-gray-500 font-light"
                                        >{{
                                            formatDate(upload.created_at)
                                        }}</span
                                    >
                                    <span
                                        class="text-indigo-600 dark:text-indigo-400 font-medium group-hover:underline flex items-center gap-1"
                                    >
                                        Otwórz
                                        <ArrowUpRight :size="12" />
                                    </span>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty state -->
            <div
                v-else
                class="rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800/50 p-12"
            >
                <div class="text-center">
                    <div
                        class="mx-auto rounded-full bg-white dark:bg-gray-700 p-4 w-16 h-16 flex items-center justify-center shadow-sm mb-4"
                    >
                        <Upload
                            :size="32"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <h3
                        class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                    >
                        Brak materiałów
                    </h3>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
                    >
                        Dodaj pierwszy plik aby rozpocząć
                    </p>
                    <AddMaterialButton />
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="uploads.links && uploads.links.length > 3"
                class="flex justify-center gap-2"
            >
                <Link
                    v-for="link in uploads.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-4 py-2 rounded-lg text-sm font-medium transition-colors',
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : link.url
                              ? 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'
                              : 'text-gray-300 dark:text-gray-600 cursor-not-allowed',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </DashboardLayout>
</template>
