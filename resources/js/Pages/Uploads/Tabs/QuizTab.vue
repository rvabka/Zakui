<script setup>
import { ref, computed } from "vue";
import { router, Link } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import {
    Zap,
    Clock,
    Trophy,
    Play,
    Eye,
    RotateCcw,
    Target,
    ArrowLeft,
    Plus,
    Edit3,
    Trash2,
    RefreshCw,
    Loader2,
    X,
    AlertCircle,
} from "lucide-vue-next";
import QuizGame from "@/Components/QuizGame.vue";
import QuizQuestionEditorModal from "@/Components/QuizQuestionEditorModal.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";

const props = defineProps({
    upload: Object,
    quizzes: Array,
    generationStatus: Object,
});

const toast = useToast();

// Mode: 'list', 'game', or 'edit'
const mode = ref("list");
const activeQuiz = ref(null);

// Editor modal state
const showEditorModal = ref(false);
const editingQuestion = ref(null);
const editingQuestionIndex = ref(null);
const editorLoading = ref(false);

// Delete modal state (for questions)
const showDeleteModal = ref(false);
const deletingQuestion = ref(null);

// Delete quiz state
const showQuizDeleteModal = ref(false);
const quizToDelete = ref(null);
const isDeletingQuiz = ref(false);

// Generate state
const isGenerating = ref(false);
const showGenerateModal = ref(false);
const questionCount = ref(10);
const isCancelling = ref(false);

const openGenerateModal = () => {
    questionCount.value = 10;
    showGenerateModal.value = true;
};

const generateQuiz = async () => {
    if (isGenerating.value) return;
    isGenerating.value = true;
    showGenerateModal.value = false;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            `/uploads/${props.upload.id}/quizzes/generate`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ count: questionCount.value }),
            },
        );

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            if (response.ok) {
                toast.success("Generowanie quizu rozpoczęte!");
                router.reload();
            } else {
                toast.error("Błąd generowania quizu");
            }
            return;
        }

        const data = await response.json();

        if (data.success || response.ok) {
            toast.success(data.message || "Generowanie quizu rozpoczęte!");
            router.reload();
        } else {
            toast.error(data.message || "Błąd generowania quizu");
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
                body: JSON.stringify({ type: "quiz" }),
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

// Check if generation is stuck (more than 3 minutes for quiz)
const isGenerationStuck = computed(() => {
    if (!props.generationStatus?.quiz?.processing) return false;
    if (!props.generationStatus?.quiz?.started_at) return false;

    const startedAt = new Date(props.generationStatus.quiz.started_at);
    const now = new Date();
    const diffMinutes = (now - startedAt) / 1000 / 60;

    return diffMinutes > 3;
});

const stats = computed(() => {
    const list = props.quizzes || [];
    return {
        total: list.length,
        completed: list.filter((q) => q.status === "completed").length,
        average:
            list.filter((q) => q.percentage).length > 0
                ? Math.round(
                      list
                          .filter((q) => q.percentage)
                          .reduce((sum, q) => sum + (q.percentage || 0), 0) /
                          list.filter((q) => q.percentage).length,
                  )
                : 0,
    };
});

const getIcon = (q) =>
    q.status === "completed"
        ? Trophy
        : q.status === "in_progress"
          ? Clock
          : Target;
const getColor = (q) =>
    q.status === "completed"
        ? "text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30"
        : q.status === "in_progress"
          ? "text-yellow-600 dark:text-yellow-400 bg-yellow-50 dark:bg-yellow-900/30"
          : "text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30";

const startQuiz = async (quiz) => {
    activeQuiz.value = quiz;
    mode.value = "game";

    if (quiz.status === "draft") {
        try {
            const csrfToken =
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "";
            await fetch(`/quizzes/${quiz.id}/start`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            });
        } catch (e) {
            toast.error("Błąd rozpoczęcia quizu");
        }
    }
};

const editQuiz = (quiz) => {
    activeQuiz.value = quiz;
    mode.value = "edit";
};

const exitQuiz = () => {
    mode.value = "list";
    activeQuiz.value = null;
    router.reload({ only: ["quizzes"] });
};

const exitEditMode = () => {
    mode.value = "list";
    activeQuiz.value = null;
};

const onQuizCompleted = () => {
    router.reload({ only: ["quizzes"] });
};

const onQuizReset = () => {
    router.reload({ only: ["quizzes"] });
};

// Question CRUD operations
const openCreateQuestionModal = () => {
    editingQuestion.value = null;
    editingQuestionIndex.value = null;
    showEditorModal.value = true;
};

const openEditQuestionModal = (question, index) => {
    editingQuestion.value = question;
    editingQuestionIndex.value = index;
    showEditorModal.value = true;
};

