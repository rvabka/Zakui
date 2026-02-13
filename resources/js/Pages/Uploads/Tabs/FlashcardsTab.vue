<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import {
    Brain,
    Clock,
    Trophy,
    Play,
    ArrowLeft,
    Star,
    Target,
    Calendar,
    FileText,
    Plus,
    RefreshCw,
    Loader2,
    Trash2,
    X,
    AlertCircle,
} from "lucide-vue-next";
import FlashcardReviewGame from "@/Components/FlashcardReviewGame.vue";
import FlashcardCard from "@/Components/FlashcardCard.vue";
import FlashcardEditorModal from "@/Components/FlashcardEditorModal.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";

const props = defineProps({
    upload: Object,
    flashcards: Array,
    flashcardsStats: Object,
    generationStatus: Object,
});

const toast = useToast();

// Mode: 'list', 'study', or 'detail'
const mode = ref("list");
const selectedCard = ref(null);
const isFlipped = ref(false);

// Editor modal state
const showEditorModal = ref(false);
const editingFlashcard = ref(null);
const isSaving = ref(false);

// Delete modal state
const showDeleteModal = ref(false);
const deletingFlashcard = ref(null);
const isDeleting = ref(false);

// Bulk delete state
const showBulkDeleteModal = ref(false);
const isDeletingAll = ref(false);

// Generate state
const isGenerating = ref(false);
const showGenerateModal = ref(false);
const flashcardCount = ref(15);
const isCancelling = ref(false);

const openGenerateModal = () => {
    flashcardCount.value = 15;
    showGenerateModal.value = true;
};

const generateFlashcards = async () => {
    if (isGenerating.value) return;
    isGenerating.value = true;
    showGenerateModal.value = false;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            `/uploads/${props.upload.id}/flashcards/generate`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ count: flashcardCount.value }),
            },
        );

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            if (response.ok) {
                toast.success("Generowanie fiszek rozpoczęte!");
                router.reload();
            } else {
                toast.error("Błąd generowania fiszek");
            }
            return;
        }

        const data = await response.json();

        if (data.success || response.ok) {
            toast.success(data.message || "Generowanie fiszek rozpoczęte!");
            router.reload();
        } else {
            toast.error(data.message || "Błąd generowania fiszek");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
        console.error(e);
    } finally {
        isGenerating.value = false;
    }
};

// Cancel generation
const cancelGeneration = async () => {
    if (isCancelling.value) return;
    isCancelling.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            `/uploads/${props.upload.id}/cancel-generation`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ type: "flashcards" }),
            },
        );

        const contentType = response.headers.get("content-type");
        if (contentType && contentType.includes("application/json")) {
            const data = await response.json();
            if (data.success) {
                toast.success("Generowanie anulowane");
                router.reload();
            } else {
                toast.error(data.message || "Błąd anulowania");
            }
        } else if (response.ok) {
            toast.success("Generowanie anulowane");
            router.reload();
        } else {
            toast.error("Błąd anulowania");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
        console.error(e);
    } finally {
        isCancelling.value = false;
    }
};

// Check if generation seems stuck (processing for more than 3 minutes)
const isGenerationStuck = computed(() => {
    if (!props.generationStatus?.flashcards?.processing) return false;
    if (!props.generationStatus?.flashcards?.started_at) return false;

    const startedAt = new Date(props.generationStatus.flashcards.started_at);
    const now = new Date();
    const diffMinutes = (now - startedAt) / 1000 / 60;

    return diffMinutes > 3;
});

const stats = computed(() => {
    if (props.flashcardsStats) return props.flashcardsStats;
    const list = props.flashcards || [];
    return {
        total: list.length,
        due_today: list.filter((f) => f.is_due).length,
        mastered: list.filter((f) => f.repetitions >= 5).length,
        new: list.filter((f) => f.repetitions === 0).length,
    };
});

// Filter due cards for study
const dueCards = computed(() =>
    (props.flashcards || []).filter((f) => f.is_due),
);
const allCards = computed(() => props.flashcards || []);

