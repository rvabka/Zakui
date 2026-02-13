<script setup>
import { ref, reactive, onMounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import FlashcardCard from "@/Components/FlashcardCard.vue";
import FlashcardEditorModal from "@/Components/FlashcardEditorModal.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import { useToast } from "vue-toastification";
import {
    Brain,
    Clock,
    Search,
    Trophy,
    Star,
    Play,
    ChevronDown,
    FileText,
    Plus,
    Folder,
    Trash2,
} from "lucide-vue-next";

const props = defineProps({
    groupedFlashcards: Array,
    pagination: Object,
    stats: Object,
    filters: Object,
    folders: Array,
    currentFolder: Object,
});

const toast = useToast();
const searchQuery = ref(props.filters?.search || "");
const showDueOnly = ref(props.filters?.due || false);
const expandedGroups = reactive({});

// Editor modal state
const showEditorModal = ref(false);
const editingFlashcard = ref(null);
const editorUploadId = ref(null);

// Delete modal state
const showDeleteModal = ref(false);
const deletingFlashcard = ref(null);

// Bulk delete state
const showBulkDeleteModal = ref(false);
const bulkDeleteUploadId = ref(null);
const isDeletingAll = ref(false);

// Inicjalizuj expanded state dla każdej grupy
onMounted(() => {
    props.groupedFlashcards?.forEach((group) => {
        if (!(group.upload.id in expandedGroups)) {
            expandedGroups[group.upload.id] = false;
        }
    });
});

const toggleGroup = (id) => (expandedGroups[id] = !expandedGroups[id]);
const isGroupExpanded = (id) => expandedGroups[id] === true;

const applyFilters = () => {
    const params = new URLSearchParams();
    if (searchQuery.value) params.set("search", searchQuery.value);
    if (showDueOnly.value) params.set("due", "1");
    if (props.filters?.folder) params.set("folder", props.filters.folder);
    router.get(`/flashcards?${params.toString()}`, {}, { preserveState: true });
};

const startReview = () => router.visit("/flashcards/review");
const startReviewForUpload = (id) =>
    router.visit(`/flashcards/review?upload=${id}`);

// CRUD Operations
const openCreateModal = (uploadId) => {
    editingFlashcard.value = null;
    editorUploadId.value = uploadId;
    showEditorModal.value = true;
};

const openEditModal = (flashcard) => {
    editingFlashcard.value = flashcard;
    editorUploadId.value = flashcard.upload_id;
    showEditorModal.value = true;
};

const handleFlashcardClick = (flashcard) => {
    router.visit(`/flashcards/${flashcard.id}`);
};

const handleSaveFlashcard = async (flashcardData) => {
    try {
        const isEditing = !!editingFlashcard.value;
        const url = isEditing
            ? `/flashcards/${editingFlashcard.value.id}`
            : "/flashcards";
        const method = isEditing ? "PUT" : "POST";

        const payload = {
            ...flashcardData,
            upload_id: editorUploadId.value,
        };

        const response = await fetch(url, {
            method,
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document
                    .querySelector('meta[name="csrf-token"]')
                    .getAttribute("content"),
                Accept: "application/json",
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.message || "Wystąpił błąd");
        }

        toast.success(
            isEditing
                ? "Fiszka została zaktualizowana"
                : "Fiszka została dodana",
        );
        showEditorModal.value = false;
        router.reload();
    } catch (error) {
        toast.error(error.message || "Wystąpił błąd podczas zapisywania");
    }
};

const confirmDelete = (flashcard) => {
    deletingFlashcard.value = flashcard;
    showDeleteModal.value = true;
};

const handleDeleteFlashcard = async () => {
    if (!deletingFlashcard.value) return;

    try {
        const response = await fetch(
            `/flashcards/${deletingFlashcard.value.id}`,
            {
                method: "DELETE",
                headers: {
                    "X-CSRF-TOKEN": document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute("content"),
                    Accept: "application/json",
                },
            },
        );

        if (!response.ok) {
            throw new Error("Wystąpił błąd podczas usuwania");
        }

        toast.success("Fiszka została usunięta");
        showDeleteModal.value = false;
        deletingFlashcard.value = null;
        router.reload();
    } catch (error) {
        toast.error(error.message || "Wystąpił błąd podczas usuwania");
    }
};

// Bulk delete functions
const confirmBulkDelete = (uploadId) => {
    bulkDeleteUploadId.value = uploadId;
    showBulkDeleteModal.value = true;
};

const deleteAllFlashcards = async () => {
    if (!bulkDeleteUploadId.value) return;
    isDeletingAll.value = true;

    try {
        const response = await fetch(
            `/uploads/${bulkDeleteUploadId.value}/flashcards`,
            {
                method: "DELETE",
                headers: {
                    "X-CSRF-TOKEN": document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute("content"),
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );

        if (response.ok) {
            const data = await response.json();
            toast.success(data.message || "Wszystkie fiszki usunięte");
            router.reload();
        } else {
            toast.error("Błąd usuwania fiszek");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeletingAll.value = false;
        showBulkDeleteModal.value = false;
        bulkDeleteUploadId.value = null;
    }
};
</script>

<template>
    <Head title="Fiszki" />

    <DashboardLayout>
        <div class="space-y-6">
            <!-- Header z inline stats -->
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white mb-2"
                    >
                        Fiszki
                    </h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center"
                            >
                                <Brain
                                    :size="16"
                                    class="text-purple-600 dark:text-purple-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats.total }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >wszystkich</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/30 flex items-center justify-center"
                            >
                                <Clock
                                    :size="16"
                                    class="text-orange-600 dark:text-orange-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-orange-600 dark:text-orange-400"
                                    >{{ stats.due_today }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >do powtórki</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-green-50 dark:bg-green-900/30 flex items-center justify-center"
                            >
                                <Trophy
                                    :size="16"
                                    class="text-green-600 dark:text-green-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-green-600 dark:text-green-400"
                                    >{{ stats.mastered }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >opanowanych</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center"
                            >
                                <Star
                                    :size="16"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-blue-600 dark:text-blue-400"
                                    >{{ stats.new }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >nowych</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Search -->
                    <div class="relative">
                        <Search
                            :size="18"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500"
                        />
                        <input
                            v-model="searchQuery"
                            @input="applyFilters"
                            type="text"
                            placeholder="Szukaj..."
                            class="w-56 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-2.5 pl-10 pr-4 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-purple-500 dark:focus:border-purple-400 focus:outline-none transition-colors"
                        />
                    </div>
                    <AddMaterialButton class="mb-0" variant="sidebar" />
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    @click="
                        showDueOnly = !showDueOnly;
                        applyFilters();
                    "
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        showDueOnly
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    <Clock :size="14" class="inline mr-1" />
                    Do powtórki
                </button>

                <!-- Separator -->
                <div
                    v-if="folders && folders.length > 0"
                    class="h-6 w-px bg-gray-300 dark:bg-gray-600 mx-2"
                ></div>

                <!-- Folder Filters -->
                <template v-if="folders && folders.length > 0">
                    <button
                        @click="router.get('/flashcards')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            !currentFolder
                                ? 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-purple-300 dark:hover:border-purple-600',
                        ]"
                    >
                        <Folder :size="14" />
                        Wszystkie
                    </button>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="router.get(`/flashcards?folder=${folder.id}`)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            currentFolder?.id === folder.id
                                ? 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-purple-300 dark:hover:border-purple-600',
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

            <!-- Groups -->
            <div
                v-if="groupedFlashcards && groupedFlashcards.length > 0"
                class="space-y-4"
            >
                <div
                    v-for="group in groupedFlashcards"
                    :key="group.upload.id"
                    class="bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 overflow-hidden"
                >
                    <button
                        @click="toggleGroup(group.upload.id)"
                        class="w-full flex items-center justify-between p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                    >
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div
                                class="rounded-full bg-purple-50 dark:bg-purple-900/30 p-2.5 flex-shrink-0"
                            >
                                <FileText
                                    :size="20"
                                    class="text-purple-600 dark:text-purple-400"
                                />
                            </div>
                            <div class="flex-1 min-w-0 text-left">
                                <h3
                                    class="font-medium text-gray-900 dark:text-white truncate"
                                >
                                    {{
                                        group.upload.ai_title ||
                                        group.upload.original_name
                                    }}
                                </h3>
                                <p
                                    class="text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ group.flashcards.length }} fiszek
                                    <span
                                        v-if="group.dueCount > 0"
                                        class="text-orange-600 dark:text-orange-400 font-medium"
                                        >· {{ group.dueCount }} do
                                        powtórki</span
                                    >
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button
                                @click.stop="
                                    startReviewForUpload(group.upload.id)
                                "
                                class="px-4 py-2 rounded-lg bg-purple-600 text-white text-sm font-medium hover:bg-purple-700 transition-colors"
                            >
                                <Play :size="14" class="inline mr-1" />
                                Ucz się
                            </button>
                            <button
                                @click.stop="confirmBulkDelete(group.upload.id)"
                                class="p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-red-50 dark:hover:bg-red-900/30 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                title="Usuń wszystkie fiszki"
                            >
                                <Trash2 :size="16" />
                            </button>
                            <ChevronDown
                                :size="20"
                                :class="[
                                    'text-gray-400 dark:text-gray-500 transition-transform',
                                    isGroupExpanded(group.upload.id)
                                        ? 'rotate-180'
                                        : '',
                                ]"
                            />
                        </div>
                    </button>

                    <div
                        v-if="isGroupExpanded(group.upload.id)"
                        class="border-t border-gray-200 dark:border-gray-700 p-4"
                    >
                        <!-- Przycisk dodawania fiszki -->
                        <div class="mb-4 flex justify-end">
                            <button
                                @click.stop="openCreateModal(group.upload.id)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 text-sm font-medium hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors"
                            >
                                <Plus :size="16" />
                                Dodaj fiszkę
                            </button>
                        </div>
                        <div class="grid gap-2 grid-cols-1 sm:grid-cols-2">
                            <FlashcardCard
                                v-for="fc in group.flashcards"
                                :key="fc.id"
                                :flashcard="fc"
                                :show-actions="true"
                                @click="handleFlashcardClick"
                                @edit="openEditModal"
                                @delete="confirmDelete"
                            />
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
                        <Brain
                            :size="32"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <h3
                        class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                    >
                        Brak fiszek
                    </h3>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
                    >
                        Prześlij plik aby wygenerować Fiszki
                    </p>
                    <AddMaterialButton />
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="pagination && pagination.last_page > 1"
                class="flex justify-center gap-2"
            >
                <template v-for="link in pagination.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'px-4 py-2 rounded-lg text-sm font-medium transition-colors',
                            link.active
                                ? 'bg-purple-600 text-white'
                                : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800',
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        :class="[
                            'px-4 py-2 rounded-lg text-sm font-medium',
                            link.active
                                ? 'bg-purple-600 text-white'
                                : 'text-gray-300 dark:text-gray-600 cursor-not-allowed',
                        ]"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>

        <!-- Editor Modal -->
        <FlashcardEditorModal
            :show="showEditorModal"
            :flashcard="editingFlashcard"
            @close="showEditorModal = false"
            @save="handleSaveFlashcard"
        />

        <!-- Delete Confirmation Modal -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń fiszkę"
            message="Czy na pewno chcesz usunąć tę fiszkę? Ta operacja jest nieodwracalna."
            @close="showDeleteModal = false"
            @confirm="handleDeleteFlashcard"
        />

        <!-- Bulk Delete Modal -->
        <DeleteConfirmModal
            :show="showBulkDeleteModal"
            :is-deleting="isDeletingAll"
            title="Usuń wszystkie fiszki"
            message="Czy na pewno chcesz usunąć wszystkie fiszki z tego materiału? Tej akcji nie można cofnąć."
            @close="showBulkDeleteModal = false"
            @confirm="deleteAllFlashcards"
        />
    </DashboardLayout>
</template>