const handleSaveQuestion = async (questionData) => {
    if (!activeQuiz.value) return;

    editorLoading.value = true;
    const isEditing = editingQuestion.value !== null;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const url = `/quizzes/${activeQuiz.value.id}/question`;
        const method = isEditing ? "PUT" : "POST";

        const payload = isEditing
            ? { question_id: editingQuestion.value.id, ...questionData }
            : questionData;

        const response = await fetch(url, {
            method,
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
            },
            body: JSON.stringify(payload),
        });

        const contentType = response.headers.get("content-type");
        if (!response.ok) {
            if (contentType && contentType.includes("application/json")) {
                const error = await response.json();
                throw new Error(error.message || "Wystąpił błąd");
            }
            throw new Error("Wystąpił błąd");
        }

        if (contentType && contentType.includes("application/json")) {
            const data = await response.json();
            activeQuiz.value = data.quiz;
        }

        toast.success(
            isEditing
                ? "Pytanie zostało zaktualizowane"
                : "Pytanie zostało dodane",
        );
        showEditorModal.value = false;
        router.reload({ only: ["quizzes"] });
    } catch (error) {
        toast.error(error.message || "Wystąpił błąd podczas zapisywania");
    } finally {
        editorLoading.value = false;
    }
};

const confirmDeleteQuestion = (question) => {
    deletingQuestion.value = question;
    showDeleteModal.value = true;
};

const handleDeleteQuestion = async () => {
    if (!deletingQuestion.value || !activeQuiz.value) return;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(
            `/quizzes/${activeQuiz.value.id}/question`,
            {
                method: "DELETE",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    question_id: deletingQuestion.value.id,
                }),
            },
        );

        if (!response.ok) {
            throw new Error("Wystąpił błąd podczas usuwania");
        }

        const contentType = response.headers.get("content-type");
        if (contentType && contentType.includes("application/json")) {
            const data = await response.json();
            activeQuiz.value = data.quiz;
        }

        toast.success("Pytanie zostało usunięte");
        showDeleteModal.value = false;
        deletingQuestion.value = null;
        router.reload({ only: ["quizzes"] });
    } catch (error) {
        toast.error(error.message || "Wystąpił błąd podczas usuwania");
    }
};

// Delete entire quiz
const confirmDeleteQuiz = (quiz) => {
    quizToDelete.value = quiz;
    showQuizDeleteModal.value = true;
};

