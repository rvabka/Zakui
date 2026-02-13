<script setup>
import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import { marked } from "marked";
import DOMPurify from "dompurify";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import {
    FileText,
    Check,
    Loader2,
    Edit3,
    X,
    Volume2,
    Copy,
    Download,
    Clock,
    BookOpen,
    RefreshCw,
    Trash2,
    AlertCircle,
} from "lucide-vue-next";

const props = defineProps({
    upload: Object,
    summary: Object,
    generationStatus: Object,
});

const toast = useToast();
const isEditing = ref(false);
const content = ref(props.summary?.content || "");
const isSaving = ref(false);
const lastSaved = ref(null);
const isPlaying = ref(false);
const copied = ref(false);
const fontSize = ref("base");
let saveTimeout = null;

// Delete state
const showDeleteModal = ref(false);
const isDeleting = ref(false);

// Generate state
const isGenerating = ref(false);
const showGenerateModal = ref(false);
const summaryType = ref("medium");
const isCancelling = ref(false);

const summaryTypes = [
    { value: "short", label: "Krótkie", desc: "1-2 strony" },
    { value: "medium", label: "Średnie", desc: "3-5 stron" },
    { value: "detailed", label: "Szczegółowe", desc: "6+ stron" },
];

const openGenerateModal = () => {
    summaryType.value = "medium";
    showGenerateModal.value = true;
};

const generateSummary = async () => {
    if (isGenerating.value) return;
    isGenerating.value = true;
    showGenerateModal.value = false;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(`/uploads/${props.upload.id}/summaries`, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({ type: summaryType.value }),
        });

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            if (response.ok) {
                toast.success("Generowanie streszczenia rozpoczęte!");
                router.reload();
            } else {
                toast.error("Błąd generowania streszczenia");
            }
            return;
        }

        const data = await response.json();

        if (data.success || response.ok) {
            toast.success(
                data.message || "Generowanie streszczenia rozpoczęte!",
            );
            router.reload();
        } else {
            toast.error(data.message || "Błąd generowania streszczenia");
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
                body: JSON.stringify({ type: "summary" }),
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
    if (!props.generationStatus?.summary?.processing) return false;
    if (!props.generationStatus?.summary?.started_at) return false;

    const startedAt = new Date(props.generationStatus.summary.started_at);
    const now = new Date();
    const diffMinutes = (now - startedAt) / 1000 / 60;

    return diffMinutes > 3;
});

const fontSizes = {
    sm: "text-sm",
    base: "text-base",
    lg: "text-lg",
};

const wordCount = computed(() => {
    if (!content.value) return 0;
    return content.value.trim().split(/\s+/).filter(Boolean).length;
});

const readingTime = computed(() => Math.ceil(wordCount.value / 200));

// Render Markdown
marked.setOptions({ breaks: true, gfm: true });
const renderedContent = computed(() => {
    if (!content.value) return "";
    return DOMPurify.sanitize(marked.parse(content.value));
});

// Auto-save
import { watch } from "vue";
watch(content, () => {
    if (!isEditing.value || !props.summary) return;
    clearTimeout(saveTimeout);
    saveTimeout = setTimeout(() => autoSave(), 2000);
});

const autoSave = () => {
    if (!props.summary || isSaving.value) return;
    isSaving.value = true;

    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.content || "";

    fetch(`/summaries/${props.summary.id}`, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify({
            _method: "PUT",
            content: content.value,
        }),
    })
        .then((res) => {
            isSaving.value = false;
            if (res.ok) {
                lastSaved.value = new Date();
            } else {
                toast.error("Błąd zapisu - sprawdź treść");
            }
        })
        .catch(() => {
            isSaving.value = false;
            toast.error("Błąd zapisu");
        });
};

const startEditing = () => (isEditing.value = true);
const cancelEditing = () => {
    content.value = props.summary?.content || "";
    isEditing.value = false;
    clearTimeout(saveTimeout);
};
const finishEditing = () => {
    clearTimeout(saveTimeout);
    if (props.summary) autoSave();
    isEditing.value = false;
};

const lastSavedText = computed(() => {
    if (!lastSaved.value) return null;
    const diff = Math.floor((new Date() - lastSaved.value) / 1000);
    if (diff < 10) return "Zapisano";
    if (diff < 60) return `${diff}s temu`;
    return `${Math.floor(diff / 60)}min temu`;
});

