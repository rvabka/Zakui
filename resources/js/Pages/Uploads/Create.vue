<script setup>
import { ref, computed, reactive, onMounted, onUnmounted, watch } from "vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { useFileUpload } from "@/Composables/useFileUpload";
import {
    Upload,
    FileText,
    Image as ImageIcon,
    X,
    Loader,
    Zap,
    Brain,
    CheckCircle2,
    ArrowLeft,
    Mic,
    AlertTriangle,
    Youtube,
    Link as LinkIcon,
    Play,
    Clock,
    User,
    ExternalLink,
} from "lucide-vue-next";

const props = defineProps({
    hasPendingUpload: {
        type: Boolean,
        default: false,
    },
});

// ==========================================
// TAB STATE
// ==========================================
const activeTab = ref("files"); // 'files' or 'youtube'

const form = useForm({
    files: [],
    youtube_url: "",
    generate_summary: true,
    generate_flashcards: true,
    generate_quiz: false,
    generate_podcast: false,
    summary_type: "medium",
    flashcard_count: 15,
    quiz_question_count: 10,
    custom_categories: [],
});

const fileInput = ref(null);
const filePreviews = reactive({});

// ==========================================
// YOUTUBE STATE
// ==========================================
const youtubePreview = ref(null);
const youtubeLoading = ref(false);
const youtubeError = ref(null);

// Extract video ID from URL
const extractVideoId = (url) => {
    if (!url) return null;
    const patterns = [
        /[?&]v=([a-zA-Z0-9_-]{11})/,
        /youtu\.be\/([a-zA-Z0-9_-]{11})/,
        /shorts\/([a-zA-Z0-9_-]{11})/,
        /embed\/([a-zA-Z0-9_-]{11})/,
    ];
    for (const pattern of patterns) {
        const match = url.match(pattern);
        if (match) return match[1];
    }
    return null;
};

// Debounce YouTube URL input
let youtubeDebounceTimeout = null;
const handleYouTubeUrlChange = () => {
    youtubeError.value = null;
    youtubePreview.value = null;

    if (youtubeDebounceTimeout) {
        clearTimeout(youtubeDebounceTimeout);
    }

    const videoId = extractVideoId(form.youtube_url);
    if (!videoId) {
        if (form.youtube_url && form.youtube_url.length > 10) {
            youtubeError.value = "Nieprawidlowy link YouTube";
        }
        return;
    }

    youtubeDebounceTimeout = setTimeout(() => {
        fetchYouTubePreview(videoId);
    }, 500);
};

// Fetch YouTube preview (using noembed API - no API key needed)
const fetchYouTubePreview = async (videoId) => {
    youtubeLoading.value = true;
    youtubeError.value = null;

    try {
        const response = await fetch(
            `https://noembed.com/embed?url=https://www.youtube.com/watch?v=${videoId}`,
        );
        const data = await response.json();

        if (data.error) {
            youtubeError.value = "Nie udalo sie pobrac informacji o filmie";
            return;
        }

        youtubePreview.value = {
            videoId: videoId,
            title: data.title || "Nieznany tytul",
            thumbnail: `https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`,
            channel: data.author_name || "Nieznany kanal",
        };
    } catch (error) {
        console.error("YouTube preview error:", error);
        // Fallback - just show thumbnail without title
        youtubePreview.value = {
            videoId: videoId,
            title: "Film YouTube",
            thumbnail: `https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`,
            channel: "",
        };
    } finally {
        youtubeLoading.value = false;
    }
};

watch(
    () => form.youtube_url,
    () => {
        handleYouTubeUrlChange();
    },
);

// Clear YouTube when switching tabs
watch(activeTab, (newTab) => {
    if (newTab === "files") {
        form.youtube_url = "";
        youtubePreview.value = null;
        youtubeError.value = null;
    } else {
        form.files = [];
        Object.keys(filePreviews).forEach((key) => delete filePreviews[key]);
    }
});

const {
    isDragging,
    handlePaste,
    handleDragOver,
    handleDragLeave,
    handleDrop,
    addFiles,
    removeFile: removeFileFromComposable,
    clearAllFiles,
} = useFileUpload({
    redirectAfterSelect: false,
    onFilesAdded: (files) => {
        files.forEach((file) => {
            const fileId = `${file.name}-${file.size}-${Date.now()}`;
            file._id = fileId;
            if (file.type.startsWith("image/")) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    filePreviews[fileId] = e.target.result;
                };
                reader.readAsDataURL(file);
            }
            form.files.push(file);
        });
    },
});