const deleteQuiz = async () => {
    if (!quizToDelete.value) return;
    isDeletingQuiz.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(`/quizzes/${quizToDelete.value.id}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (response.ok) {
            toast.success("Quiz usunięty");
            // Full reload to update generationStatus
            router.reload();
        } else {
            toast.error("Błąd usuwania quizu");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeletingQuiz.value = false;
        showQuizDeleteModal.value = false;
        quizToDelete.value = null;
    }
};
</script>

<template>
    <div
        class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
    >
        <!-- Game Mode -->
        <div v-if="mode === 'game' && activeQuiz" class="h-full">
            <QuizGame
                :quiz="activeQuiz"
                :onExit="exitQuiz"
                @completed="onQuizCompleted"
                @reset="onQuizReset"
            />
        </div>

        <!-- Edit Mode -->
        <template v-else-if="mode === 'edit' && activeQuiz">
            <!-- Edit Header -->
            <div
                class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        @click="exitEditMode"
                        class="p-1.5 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-200 dark:hover:bg-gray-700 hover:text-gray-600 dark:hover:text-gray-300 transition-colors flex-shrink-0"
                    >
                        <ArrowLeft :size="16" class="sm:w-[18px] sm:h-[18px]" />
                    </button>
                    <div class="min-w-0">
                        <span
                            class="font-medium text-gray-900 dark:text-white text-sm truncate block"
                            >{{ activeQuiz.title }}</span
                        >
                        <span
                            class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                            >{{ activeQuiz.questions?.length || 0 }} pytań</span
                        >
                    </div>
                </div>
                <button
                    @click="openCreateQuestionModal"
                    class="inline-flex items-center gap-1 sm:gap-1.5 px-2 py-1.5 sm:px-3 rounded-lg bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 text-xs sm:text-sm font-medium hover:bg-orange-100 dark:hover:bg-orange-900/50 transition-colors flex-shrink-0"
                >
                    <Plus :size="14" class="sm:w-4 sm:h-4" />
                    <span class="hidden sm:inline">Dodaj pytanie</span>
                    <span class="sm:hidden">Dodaj</span>
                </button>
            </div>

            <!-- Question List -->
            <div class="flex-1 overflow-y-auto p-2 sm:p-3">
                <div
                    v-if="
                        activeQuiz.questions && activeQuiz.questions.length > 0
                    "
                    class="space-y-2"
                >
                    <div
                        v-for="(question, index) in activeQuiz.questions"
                        :key="index"
                        class="p-2.5 sm:p-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-orange-200 dark:hover:border-orange-600 transition-colors group"
                    >
                        <div
                            class="flex items-start justify-between gap-2 sm:gap-3"
                        >
                            <div class="flex-1 min-w-0">
                                <div
                                    class="flex items-start gap-1.5 sm:gap-2 mb-1"
                                >
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-gray-400 dark:text-gray-500 flex-shrink-0"
                                        >{{ index + 1 }}.</span
                                    >
                                    <p
                                        class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        {{ question.question }}
                                    </p>
                                </div>
                                <div
                                    class="mt-1.5 sm:mt-2 flex flex-wrap gap-1 sm:gap-1.5"
                                >
                                    <span
                                        v-for="(
                                            option, optIdx
                                        ) in question.options"
                                        :key="optIdx"
                                        :class="[
                                            'text-[10px] sm:text-xs px-1.5 sm:px-2 py-0.5 rounded-full truncate max-w-[120px] sm:max-w-none',
                                            optIdx === question.correct_answer
                                                ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 font-medium'
                                                : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300',
                                        ]"
                                    >
                                        {{ option }}
                                    </span>
                                </div>
                            </div>
                            <div
                                class="flex items-center gap-0.5 sm:gap-1 flex-shrink-0 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
                            >
                                <button
                                    @click="
                                        openEditQuestionModal(question, index)
                                    "
                                    class="p-1.5 rounded-md hover:bg-orange-50 dark:hover:bg-orange-900/30 text-gray-400 dark:text-gray-500 hover:text-orange-600 dark:hover:text-orange-400 transition-colors"
                                    title="Edytuj"
                                >
                                    <Edit3 :size="14" />
                                </button>
                                <button
                                    @click="confirmDeleteQuestion(question)"
                                    class="p-1.5 rounded-md hover:bg-red-50 dark:hover:bg-red-900/30 text-gray-400 dark:text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                    title="Usuń"
                                >
                                    <Trash2 :size="14" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-8 px-4">
                    <Zap
                        :size="28"
                        class="mx-auto mb-2 text-gray-300 dark:text-gray-600"
                    />
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-3">
                        Brak pytań
                    </p>
                    <button
                        @click="openCreateQuestionModal"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-orange-600 text-white text-sm font-medium hover:bg-orange-700 transition-colors"
                    >
                        <Plus :size="16" />
                        Dodaj pierwsze pytanie
                    </button>
                </div>
            </div>
        </template>

        <!-- List Mode -->
        <template v-else>
            <!-- Header -->
            <div
                class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <div class="flex items-center gap-2">
                    <div
                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-orange-50 dark:bg-orange-900/30 flex items-center justify-center flex-shrink-0"
                    >
                        <Zap
                            :size="14"
                            class="sm:w-4 sm:h-4 text-orange-600 dark:text-orange-400"
                        />
                    </div>
                    <div>
                        <span
                            class="font-medium text-gray-900 dark:text-white text-sm"
                            >Quizy</span
                        >
                        <div
                            class="flex items-center gap-2 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                        >
                            <span class="flex items-center gap-1"
                                ><Trophy
                                    :size="10"
                                    class="text-green-600 dark:text-green-400"
                                />{{ stats.completed }}/{{ stats.total }}</span
                            >
                            <span
                                v-if="stats.average > 0"
                                class="text-indigo-600 dark:text-indigo-400 font-medium"
                                >{{ stats.average }}%</span
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quiz List -->
            <div class="flex-1 overflow-y-auto p-2 sm:p-3">
                <div v-if="quizzes && quizzes.length > 0" class="grid gap-2">
                    <div
                        v-for="quiz in quizzes"
                        :key="quiz.id"
                        class="p-2.5 sm:p-3 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center gap-2.5 sm:gap-3 hover:border-orange-300 dark:hover:border-orange-600 hover:shadow-sm transition-all bg-white dark:bg-gray-800 group"
                    >
                        <div
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg flex items-center justify-center flex-shrink-0 cursor-pointer"
                            :class="getColor(quiz)"
                            @click="startQuiz(quiz)"
                        >
                            <component
                                :is="getIcon(quiz)"
                                :size="16"
                                class="sm:w-[18px] sm:h-[18px]"
                            />
                        </div>
                        <div
                            class="flex-1 min-w-0 cursor-pointer"
                            @click="startQuiz(quiz)"
                        >
                            <p
                                class="font-medium text-gray-900 dark:text-white text-sm truncate"
                            >
                                {{ quiz.title || "Quiz" }}
                            </p>
                            <div
                                class="flex items-center gap-2 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                            >
                                <span
                                    >{{
                                        quiz.questions?.length || 0
                                    }}
                                    pytań</span
                                >
                                <span
                                    v-if="
                                        quiz.percentage !== null &&
                                        quiz.percentage !== undefined
                                    "
                                    class="text-indigo-600 dark:text-indigo-400 font-medium"
                                    >{{ Math.round(quiz.percentage) }}%</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-2">
                            <button
                                @click="startQuiz(quiz)"
                                class="px-2 py-1 sm:px-2 sm:py-1 rounded-md text-[10px] sm:text-xs font-medium"
                                :class="
                                    quiz.status === 'completed'
                                        ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                                        : 'bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400'
                                "
                            >
                                <Play
                                    :size="10"
                                    class="inline mr-0.5 sm:mr-1 sm:w-3 sm:h-3"
                                />
                                <span class="hidden sm:inline">{{
                                    quiz.status === "completed"
                                        ? "Wyniki"
                                        : quiz.status === "in_progress"
                                          ? "Kontynuuj"
                                          : "Rozwiąż"
                                }}</span>
                                <span class="sm:hidden">{{
                                    quiz.status === "completed"
                                        ? "Wyniki"
                                        : "Graj"
                                }}</span>
                            </button>
                            <button
                                @click.stop="confirmDeleteQuiz(quiz)"
                                class="p-1.5 sm:p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-red-50 dark:hover:bg-red-900/30 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                title="Usuń quiz"
                            >
                                <Trash2 :size="14" class="sm:w-4 sm:h-4" />
                            </button>
                            <button
                                @click.stop="editQuiz(quiz)"
                                class="p-1.5 sm:p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-orange-50 dark:hover:bg-orange-900/30 hover:text-orange-600 dark:hover:text-orange-400 transition-colors"
                                title="Edytuj pytania"
                            >
                                <Edit3 :size="14" class="sm:w-4 sm:h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Processing State with Cancel Option -->
                <div
                    v-if="
                        generationStatus?.quiz?.processing ||
                        (generationStatus?.quiz?.requested &&
                            !generationStatus?.quiz?.ready &&
                            (!quizzes || quizzes.length === 0))
                    "
                    class="text-center py-8 px-4"
                >
                    <div class="relative inline-block mb-3">
                        <Loader2
                            :size="32"
                            class="animate-spin text-orange-500"
                        />
                    </div>
                    <p
                        class="text-gray-700 dark:text-gray-300 font-medium mb-1"
                    >
                        Generowanie quizu...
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
                    v-else-if="!quizzes || quizzes.length === 0"
                    class="text-center py-8 px-4"
                >
                    <Zap
                        :size="28"
                        class="mx-auto mb-2 text-gray-300 dark:text-gray-600"
                    />
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                        Brak quizów
                    </p>
                    <button
                        @click="openGenerateModal"
                        :disabled="
                            isGenerating ||
                            (generationStatus?.quiz?.requested &&
                                !generationStatus?.quiz?.ready)
                        "
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-orange-600 text-white text-sm font-medium hover:bg-orange-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <Loader2
                            v-if="isGenerating"
                            :size="16"
                            class="animate-spin"
                        />
                        <RefreshCw v-else :size="16" />
                        {{ isGenerating ? "Generuję..." : "Dogeneruj z AI" }}
                    </button>
                </div>
            </div>
        </template>

        <!-- Question Editor Modal -->
        <QuizQuestionEditorModal
            :show="showEditorModal"
            :question="editingQuestion"
            :is-loading="editorLoading"
            @close="showEditorModal = false"
            @save="handleSaveQuestion"
        />

        <!-- Delete Confirmation Modal (for questions) -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń pytanie"
            message="Czy na pewno chcesz usunąć to pytanie? Ta operacja jest nieodwracalna."
            @close="showDeleteModal = false"
            @confirm="handleDeleteQuestion"
        />

        <!-- Delete Quiz Confirmation Modal -->
        <DeleteConfirmModal
            :show="showQuizDeleteModal"
            :is-deleting="isDeletingQuiz"
            title="Usuń quiz"
            message="Czy na pewno chcesz usunąć cały quiz wraz z wszystkimi pytaniami? Tej akcji nie można cofnąć."
            @close="showQuizDeleteModal = false"
            @confirm="deleteQuiz"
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
                        Generuj quiz z AI
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    Liczba pytań
                                </label>
                                <span
                                    class="text-sm font-semibold text-orange-600 dark:text-orange-400"
                                >
                                    {{ questionCount }}
                                </span>
                            </div>
                            <input
                                type="range"
                                v-model.number="questionCount"
                                min="5"
                                max="30"
                                step="5"
                                class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-orange-500"
                            />
                            <div
                                class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mt-1"
                            >
                                <span>5</span>
                                <span>15</span>
                                <span>30</span>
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
                            @click="generateQuiz"
                            :disabled="isGenerating"
                            class="px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700 transition-colors disabled:opacity-50"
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