const startStudy = () => {
    mode.value = "study";
};

const exitStudy = () => {
    mode.value = "list";
    router.reload({ only: ["flashcards", "flashcardsStats"] });
};

const viewCard = (card) => {
    selectedCard.value = card;
    isFlipped.value = false;
    mode.value = "detail";
};

const exitDetail = () => {
    mode.value = "list";
    selectedCard.value = null;
    isFlipped.value = false;
};

const flipCard = () => (isFlipped.value = !isFlipped.value);

// ==========================================
// CRUD Operations
// ==========================================

const openCreateModal = () => {
    editingFlashcard.value = null;
    showEditorModal.value = true;
};

const openEditModal = (flashcard) => {
    editingFlashcard.value = flashcard;
    showEditorModal.value = true;
};

const closeEditorModal = () => {
    showEditorModal.value = false;
    editingFlashcard.value = null;
};

const handleSaveFlashcard = async (formData) => {
    isSaving.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const isEdit = formData.id;
        const url = isEdit ? `/flashcards/${formData.id}` : "/flashcards";
        const method = isEdit ? "PUT" : "POST";

        const response = await fetch(url, {
            method,
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                upload_id: props.upload?.id,
                question: formData.question,
                answer: formData.answer,
                category: formData.category,
                difficulty: formData.difficulty,
            }),
        });

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            if (response.ok) {
                toast.success(
                    isEdit ? "Fiszka zaktualizowana!" : "Fiszka utworzona!",
                );
                closeEditorModal();
                router.reload({ only: ["flashcards", "flashcardsStats"] });
            } else {
                toast.error("Błąd zapisu");
            }
            return;
        }

        const data = await response.json();

        if (data.success) {
            toast.success(
                data.message ||
                    (isEdit ? "Fiszka zaktualizowana!" : "Fiszka utworzona!"),
            );
            closeEditorModal();
            router.reload({ only: ["flashcards", "flashcardsStats"] });

            // Update detail view if editing current card
            if (isEdit && selectedCard.value?.id === formData.id) {
                selectedCard.value = data.flashcard;
            }
        } else {
            toast.error(data.message || "Błąd zapisu");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
        console.error(e);
    } finally {
        isSaving.value = false;
    }
};

const openDeleteModal = (flashcard) => {
    deletingFlashcard.value = flashcard;
    showDeleteModal.value = true;
};

const closeDeleteModal = () => {
    showDeleteModal.value = false;
    deletingFlashcard.value = null;
};

