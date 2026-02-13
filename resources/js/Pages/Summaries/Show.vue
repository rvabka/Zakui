<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { marked } from "marked";
import DOMPurify from "dompurify";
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
    ArrowLeft,
    Trash2,
} from "lucide-vue-next";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";

const props = defineProps({
    summary: Object,
});

const toast = useToast();
const isEditing = ref(false);
const content = ref(props.summary?.content || "");
const isSaving = ref(false);
const lastSaved = ref(null);
const isPlaying = ref(false);
const copied = ref(false);
const fontSize = ref("base");
const showDeleteModal = ref(false);
const isDeleting = ref(false);
let saveTimeout = null;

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

const downloadTxt = () => {
    if (props.summary)
        window.location.href = `/summaries/${props.summary.id}/download/txt`;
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

const confirmDelete = () => {
    isDeleting.value = true;
    router.delete(`/summaries/${props.summary.id}`, {
        onSuccess: () => {
            toast.success("Streszczenie usunięte");
        },
        onError: () => {
            toast.error("Błąd usuwania");
            isDeleting.value = false;
            showDeleteModal.value = false;
        },
    });
};
</script>

<template>
    <Head
        :title="`Streszczenie - ${summary.upload?.filename || 'Streszczenie'}`"
    />

    <DashboardLayout>
        <div class="max-w-7xl mx-auto space-y-4">
            <!-- Back button -->
            <Link
                :href="route('summaries.index')"
                class="inline-flex items-center text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 transition-colors"
            >
                <ArrowLeft :size="16" class="mr-2" />
                Powrót do streszczeń
            </Link>

            <!-- Main Card (SummaryTab style) -->
            <div
                class="flex flex-col bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden"
                style="min-height: calc(100vh - 180px)"
            >
                <!-- Header -->
                <div
                    class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
                >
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
                            <h3
                                class="font-medium text-gray-900 dark:text-white text-sm"
                            >
                                {{ summary.upload?.filename || "Streszczenie" }}
                            </h3>
                            <p
                                class="text-xs text-gray-400 dark:text-gray-500 flex items-center gap-2"
                            >
                                <span>{{ wordCount }} słów</span>
                                <span>~{{ readingTime }} min</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Save Status -->
                        <div
                            v-if="isEditing"
                            class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 mr-2"
                        >
                            <template v-if="isSaving">
                                <Loader2
                                    :size="12"
                                    class="animate-spin text-indigo-500 dark:text-indigo-400"
                                />
                                <span>Zapisuję...</span>
                            </template>
                            <template v-else-if="lastSavedText">
                                <Check
                                    :size="12"
                                    class="text-green-500 dark:text-green-400"
                                />
                                <span>{{ lastSavedText }}</span>
                            </template>
                        </div>

                        <!-- Tools -->
                        <template v-if="!isEditing && summary">
                            <button
                                @click="readAloud"
                                :class="[
                                    'p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors',
                                    isPlaying
                                        ? 'text-indigo-600 dark:text-indigo-400 border-indigo-200 dark:border-indigo-500'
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
                                @click="downloadTxt"
                                class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                title="Pobierz TXT"
                            >
                                <Download :size="14" />
                            </button>
                            <button
                                @click="downloadPdf"
                                class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                title="Pobierz PDF"
                            >
                                <FileText :size="14" />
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
                                        ? 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300'
                                        : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-600',
                                ]"
                            >
                                {{
                                    key === "sm"
                                        ? "S"
                                        : key === "base"
                                          ? "M"
                                          : "L"
                                }}
                            </button>
                        </div>

                        <button
                            v-if="!isEditing && summary"
                            @click="startEditing"
                            class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-medium transition-colors flex items-center gap-1.5"
                        >
                            <Edit3 :size="14" />
                            Edytuj
                        </button>
                        <template v-else-if="isEditing">
                            <button
                                @click="cancelEditing"
                                class="p-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 dark:text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            >
                                <X :size="14" />
                            </button>
                            <button
                                @click="finishEditing"
                                class="px-3 py-1.5 rounded-lg bg-indigo-600 dark:bg-indigo-500 text-white hover:bg-indigo-700 dark:hover:bg-indigo-600 text-xs font-medium transition-colors flex items-center gap-1.5"
                            >
                                <Check :size="14" />
                                Gotowe
                            </button>
                        </template>

                        <button
                            v-if="!isEditing"
                            @click="showDeleteModal = true"
                            class="p-1.5 rounded-lg border border-red-200 dark:border-red-800 text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                        >
                            <Trash2 :size="14" />
                        </button>
                    </div>
                </div>

                <!-- Content -->
                <div class="flex-1 overflow-y-auto">
                    <div v-if="isEditing" class="h-full p-3">
                        <textarea
                            v-model="content"
                            class="w-full h-full p-3 rounded-lg border border-gray-200 dark:border-gray-600 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 resize-none text-sm leading-relaxed bg-white dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500"
                            placeholder="Treść streszczenia..."
                            autofocus
                        ></textarea>
                    </div>
                    <div v-else class="p-4">
                        <div
                            v-if="!summary"
                            class="text-center py-8 text-gray-400 dark:text-gray-500"
                        >
                            <FileText
                                :size="40"
                                class="mx-auto mb-3 opacity-50"
                            />
                            <p class="text-sm">Brak streszczenia.</p>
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

                <!-- Footer -->
                <div
                    v-if="summary?.upload"
                    class="border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 px-4 py-3 flex items-center justify-between"
                >
                    <Link
                        :href="`/uploads/${summary.upload.id}`"
                        class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 flex items-center gap-1"
                    >
                        <FileText :size="14" />
                        {{ summary.upload.filename }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń streszczenie"
            message="Czy na pewno chcesz usunąć to streszczenie? Tej akcji nie można cofnąć."
            :is-deleting="isDeleting"
            @close="showDeleteModal = false"
            @confirm="confirmDelete"
        />
    </DashboardLayout>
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
:deep(.dark .prose) {
    code {
        background: #374151;
        color: #e5e7eb;
    }
}
</style>