// ==========================================
// RESTORE Z sessionStorage
// ==========================================
onMounted(() => {
    const pendingFile = sessionStorage.getItem("pendingFile");
    if (pendingFile) {
        try {
            const fileData = JSON.parse(pendingFile);
            fetch(fileData.data)
                .then((res) => res.blob())
                .then((blob) => {
                    const file = new File([blob], fileData.name, {
                        type: fileData.type,
                        lastModified: fileData.lastModified,
                    });
                    addFiles([file]);
                    sessionStorage.removeItem("pendingFile");
                });
        } catch (error) {
            console.error("Failed to restore file:", error);
            sessionStorage.removeItem("pendingFile");
        }
    }
    document.addEventListener("paste", handlePaste);
});

onUnmounted(() => {
    document.removeEventListener("paste", handlePaste);
    if (youtubeDebounceTimeout) {
        clearTimeout(youtubeDebounceTimeout);
    }
});

// ==========================================
// COMPUTED
// ==========================================
const hasFiles = computed(() => form.files.length > 0);
const hasYouTubeUrl = computed(
    () => youtubePreview.value && !youtubeError.value,
);
const hasContent = computed(() =>
    activeTab.value === "files" ? hasFiles.value : hasYouTubeUrl.value,
);

const hasSelectedOptions = computed(
    () =>
        form.generate_summary ||
        form.generate_flashcards ||
        form.generate_quiz ||
        form.generate_podcast,
);

const canSubmit = computed(
    () =>
        hasContent.value &&
        hasSelectedOptions.value &&
        !form.processing &&
        !props.hasPendingUpload,
);

const totalSize = computed(() =>
    form.files.reduce((sum, file) => sum + file.size, 0),
);

// ==========================================
// HANDLERS
// ==========================================
const triggerFileInput = () => fileInput.value?.click();

const onFileChange = (event) => {
    const files = Array.from(event.target.files || []);
    addFiles(files);
    event.target.value = "";
};

const removeFile = (index) => {
    const file = form.files[index];
    if (file._id && filePreviews[file._id]) delete filePreviews[file._id];
    form.files.splice(index, 1);
    removeFileFromComposable(index);
};

const getFilePreview = (file) => (file._id ? filePreviews[file._id] : null);

const getFileIcon = (file) => {
    if (file.type === "application/pdf") return FileText;
    if (file.type.startsWith("image/")) return ImageIcon;
    return FileText;
};

const formatFileSize = (bytes) => {
    if (bytes === 0) return "0 B";
    const sizes = ["B", "KB", "MB", "GB"];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round((bytes / Math.pow(1024, i)) * 100) / 100 + " " + sizes[i];
};

const clearYouTube = () => {
    form.youtube_url = "";
    youtubePreview.value = null;
    youtubeError.value = null;
};

const getFilesLabel = () => {
    const count = form.files.length;
    if (count === 1) return "1 plik";
    if (count >= 2 && count <= 4) return count + " pliki";
    return count + " plikow";
};

const submit = () => {
    if (activeTab.value === "youtube") {
        // YouTube submission
        form.post("/uploads/youtube", {
            preserveScroll: true,
        });
    } else {
        // File submission
        const formData = new FormData();
        form.files.forEach((file) => formData.append("files[]", file));
        formData.append("generate_summary", form.generate_summary ? "1" : "0");
        formData.append(
            "generate_flashcards",
            form.generate_flashcards ? "1" : "0",
        );
        formData.append("generate_quiz", form.generate_quiz ? "1" : "0");
        formData.append("generate_podcast", form.generate_podcast ? "1" : "0");
        formData.append("summary_type", form.summary_type);
        formData.append("flashcard_count", form.flashcard_count);
        formData.append("quiz_question_count", form.quiz_question_count);

        form.post("/uploads", {
            data: formData,
            forceFormData: true,
        });
    }
};
</script>