const copyToClipboard = async () => {
    try {
        await navigator.clipboard.writeText(content.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (err) {
        toast.error("Błąd kopiowania");
    }
};

const downloadPdf = () => {
    if (props.summary)
        window.location.href = `/summaries/${props.summary.id}/download/pdf`;
};

const readAloud = () => {
    if ("speechSynthesis" in window) {
        if (isPlaying.value) {
            window.speechSynthesis.cancel();
            isPlaying.value = false;
        } else {
            const plainText = content.value
                .replace(/[#*_`~\[\]]/g, "")
                .replace(/\n+/g, ". ");
            const utterance = new SpeechSynthesisUtterance(plainText);
            utterance.lang = "pl-PL";
            utterance.rate = 1.0;
            utterance.onend = () => {
                isPlaying.value = false;
            };
            window.speechSynthesis.speak(utterance);
            isPlaying.value = true;
        }
    }
};

// Delete summary
const confirmDeleteSummary = () => {
    showDeleteModal.value = true;
};

const deleteSummary = async () => {
    if (!props.summary) return;
    isDeleting.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(`/summaries/${props.summary.id}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (response.ok) {
            toast.success("Streszczenie usunięte");
            // Full reload to update generationStatus and upload data
            router.reload();
        } else {
            toast.error("Błąd usuwania streszczenia");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeleting.value = false;
        showDeleteModal.value = false;
    }
};
</script>

<template>
    <div
        class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
    >
        <!-- Header -->
        <div
            class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
        >
            <div class="flex items-center gap-2">
                <div
                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0"
                >
                    <FileText
                        :size="14"
                        class="sm:w-4 sm:h-4 text-blue-600 dark:text-blue-400"
                    />
                </div>
                <div>
                    <h3
                        class="font-medium text-gray-900 dark:text-white text-sm"
                    >
                        Streszczenie
                    </h3>
                    <p
                        class="text-[10px] sm:text-xs text-gray-400 dark:text-gray-500 flex items-center gap-1.5 sm:gap-2"
                    >
                        <span>{{ wordCount }} słów</span>
                        <span class="hidden sm:inline"
                            >~{{ readingTime }} min</span
                        >
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-2">
                <!-- Save Status -->
                <div
                    v-if="isEditing"
                    class="flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-xs text-gray-500 mr-1 sm:mr-2"
                >
                    <template v-if="isSaving">
                        <Loader2
                            :size="10"
                            class="sm:w-3 sm:h-3 animate-spin text-indigo-500"
                        />
                        <span class="hidden sm:inline">Zapisuję...</span>
                    </template>
                    <template v-else-if="lastSavedText">
                        <Check
                            :size="10"
                            class="sm:w-3 sm:h-3 text-green-500"
                        />
                        <span class="hidden sm:inline">{{
                            lastSavedText
                        }}</span>
                    </template>
                </div>

                <!-- Tools -->
                <template v-if="!isEditing && summary">
                    <button
                        @click="readAloud"
                        :class="[
                            'p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors hidden sm:block',
                            isPlaying
                                ? 'text-indigo-600 dark:text-indigo-400 border-indigo-200 dark:border-indigo-600'
                                : '',
                        ]"
                    >
                        <Volume2
                            :size="14"
                            :class="isPlaying ? 'animate-pulse' : ''"
                        />
                    </button>
                    <button
                        @click="copyToClipboard"
                        class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        <Check
                            v-if="copied"
                            :size="14"
                            class="text-green-600 dark:text-green-400"
                        />
                        <Copy v-else :size="14" />
                    </button>
                    <button
                        @click="downloadPdf"
                        class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors hidden sm:block"
                    >
                        <Download :size="14" />
                    </button>
                </template>

                <!-- Font size -->
                <div
                    v-if="!isEditing && summary"
                    class="hidden sm:flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 p-0.5"
                >
                    <button
                        v-for="(cls, key) in fontSizes"
                        :key="key"
                        @click="fontSize = key"
                        :class="[
                            'rounded px-1.5 py-0.5 text-[10px] font-medium transition-colors',
                            fontSize === key
                                ? 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-400'
                                : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-600',
                        ]"
                    >
                        {{ key === "sm" ? "S" : key === "base" ? "M" : "L" }}
                    </button>
                </div>

                <button
                    v-if="!isEditing && summary"
                    @click="startEditing"
                    class="px-2.5 py-1.5 sm:px-3 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-medium transition-colors flex items-center gap-1 sm:gap-1.5"
                >
                    <Edit3 :size="14" />
                    <span class="hidden sm:inline">Edytuj</span>
                </button>
                <button
                    v-if="!isEditing && summary"
                    @click="confirmDeleteSummary"
                    class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 dark:hover:text-red-400 transition-colors"
                    title="Usuń streszczenie"
                >
                    <Trash2 :size="14" />
                </button>
                <template v-else-if="isEditing">
                    <button
                        @click="cancelEditing"
                        class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                    >
                        <X :size="14" />
                    </button>
                    <button
                        @click="finishEditing"
                        class="px-2.5 py-1.5 sm:px-3 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 text-xs font-medium transition-colors flex items-center gap-1 sm:gap-1.5"
                    >
                        <Check :size="14" />
                        <span class="hidden sm:inline">Gotowe</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto">
            <div v-if="isEditing" class="h-full p-2 sm:p-3">
                <textarea
                    v-model="content"
                    class="w-full h-full p-2.5 sm:p-3 rounded-lg border border-gray-200 dark:border-gray-600 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 resize-none text-sm leading-relaxed bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100"
                    placeholder="Treść streszczenia..."
                    autofocus
                ></textarea>
            </div>
            <div v-else class="p-3 sm:p-4">
                <!-- Processing State with Cancel Option -->
                <div
                    v-if="
                        generationStatus?.summary?.processing ||
                        (generationStatus?.summary?.requested &&
                            !generationStatus?.summary?.ready &&
                            !summary)
                    "
                    class="text-center py-8 px-4"
                >
                    <div class="relative inline-block mb-3">
                        <Loader2
                            :size="32"
                            class="animate-spin text-blue-500"
                        />
                    </div>
                    <p
                        class="text-gray-700 dark:text-gray-300 font-medium mb-1"
                    >
                        Generowanie streszczenia...
                    </p>
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                        Analizowanie treści i tworzenie podsumowania...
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
                    v-else-if="!summary"
                    class="text-center py-8 px-4 text-gray-400 dark:text-gray-500"
                >
                    <FileText :size="32" class="mx-auto mb-3 opacity-50" />
                    <p class="text-sm mb-4">Brak streszczenia</p>
                    <button
                        @click="openGenerateModal"
                        :disabled="
                            isGenerating ||
                            (generationStatus?.summary?.requested &&
                                !generationStatus?.summary?.ready)
                        "
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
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
                <div
                    v-else
                    :class="[
                        'prose prose-sm prose-gray dark:prose-invert max-w-none',
                        fontSizes[fontSize],
                    ]"
                    v-html="renderedContent"
                />
            </div>
        </div>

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
                        Generuj streszczenie z AI
                    </h3>
                    <div class="space-y-3">
                        <p
                            class="text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Długość streszczenia
                        </p>
                        <div class="grid gap-2">
                            <button
                                v-for="type in summaryTypes"
                                :key="type.value"
                                type="button"
                                @click="summaryType = type.value"
                                :class="[
                                    'rounded-lg border-2 p-3 text-left transition-all',
                                    summaryType === type.value
                                        ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30'
                                        : 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700',
                                ]"
                            >
                                <p
                                    class="text-sm font-medium text-gray-900 dark:text-white"
                                >
                                    {{ type.label }}
                                </p>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ type.desc }}
                                </p>
                            </button>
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
                            @click="generateSummary"
                            :disabled="isGenerating"
                            class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50"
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

        <!-- Delete Modal -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            :is-deleting="isDeleting"
            title="Usuń streszczenie"
            message="Czy na pewno chcesz usunąć to streszczenie? Tej akcji nie można cofnąć."
            @close="showDeleteModal = false"
            @confirm="deleteSummary"
        />
    </div>
</template>

<style scoped>
:deep(.prose) {
    p {
        margin-bottom: 1.25em;
        line-height: 1.75;
    }
    h1,
    h2,
    h3 {
        margin-top: 1.5em;
        margin-bottom: 0.75em;
        font-weight: 600;
    }
    ul,
    ol {
        margin: 1em 0;
        padding-left: 1.5em;
    }
    li {
        margin: 0.25em 0;
    }
    blockquote {
        border-left: 3px solid #6366f1;
        padding-left: 1em;
        font-style: italic;
    }
    code {
        background: #f3f4f6;
        padding: 0.125em 0.25em;
        border-radius: 0.25em;
        font-size: 0.875em;
    }
}
</style>