const confirmDelete = async () => {
    if (!deletingFlashcard.value) return;

    isDeleting.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        await fetch(`/flashcards/${deletingFlashcard.value.id}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        toast.success("Fiszka usunięta!");
        closeDeleteModal();

        // If we're viewing the deleted card, go back to list
        if (selectedCard.value?.id === deletingFlashcard.value.id) {
            exitDetail();
        }

        router.reload({ only: ["flashcards", "flashcardsStats"] });
    } catch (e) {
        toast.error("Błąd usuwania");
    } finally {
        isDeleting.value = false;
    }
};

// Bulk delete all flashcards
const confirmBulkDelete = () => {
    showBulkDeleteModal.value = true;
};

const deleteAllFlashcards = async () => {
    if (!props.upload?.id) return;
    isDeletingAll.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(`/uploads/${props.upload.id}/flashcards`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (response.ok) {
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.includes("application/json")) {
                const data = await response.json();
                toast.success(data.message || "Wszystkie fiszki usunięte");
            } else {
                toast.success("Wszystkie fiszki usunięte");
            }
            // Full reload to update generationStatus
            router.reload();
        } else {
            toast.error("Błąd usuwania fiszek");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeletingAll.value = false;
        showBulkDeleteModal.value = false;
    }
};

// Keyboard listener for spacebar flip
const handleKeyPress = (e) => {
    if (mode.value !== "detail") return;
    if (showEditorModal.value || showDeleteModal.value) return;

    if (e.key === " " || e.key === "Spacebar") {
        e.preventDefault();
        flipCard();
    }
    if (e.key === "Escape") {
        exitDetail();
    }
};

onMounted(() => {
    window.addEventListener("keydown", handleKeyPress);
});

onUnmounted(() => {
    window.removeEventListener("keydown", handleKeyPress);
});

const getMasteryLevel = (rep) => {
    if (rep === 0) return { label: "Nowa", percent: 0, color: "gray" };
    if (rep < 3) return { label: "Początkująca", percent: 33, color: "blue" };
    if (rep < 5) return { label: "W trakcie", percent: 66, color: "yellow" };
    return { label: "Opanowana", percent: 100, color: "green" };
};
</script>

<template>
    <div
        class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
    >
        <!-- Study Mode -->
        <div v-if="mode === 'study'" class="h-full p-4 overflow-y-auto">
            <FlashcardReviewGame
                :flashcards="dueCards.length > 0 ? dueCards : allCards"
                :onExit="exitStudy"
            />
        </div>

        <!-- Detail Mode -->
        <div
            v-else-if="mode === 'detail' && selectedCard"
            class="h-full flex flex-col"
        >
            <!-- Header -->
            <div
                class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <button
                    @click="exitDetail"
                    class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                >
                    <ArrowLeft :size="16" />
                    <span class="hidden sm:inline">Wróć</span>
                </button>
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <button
                        @click="openEditModal(selectedCard)"
                        class="p-2 sm:px-3 sm:py-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-medium"
                    >
                        <span class="hidden sm:inline">Edytuj</span>
                        <Star :size="14" class="sm:hidden" />
                    </button>
                    <button
                        @click="startStudy"
                        class="px-2.5 py-1.5 sm:px-3 rounded-lg bg-purple-600 text-white hover:bg-purple-700 text-xs font-medium flex items-center gap-1.5"
                    >
                        <Play :size="14" />
                        <span class="hidden sm:inline">Ucz się</span>
                    </button>
                </div>
            </div>

            <!-- Card Content -->
            <div class="flex-1 overflow-y-auto p-3 sm:p-4">
                <!-- Flip Card -->
                <div
                    class="perspective-1000 h-[220px] sm:h-[280px] mb-3 sm:mb-4"
                >
                    <div
                        :class="[
                            'preserve-3d relative h-full w-full cursor-pointer transition-all duration-700',
                            isFlipped ? 'rotate-y-180' : '',
                        ]"
                        @click="flipCard"
                    >
                        <!-- Front -->
                        <div
                            class="backface-hidden absolute inset-0 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 sm:p-6 flex flex-col items-center justify-center"
                        >
                            <span
                                class="mb-2 sm:mb-4 inline-flex items-center rounded-lg bg-gray-100 dark:bg-gray-700 px-2 py-1 sm:px-3 sm:py-1.5 text-[10px] sm:text-xs font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ selectedCard.category }}
                            </span>
                            <h2
                                class="mb-4 sm:mb-6 text-center text-lg sm:text-2xl font-semibold text-gray-900 dark:text-white leading-tight"
                            >
                                {{ selectedCard.question }}
                            </h2>
                            <div
                                class="rounded-lg bg-gray-50 dark:bg-gray-700 px-3 py-1.5 sm:px-4 sm:py-2"
                            >
                                <p
                                    class="text-center text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Dotknij aby obrócić
                                </p>
                            </div>
                        </div>

                        <!-- Back -->
                        <div
                            class="backface-hidden rotate-y-180 absolute inset-0 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 sm:p-6 flex items-center justify-center"
                        >
                            <div class="text-center">
                                <p
                                    class="mb-2 sm:mb-3 text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Odpowiedź
                                </p>
                                <p
                                    class="text-base sm:text-xl leading-relaxed text-gray-900 dark:text-white"
                                >
                                    {{ selectedCard.answer }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid gap-2 sm:gap-3 grid-cols-2">
                    <div
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                class="rounded-lg bg-gray-50 dark:bg-gray-700 p-2"
                            >
                                <FileText
                                    :size="16"
                                    class="text-gray-600 dark:text-gray-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-[10px] text-gray-500 dark:text-gray-400"
                                >
                                    Kategoria
                                </p>
                                <p
                                    class="text-xs font-medium text-gray-900 dark:text-white"
                                >
                                    {{ selectedCard.category }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                :class="[
                                    'rounded-lg p-2',
                                    selectedCard.difficulty === 'easy'
                                        ? 'bg-green-50'
                                        : selectedCard.difficulty === 'medium'
                                          ? 'bg-yellow-50'
                                          : 'bg-red-50',
                                ]"
                            >
                                <Target
                                    :size="16"
                                    :class="
                                        selectedCard.difficulty === 'easy'
                                            ? 'text-green-600'
                                            : selectedCard.difficulty ===
                                                'medium'
                                              ? 'text-yellow-600'
                                              : 'text-red-600'
                                    "
                                />
                            </div>
                            <div>
                                <p
                                    class="text-[10px] text-gray-500 dark:text-gray-400"
                                >
                                    Trudność
                                </p>
                                <p
                                    class="text-xs font-medium text-gray-900 dark:text-white"
                                >
                                    {{
                                        selectedCard.difficulty === "easy"
                                            ? "Łatwa"
                                            : selectedCard.difficulty ===
                                                "medium"
                                              ? "Średnia"
                                              : "Trudna"
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                class="rounded-lg bg-blue-50 dark:bg-blue-900/30 p-2"
                            >
                                <Brain
                                    :size="16"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-[10px] text-gray-500 dark:text-gray-400"
                                >
                                    Powtórek
                                </p>
                                <p
                                    class="text-xs font-medium text-gray-900 dark:text-white"
                                >
                                    {{ selectedCard.repetitions }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                class="rounded-lg bg-indigo-50 dark:bg-indigo-900/30 p-2"
                            >
                                <Calendar
                                    :size="16"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-[10px] text-gray-500 dark:text-gray-400"
                                >
                                    Następna
                                </p>
                                <p
                                    class="text-xs font-medium text-gray-900 dark:text-white"
                                >
                                    {{
                                        selectedCard.next_review_at
                                            ? new Date(
                                                  selectedCard.next_review_at,
                                              ).toLocaleDateString("pl-PL")
                                            : "Brak"
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mastery Level -->
                <div
                    class="mt-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4"
                >
                    <div class="flex items-center justify-between mb-2">
                        <h3
                            class="text-sm font-medium text-gray-900 dark:text-white"
                        >
                            Poziom opanowania
                        </h3>
                        <span
                            class="text-xs font-medium text-gray-600 dark:text-gray-400"
                            >{{
                                getMasteryLevel(selectedCard.repetitions).label
                            }}</span
                        >
                    </div>
                    <div
                        class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
                    >
                        <div
                            :class="[
                                'h-full transition-all',
                                getMasteryLevel(selectedCard.repetitions)
                                    .color === 'green'
                                    ? 'bg-green-500'
                                    : getMasteryLevel(selectedCard.repetitions)
                                            .color === 'yellow'
                                      ? 'bg-yellow-500'
                                      : getMasteryLevel(
                                              selectedCard.repetitions,
                                          ).color === 'blue'
                                        ? 'bg-blue-500'
                                        : 'bg-gray-300',
                            ]"
                            :style="{
                                width: `${getMasteryLevel(selectedCard.repetitions).percent}%`,
                            }"
                        />
                    </div>
                    <div
                        class="mt-2 flex items-center justify-between text-[10px] text-gray-500 dark:text-gray-400"
                    >
                        <span
                            >EF:
                            {{
                                selectedCard.easiness_factor?.toFixed(2) ||
                                "2.50"
                            }}</span
                        >
                        <span
                            >Interwał:
                            {{ selectedCard.interval_days }} dni</span
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- List Mode -->
        <template v-else>
            <!-- Header -->
            <div
                class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <div class="flex items-center gap-2">
                    <div
                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center flex-shrink-0"
                    >
                        <Brain
                            :size="14"
                            class="sm:w-4 sm:h-4 text-purple-600 dark:text-purple-400"
                        />
                    </div>
                    <div>
                        <span
                            class="font-medium text-gray-900 dark:text-white text-sm"
                            >Fiszki</span
                        >
                        <div
                            class="flex items-center gap-2 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                        >
                            <span class="flex items-center gap-1">
                                <Clock
                                    :size="10"
                                    class="text-orange-600 dark:text-orange-400"
                                />{{ stats.due_today }}
                            </span>
                            <span class="flex items-center gap-1">
                                <Trophy
                                    :size="10"
                                    class="text-green-600 dark:text-green-400"
                                />{{ stats.mastered }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <button
                        @click="openCreateModal"
                        class="p-2 sm:px-3 sm:py-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-medium flex items-center gap-1.5"
                    >
                        <Plus :size="16" class="sm:w-3.5 sm:h-3.5" />
                        <span class="hidden sm:inline">Dodaj</span>
                    </button>
                    <button
                        v-if="(flashcards?.length || 0) > 0"
                        @click="confirmBulkDelete"
                        class="p-2 sm:px-3 sm:py-1.5 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-red-50 dark:hover:bg-red-900/30 hover:text-red-600 dark:hover:text-red-400 transition-colors text-xs font-medium flex items-center gap-1.5"
                        title="Usuń wszystkie fiszki"
                    >
                        <Trash2 :size="16" class="sm:w-3.5 sm:h-3.5" />
                        <span class="hidden sm:inline">Usuń wszystkie</span>
                    </button>
                    <button
                        v-if="(flashcards?.length || 0) > 0"
                        @click="startStudy"
                        class="px-2.5 py-1.5 sm:px-3 rounded-lg bg-purple-600 text-white hover:bg-purple-700 text-xs font-medium flex items-center gap-1.5"
                    >
                        <Play :size="14" />
                        <span class="hidden sm:inline">Ucz się</span>
                        <span v-if="stats.due_today > 0" class="sm:hidden">{{
                            stats.due_today
                        }}</span>
                        <span class="hidden sm:inline">{{
                            stats.due_today > 0 ? ` (${stats.due_today})` : ""
                        }}</span>
                    </button>
                </div>
            </div>

            <!-- Flashcard List -->
            <div class="flex-1 overflow-y-auto p-2 sm:p-3">
                <div
                    v-if="flashcards && flashcards.length > 0"
                    class="grid gap-2 grid-cols-1 sm:grid-cols-2"
                >
                    <FlashcardCard
                        v-for="card in flashcards"
                        :key="card.id"
                        :flashcard="card"
                        @click="viewCard"
                        @edit="openEditModal"
                        @delete="openDeleteModal"
                    />
                </div>

                <!-- Processing State with Cancel Option -->
                <div
                    v-if="
                        generationStatus?.flashcards?.processing ||
                        (generationStatus?.flashcards?.requested &&
                            !generationStatus?.flashcards?.ready &&
                            (!flashcards || flashcards.length === 0))
                    "
                    class="text-center py-8 px-4"
                >
                    <div class="relative inline-block mb-3">
                        <Loader2
                            :size="32"
                            class="animate-spin text-purple-500"
                        />
                    </div>
                    <p
                        class="text-gray-700 dark:text-gray-300 font-medium mb-1"
                    >
                        Generowanie fiszek...
                    </p>
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                        Tworzenie pytań i odpowiedzi...
                    </p>
                    <div v-if="isGenerationStuck" class="mb-4">
                        <div
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-xs"
                        >
                            <AlertCircle :size="14" />
                            Proces trwa dłużej niż zwykle
                        </div>
                    </div>
                    <button
                        @click="cancelGeneration"
                        :disabled="isCancelling"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors disabled:opacity-50"
                    >
                        <X v-if="!isCancelling" :size="16" />
                        <Loader2 v-else :size="16" class="animate-spin" />
                        {{
                            isCancelling
                                ? "Anulowanie..."
                                : "Anuluj generowanie"
                        }}
                    </button>
                </div>

                <!-- Empty State -->
                <div
                    v-else-if="!flashcards || flashcards.length === 0"
                    class="text-center py-8 px-4"
                >
                    <Brain
                        :size="28"
                        class="mx-auto mb-2 text-gray-300 dark:text-gray-600"
                    />
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                        Brak fiszek
                    </p>
                    <div
                        class="flex flex-col sm:flex-row items-center justify-center gap-2"
                    >
                        <button
                            @click="openGenerateModal"
                            :disabled="
                                isGenerating ||
                                (generationStatus?.flashcards?.requested &&
                                    !generationStatus?.flashcards?.ready)
                            "
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-purple-600 text-white text-sm font-medium hover:bg-purple-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <Loader2
                                v-if="isGenerating"
                                :size="16"
                                class="animate-spin"
                            />
                            <RefreshCw v-else :size="16" />
                            {{
                                isGenerating ? "Generuję..." : "Dogeneruj z AI"
                            }}
                        </button>
                        <button
                            @click="openCreateModal"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                        >
                            <Plus :size="16" />
                            Dodaj ręcznie
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modals -->
        <FlashcardEditorModal
            :show="showEditorModal"
            :flashcard="editingFlashcard"
            :upload-id="upload?.id"
            :is-loading="isSaving"
            @close="closeEditorModal"
            @save="handleSaveFlashcard"
        />

        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń fiszkę"
            message="Czy na pewno chcesz usunąć tę fiszkę? Ta operacja jest nieodwracalna."
            :is-deleting="isDeleting"
            @close="closeDeleteModal"
            @confirm="confirmDelete"
        />

        <!-- Bulk Delete Modal -->
        <DeleteConfirmModal
            :show="showBulkDeleteModal"
            :is-deleting="isDeletingAll"
            title="Usuń wszystkie fiszki"
            :message="`Czy na pewno chcesz usunąć wszystkie ${flashcards?.length || 0} fiszki z tego materiału? Tej akcji nie można cofnąć.`"
            @close="showBulkDeleteModal = false"
            @confirm="deleteAllFlashcards"
        />

        <!-- Generate Modal -->
        <Teleport to="body">
            <div
                v-if="showGenerateModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                @click.self="showGenerateModal = false"
            >
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl shadow-xl p-6 w-full max-w-md mx-4"
                >
                    <h3
                        class="text-lg font-semibold text-gray-900 dark:text-white mb-4"
                    >
                        Generuj fiszki z AI
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    Liczba fiszek
                                </label>
                                <span
                                    class="text-sm font-semibold text-purple-600 dark:text-purple-400"
                                >
                                    {{ flashcardCount }}
                                </span>
                            </div>
                            <input
                                type="range"
                                v-model.number="flashcardCount"
                                min="5"
                                max="50"
                                step="5"
                                class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-purple-600"
                            />
                            <div
                                class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mt-1"
                            >
                                <span>5</span>
                                <span>25</span>
                                <span>50</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button
                            @click="showGenerateModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                        >
                            Anuluj
                        </button>
                        <button
                            @click="generateFlashcards"
                            :disabled="isGenerating"
                            class="px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-lg hover:bg-purple-700 transition-colors disabled:opacity-50"
                        >
                            <Loader2
                                v-if="isGenerating"
                                :size="16"
                                class="animate-spin inline mr-1"
                            />
                            Generuj
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.perspective-1000 {
    perspective: 1000px;
}
.preserve-3d {
    transform-style: preserve-3d;
}
.backface-hidden {
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}
.rotate-y-180 {
    transform: rotateY(180deg);
}
</style>