<template>
    <Head title="Nowy material" />

    <DashboardLayout>
        <div class="mx-auto max-w-5xl space-y-6">
            <!-- Back link -->
            <Link
                href="/uploads"
                class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
            >
                <ArrowLeft :size="16" />
                Wroc do materialow
            </Link>

            <!-- Header with info -->
            <div
                class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white"
                    >
                        Nowy material
                    </h1>
                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400 font-light"
                    >
                        Przeslij plik lub wklej link YouTube
                    </p>
                </div>
                <!-- Info box -->
                <div
                    class="lg:text-right text-sm text-gray-500 dark:text-gray-400 font-light"
                >
                    <p class="flex items-center gap-2 lg:justify-end">
                        <FileText
                            :size="14"
                            class="text-blue-500 dark:text-blue-400"
                        />
                        Streszczenie ~30s
                    </p>
                    <p class="flex items-center gap-2 lg:justify-end mt-1">
                        <Brain
                            :size="14"
                            class="text-purple-500 dark:text-purple-400"
                        />
                        Fiszki ~1-2 min
                    </p>
                    <p class="flex items-center gap-2 lg:justify-end mt-1">
                        <Zap
                            :size="14"
                            class="text-orange-500 dark:text-orange-400"
                        />
                        Quiz ~1-2 min
                    </p>
                    <p class="flex items-center gap-2 lg:justify-end mt-1">
                        <Mic
                            :size="14"
                            class="text-emerald-500 dark:text-emerald-400"
                        />
                        Podcast ~3-5 min
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Pending Upload Warning -->
                <div
                    v-if="hasPendingUpload"
                    class="rounded-xl border-2 border-amber-300 dark:border-amber-600 bg-amber-50 dark:bg-amber-900/30 p-4"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="rounded-full bg-amber-100 dark:bg-amber-800 p-2 flex-shrink-0"
                        >
                            <AlertTriangle
                                :size="20"
                                class="text-amber-600 dark:text-amber-400"
                            />
                        </div>
                        <div>
                            <h3
                                class="font-medium text-amber-800 dark:text-amber-200"
                            >
                                Trwa przetwarzanie poprzedniego pliku
                            </h3>
                            <p
                                class="mt-1 text-sm text-amber-700 dark:text-amber-300 font-light"
                            >
                                Musisz poczekac na zakonczenie przetwarzania
                                poprzedniego materialu, zanim przeslesz nowy.
                            </p>
                            <Link
                                href="/uploads"
                                class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100"
                            >
                                Zobacz status materialow
                                <ArrowLeft :size="14" class="rotate-180" />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     TABS: Files / YouTube
                     ========================================== -->
                <div
                    class="flex rounded-xl bg-gray-100 dark:bg-gray-800 p-1 gap-1"
                >
                    <button
                        type="button"
                        @click="activeTab = 'files'"
                        :class="[
                            'flex-1 flex items-center justify-center gap-2 px-4 py-3 rounded-lg text-sm font-medium transition-all',
                            activeTab === 'files'
                                ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm'
                                : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white',
                        ]"
                    >
                        <FileText :size="18" />
                        <span>Pliki (PDF/Img)</span>
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'youtube'"
                        :class="[
                            'flex-1 flex items-center justify-center gap-2 px-4 py-3 rounded-lg text-sm font-medium transition-all',
                            activeTab === 'youtube'
                                ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm'
                                : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white',
                        ]"
                    >
                        <Youtube :size="18" class="text-red-500" />
                        <span>YouTube</span>
                    </button>
                </div>

                <!-- ==========================================
                     FILE TAB CONTENT
                     ========================================== -->
                <div v-if="activeTab === 'files'">
                    <!-- Drop Zone -->
                    <div
                        @dragenter="handleDragOver"
                        @dragleave="handleDragLeave"
                        @dragover="handleDragOver"
                        @drop="handleDrop"
                        @click="triggerFileInput"
                        :class="[
                            'cursor-pointer rounded-xl border-2 border-dashed p-10 text-center transition-all',
                            isDragging
                                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30'
                                : hasFiles
                                  ? 'border-indigo-400 bg-indigo-50/50 dark:bg-indigo-900/20'
                                  : 'border-gray-300 dark:border-gray-600 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-gray-50 dark:hover:bg-gray-800/50',
                        ]"
                    >
                        <input
                            ref="fileInput"
                            type="file"
                            class="hidden"
                            accept="image/jpeg,image/jpg,image/png,image/webp,application/pdf"
                            multiple
                            @change="onFileChange"
                        />

                        <div
                            class="mx-auto mb-4 w-14 h-14 rounded-full flex items-center justify-center"
                            :class="
                                hasFiles
                                    ? 'bg-indigo-100 dark:bg-indigo-900/50'
                                    : 'bg-gray-100 dark:bg-gray-700'
                            "
                        >
                            <Upload
                                :size="28"
                                :class="
                                    hasFiles
                                        ? 'text-indigo-600 dark:text-indigo-400'
                                        : 'text-gray-400 dark:text-gray-500'
                                "
                            />
                        </div>

                        <p
                            class="text-base font-medium text-gray-900 dark:text-white"
                        >
                            {{
                                hasFiles
                                    ? getFilesLabel()
                                    : "Przeciagnij pliki tutaj"
                            }}
                        </p>
                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400 font-light"
                        >
                            lub
                            <span
                                class="text-indigo-600 dark:text-indigo-400 font-medium"
                                >kliknij, aby wybrac</span
                            >
                        </p>
                        <p
                            class="mt-3 text-xs text-gray-400 dark:text-gray-500"
                        >
                            PDF, JPG, PNG, WEBP - max 100MB - Ctrl+V
                        </p>
                    </div>

                    <!-- Selected files -->
                    <div v-if="hasFiles" class="space-y-3 mt-4">
                        <div
                            v-for="(file, index) in form.files"
                            :key="file._id || index"
                            class="group flex items-center gap-4 p-4 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800"
                        >
                            <!-- Preview -->
                            <div
                                v-if="getFilePreview(file)"
                                class="w-16 h-16 rounded-lg overflow-hidden flex-shrink-0"
                            >
                                <img
                                    :src="getFilePreview(file)"
                                    alt="Preview"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div
                                v-else
                                class="w-16 h-16 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center flex-shrink-0"
                            >
                                <component
                                    :is="getFileIcon(file)"
                                    :size="28"
                                    class="text-indigo-500 dark:text-indigo-400"
                                />
                            </div>

                            <!-- Info -->
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-sm font-medium text-gray-900 dark:text-white truncate"
                                >
                                    {{ file.name }}
                                </p>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400 font-light"
                                >
                                    {{ formatFileSize(file.size) }}
                                </p>
                            </div>

                            <!-- Remove -->
                            <button
                                type="button"
                                @click.stop="removeFile(index)"
                                class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors"
                            >
                                <X :size="18" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     YOUTUBE TAB CONTENT
                     ========================================== -->
                <div v-if="activeTab === 'youtube'" class="space-y-4">
                    <!-- YouTube URL Input -->
                    <div
                        class="rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6"
                    >
                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center"
                            >
                                <Youtube
                                    :size="24"
                                    class="text-red-500 dark:text-red-400"
                                />
                            </div>
                            <div>
                                <h3
                                    class="text-base font-medium text-gray-900 dark:text-white"
                                >
                                    Wklej link z YouTube
                                </h3>
                                <p
                                    class="text-sm text-gray-500 dark:text-gray-400 font-light"
                                >
                                    Automatycznie pobierzemy napisy i
                                    przetworzymy je na material
                                </p>
                            </div>
                        </div>

                        <div class="relative">
                            <div
                                class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                            >
                                <LinkIcon
                                    :size="18"
                                    class="text-gray-400 dark:text-gray-500"
                                />
                            </div>
                            <input
                                v-model="form.youtube_url"
                                type="url"
                                placeholder="https://www.youtube.com/watch?v=..."
                                class="w-full pl-11 pr-4 py-3 rounded-lg border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-red-400 dark:focus:border-red-500 focus:ring-0 transition-colors"
                                :class="{
                                    'border-red-300 dark:border-red-600':
                                        youtubeError,
                                    'border-green-300 dark:border-green-600':
                                        youtubePreview && !youtubeError,
                                }"
                            />
                            <div
                                v-if="youtubeLoading"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center"
                            >
                                <Loader
                                    :size="18"
                                    class="animate-spin text-gray-400"
                                />
                            </div>
                        </div>

                        <!-- Error message -->
                        <p
                            v-if="youtubeError"
                            class="mt-2 text-sm text-red-500 dark:text-red-400"
                        >
                            {{ youtubeError }}
                        </p>

                        <!-- Form error -->
                        <p
                            v-if="form.errors.youtube_url"
                            class="mt-2 text-sm text-red-500 dark:text-red-400"
                        >
                            {{ form.errors.youtube_url }}
                        </p>
                    </div>

                    <!-- YouTube Preview Card -->
                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-2"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 translate-y-2"
                    >
                        <div
                            v-if="youtubePreview"
                            class="rounded-xl border-2 border-green-300 dark:border-green-600 bg-green-50 dark:bg-green-900/20 overflow-hidden"
                        >
                            <div class="flex flex-col sm:flex-row">
                                <!-- Thumbnail -->
                                <div
                                    class="relative sm:w-64 flex-shrink-0 aspect-video sm:aspect-auto"
                                >
                                    <img
                                        :src="youtubePreview.thumbnail"
                                        :alt="youtubePreview.title"
                                        class="w-full h-full object-cover"
                                    />
                                    <div
                                        class="absolute inset-0 bg-black/30 flex items-center justify-center"
                                    >
                                        <div
                                            class="w-14 h-14 rounded-full bg-red-600 flex items-center justify-center shadow-lg"
                                        >
                                            <Play
                                                :size="24"
                                                class="text-white ml-1"
                                                fill="currentColor"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Info -->
                                <div class="flex-1 p-4 sm:p-5">
                                    <div
                                        class="flex items-start justify-between gap-3"
                                    >
                                        <div class="flex-1 min-w-0">
                                            <h4
                                                class="text-base font-medium text-gray-900 dark:text-white line-clamp-2"
                                            >
                                                {{ youtubePreview.title }}
                                            </h4>
                                            <div
                                                v-if="youtubePreview.channel"
                                                class="flex items-center gap-1.5 mt-2 text-sm text-gray-500 dark:text-gray-400"
                                            >
                                                <User :size="14" />
                                                {{ youtubePreview.channel }}
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="clearYouTube"
                                            class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors flex-shrink-0"
                                        >
                                            <X :size="18" />
                                        </button>
                                    </div>

                                    <div
                                        class="mt-4 flex items-center gap-2 text-xs text-green-700 dark:text-green-400"
                                    >
                                        <CheckCircle2 :size="14" />
                                        Gotowe do przetworzenia
                                    </div>

                                    <a
                                        :href="
                                            'https://www.youtube.com/watch?v=' +
                                            youtubePreview.videoId
                                        "
                                        target="_blank"
                                        rel="noopener"
                                        class="mt-3 inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-red-500 dark:hover:text-red-400 transition-colors"
                                    >
                                        <ExternalLink :size="14" />
                                        Otworz na YouTube
                                    </a>
                                </div>
                            </div>
                        </div>
                    </Transition>

                    <!-- Info box -->
                    <div
                        v-if="!youtubePreview"
                        class="rounded-xl bg-gray-50 dark:bg-gray-800/50 p-4 border border-gray-200 dark:border-gray-700"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0"
                            >
                                <AlertTriangle
                                    :size="16"
                                    class="text-blue-500 dark:text-blue-400"
                                />
                            </div>
                            <div class="text-sm">
                                <p
                                    class="font-medium text-gray-900 dark:text-white"
                                >
                                    Jak to dziala?
                                </p>
                                <ul
                                    class="mt-2 space-y-1 text-gray-500 dark:text-gray-400 font-light"
                                >
                                    <li>
                                        Pobieramy automatyczne napisy
                                        (transkrypcje) z filmu
                                    </li>
                                    <li>
                                        Czyścimy tekst i usuwamy znaczniki
                                        czasowe
                                    </li>
                                    <li>
                                        Generujemy materialy tak jak z PDF-a
                                    </li>
                                    <li
                                        class="text-amber-600 dark:text-amber-400"
                                    >
                                        Film musi miec wlaczone napisy (auto lub
                                        reczne)
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     GENERATION OPTIONS (shared)
                     ========================================== -->
                <div v-if="hasContent" class="space-y-4">
                    <p
                        class="text-sm font-medium text-gray-900 dark:text-white"
                    >
                        Co wygenerowac?
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <!-- Streszczenie -->
                        <button
                            type="button"
                            @click="
                                form.generate_summary = !form.generate_summary
                            "
                            :class="[
                                'relative rounded-xl border-2 p-4 text-left transition-all',
                                form.generate_summary
                                    ? 'border-blue-400 bg-blue-50 dark:bg-blue-900/30'
                                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600',
                            ]"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    :class="[
                                        'rounded-full w-10 h-10 flex items-center justify-center',
                                        form.generate_summary
                                            ? 'bg-blue-100 dark:bg-blue-900/50'
                                            : 'bg-gray-100 dark:bg-gray-700',
                                    ]"
                                >
                                    <FileText
                                        :size="20"
                                        :class="
                                            form.generate_summary
                                                ? 'text-blue-600 dark:text-blue-400'
                                                : 'text-gray-500 dark:text-gray-400'
                                        "
                                    />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        Streszczenie
                                    </p>
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        ~30s
                                    </p>
                                </div>
                                <CheckCircle2
                                    v-if="form.generate_summary"
                                    :size="20"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                        </button>

                        <!-- Fiszki -->
                        <button
                            type="button"
                            @click="
                                form.generate_flashcards =
                                    !form.generate_flashcards
                            "
                            :class="[
                                'relative rounded-xl border-2 p-4 text-left transition-all',
                                form.generate_flashcards
                                    ? 'border-purple-400 bg-purple-50 dark:bg-purple-900/30'
                                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600',
                            ]"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    :class="[
                                        'rounded-full w-10 h-10 flex items-center justify-center',
                                        form.generate_flashcards
                                            ? 'bg-purple-100 dark:bg-purple-900/50'
                                            : 'bg-gray-100 dark:bg-gray-700',
                                    ]"
                                >
                                    <Brain
                                        :size="20"
                                        :class="
                                            form.generate_flashcards
                                                ? 'text-purple-600 dark:text-purple-400'
                                                : 'text-gray-500 dark:text-gray-400'
                                        "
                                    />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        Fiszki
                                    </p>
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        ~1-2 min
                                    </p>
                                </div>
                                <CheckCircle2
                                    v-if="form.generate_flashcards"
                                    :size="20"
                                    class="text-purple-600 dark:text-purple-400"
                                />
                            </div>
                        </button>

                        <!-- Quiz -->
                        <button
                            type="button"
                            @click="form.generate_quiz = !form.generate_quiz"
                            :class="[
                                'relative rounded-xl border-2 p-4 text-left transition-all',
                                form.generate_quiz
                                    ? 'border-orange-400 bg-orange-50 dark:bg-orange-900/30'
                                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600',
                            ]"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    :class="[
                                        'rounded-full w-10 h-10 flex items-center justify-center',
                                        form.generate_quiz
                                            ? 'bg-orange-100 dark:bg-orange-900/50'
                                            : 'bg-gray-100 dark:bg-gray-700',
                                    ]"
                                >
                                    <Zap
                                        :size="20"
                                        :class="
                                            form.generate_quiz
                                                ? 'text-orange-600 dark:text-orange-400'
                                                : 'text-gray-500 dark:text-gray-400'
                                        "
                                    />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        Quiz
                                    </p>
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        ~1-2 min
                                    </p>
                                </div>
                                <CheckCircle2
                                    v-if="form.generate_quiz"
                                    :size="20"
                                    class="text-orange-600 dark:text-orange-400"
                                />
                            </div>
                        </button>

                        <!-- Podcast -->
                        <button
                            type="button"
                            @click="
                                form.generate_podcast = !form.generate_podcast
                            "
                            :class="[
                                'relative rounded-xl border-2 p-4 text-left transition-all',
                                form.generate_podcast
                                    ? 'border-emerald-400 bg-emerald-50 dark:bg-emerald-900/30'
                                    : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600',
                            ]"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    :class="[
                                        'rounded-full w-10 h-10 flex items-center justify-center',
                                        form.generate_podcast
                                            ? 'bg-emerald-100 dark:bg-emerald-900/50'
                                            : 'bg-gray-100 dark:bg-gray-700',
                                    ]"
                                >
                                    <Mic
                                        :size="20"
                                        :class="
                                            form.generate_podcast
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-gray-500 dark:text-gray-400'
                                        "
                                    />
                                </div>
                                <div class="flex-1">
                                    <p
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        Podcast
                                    </p>
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        ~3-5 min
                                    </p>
                                </div>
                                <CheckCircle2
                                    v-if="form.generate_podcast"
                                    :size="20"
                                    class="text-emerald-600 dark:text-emerald-400"
                                />
                            </div>
                        </button>
                    </div>

                    <!-- Summary options -->
                    <div
                        v-if="form.generate_summary"
                        class="rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-4 space-y-3"
                    >
                        <p
                            class="text-sm font-medium text-gray-900 dark:text-white"
                        >
                            Dlugosc streszczenia
                        </p>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button
                                v-for="type in [
                                    {
                                        value: 'short',
                                        label: 'Krotkie',
                                        desc: '1-2 strony',
                                    },
                                    {
                                        value: 'medium',
                                        label: 'Srednie',
                                        desc: '3-5 stron',
                                    },
                                    {
                                        value: 'long',
                                        label: 'Szczegolowe',
                                        desc: '6+ stron',
                                    },
                                ]"
                                :key="type.value"
                                type="button"
                                @click="form.summary_type = type.value"
                                :class="[
                                    'rounded-lg border-2 p-3 text-left transition-all',
                                    form.summary_type === type.value
                                        ? 'border-indigo-500 bg-white dark:bg-gray-800'
                                        : 'border-transparent bg-white/50 dark:bg-gray-700/50 hover:bg-white dark:hover:bg-gray-700',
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

                    <!-- Flashcards options -->
                    <div
                        v-if="form.generate_flashcards"
                        class="rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-4 space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                Liczba fiszek
                            </p>
                            <span
                                class="text-sm font-semibold text-indigo-600 dark:text-indigo-400"
                                >{{ form.flashcard_count }}</span
                            >
                        </div>
                        <input
                            type="range"
                            v-model.number="form.flashcard_count"
                            min="5"
                            max="50"
                            step="5"
                            class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-indigo-600"
                        />
                        <div
                            class="flex justify-between text-xs text-gray-400 dark:text-gray-500"
                        >
                            <span>5</span>
                            <span>25</span>
                            <span>50</span>
                        </div>
                    </div>

                    <!-- Quiz options -->
                    <div
                        v-if="form.generate_quiz"
                        class="rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-4 space-y-3"
                    >
                        <div class="flex items-center justify-between">
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                Liczba pytan
                            </p>
                            <span
                                class="text-sm font-semibold text-orange-600 dark:text-orange-400"
                                >{{ form.quiz_question_count }}</span
                            >
                        </div>
                        <input
                            type="range"
                            v-model.number="form.quiz_question_count"
                            min="5"
                            max="30"
                            step="5"
                            class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-orange-500"
                        />
                        <div
                            class="flex justify-between text-xs text-gray-400 dark:text-gray-500"
                        >
                            <span>5</span>
                            <span>15</span>
                            <span>30</span>
                        </div>
                    </div>

                    <!-- Info -->
                    <p
                        v-if="hasSelectedOptions"
                        class="text-xs text-gray-500 dark:text-gray-400 font-light"
                    >
                        Materialy generuja sie w tle. Mozesz opuscic strone po
                        wyslaniu.
                    </p>
                </div>

                <!-- Submit -->
                <button
                    v-if="hasContent"
                    type="submit"
                    :disabled="!canSubmit"
                    :class="[
                        'w-full flex items-center justify-center gap-2 rounded-xl px-6 py-4 text-base font-semibold transition-all',
                        canSubmit
                            ? activeTab === 'youtube'
                                ? 'bg-red-600 text-white hover:bg-red-700'
                                : 'bg-indigo-600 text-white hover:bg-indigo-700'
                            : 'bg-gray-200 dark:bg-gray-700 text-gray-400 dark:text-gray-500 cursor-not-allowed',
                    ]"
                >
                    <Loader
                        v-if="form.processing"
                        :size="20"
                        class="animate-spin"
                    />
                    <template v-else>
                        <Youtube v-if="activeTab === 'youtube'" :size="20" />
                        Generuj materialy
                    </template>
                </button>
            </form>
        </div>
    </DashboardLayout>
</template>
