<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import {
    Download,
    ZoomIn,
    ZoomOut,
    Maximize2,
    Minimize2,
    RotateCw,
    FileIcon,
    Move,
    Youtube,
    Clock,
    User,
    FileText,
    ExternalLink,
    Sparkles,
} from "lucide-vue-next";

const props = defineProps({
    upload: Object,
});

const zoom = ref(100);
const isFullscreen = ref(false);
const isLoading = ref(true);

const isPdf = computed(() => props.upload.mime_type === "application/pdf");
const isImage = computed(() => props.upload.mime_type?.startsWith("image/"));
const isYouTube = computed(() => props.upload.source_type === "youtube");

// YouTube computed values
const youtubeEmbedUrl = computed(() => {
    if (!isYouTube.value || !props.upload.youtube_video_id) return null;
    return `https://www.youtube.com/embed/${props.upload.youtube_video_id}`;
});

const youtubeWatchUrl = computed(() => {
    if (!isYouTube.value || !props.upload.youtube_video_id) return null;
    return `https://www.youtube.com/watch?v=${props.upload.youtube_video_id}`;
});

const youtubeDuration = computed(() => {
    if (!props.upload.youtube_duration) return null;
    const seconds = props.upload.youtube_duration;
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    if (minutes >= 60) {
        const hours = Math.floor(minutes / 60);
        const remainingMinutes = minutes % 60;
        return `${hours}:${String(remainingMinutes).padStart(2, "0")}:${String(remainingSeconds).padStart(2, "0")}`;
    }
    return `${minutes}:${String(remainingSeconds).padStart(2, "0")}`;
});

const transcriptionWordCount = computed(() => {
    if (!props.upload.content_text) return 0;
    return props.upload.content_text.split(/\s+/).filter(Boolean).length;
});

const zoomIn = () => {
    if (zoom.value < 200) zoom.value += 20;
};
const zoomOut = () => {
    if (zoom.value > 40) zoom.value -= 20;
};
const resetZoom = () => (zoom.value = 100);
const toggleFullscreen = () => {
    isFullscreen.value = !isFullscreen.value;
    if (!isFullscreen.value) resetZoom();
};

const onWheel = (e) => {
    if (e.ctrlKey || e.metaKey) {
        e.preventDefault();
        e.deltaY < 0 ? zoomIn() : zoomOut();
    }
};

const handleKeydown = (e) => {
    if (!isFullscreen.value) return;
    if (e.key === "Escape") isFullscreen.value = false;
    if (e.key === "+" || e.key === "=") zoomIn();
    if (e.key === "-") zoomOut();
    if (e.key === "0") resetZoom();
};

onMounted(() => window.addEventListener("keydown", handleKeydown));
onUnmounted(() => window.removeEventListener("keydown", handleKeydown));
</script>

<template>
    <div class="h-full flex flex-col">
        <!-- Fullscreen Overlay (tylko dla plikow) -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition-opacity duration-150"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-150"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isFullscreen && !isYouTube"
                    class="fixed inset-0 z-50 bg-black flex flex-col"
                    @wheel="onWheel"
                >
                    <div
                        class="flex items-center justify-between px-4 py-3 bg-black/80"
                    >
                        <span class="text-white/80 text-sm truncate max-w-md">{{
                            upload.ai_title || upload.filename
                        }}</span>
                        <div class="flex items-center gap-1">
                            <button
                                @click="zoomOut"
                                class="p-2 rounded-lg hover:bg-white/10 text-white/70"
                            >
                                <ZoomOut :size="18" />
                            </button>
                            <span class="text-white/70 text-xs w-12 text-center"
                                >{{ zoom }}%</span
                            >
                            <button
                                @click="zoomIn"
                                class="p-2 rounded-lg hover:bg-white/10 text-white/70"
                            >
                                <ZoomIn :size="18" />
                            </button>
                            <div class="w-px h-5 bg-white/20 mx-2"></div>
                            <button
                                @click="resetZoom"
                                class="p-2 rounded-lg hover:bg-white/10 text-white/70"
                            >
                                <RotateCw :size="16" />
                            </button>
                            <button
                                @click="toggleFullscreen"
                                class="p-2 rounded-lg hover:bg-white/10 text-white/70"
                            >
                                <Minimize2 :size="18" />
                            </button>
                        </div>
                    </div>
                    <div
                        class="flex-1 overflow-auto flex items-center justify-center p-4"
                    >
                        <img
                            v-if="isImage"
                            :src="`/uploads/${upload.id}/preview`"
                            :alt="upload.filename"
                            class="max-w-none select-none transition-transform duration-150"
                            :style="{ transform: `scale(${zoom / 100})` }"
                            draggable="false"
                        />
                        <iframe
                            v-else-if="isPdf"
                            :src="`/uploads/${upload.id}/preview`"
                            class="bg-white rounded transition-transform duration-150"
                            :style="{
                                width: `${zoom}vw`,
                                height: '90vh',
                                maxWidth: '95vw',
                            }"
                        />
                    </div>
                    <div class="text-center py-2 text-white/40 text-xs">
                        Ctrl+Scroll = zoom | Esc = zamknij
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- YouTube View -->
        <div
            v-if="isYouTube"
            class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
        >
            <!-- YouTube Header -->
            <div
                class="flex items-center justify-between px-3 py-2 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <div class="flex items-center gap-2">
                    <Youtube :size="14" class="text-red-500" />
                    <span
                        class="text-xs font-medium text-gray-600 dark:text-gray-300"
                        >YouTube</span
                    >
                </div>
                <a
                    :href="youtubeWatchUrl"
                    target="_blank"
                    rel="noopener"
                    class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 hover:text-red-500 dark:hover:text-red-400 transition-colors"
                >
                    <ExternalLink :size="12" />
                    Otworz na YouTube
                </a>
            </div>

            <!-- YouTube Player -->
            <div class="relative aspect-video bg-black flex-shrink-0">
                <iframe
                    v-if="youtubeEmbedUrl"
                    :src="youtubeEmbedUrl"
                    class="absolute inset-0 w-full h-full"
                    frameborder="0"
                    allow="
                        accelerometer;
                        autoplay;
                        clipboard-write;
                        encrypted-media;
                        gyroscope;
                        picture-in-picture;
                    "
                    allowfullscreen
                    @load="isLoading = false"
                ></iframe>
                <div
                    v-if="isLoading"
                    class="absolute inset-0 flex items-center justify-center bg-gray-900"
                >
                    <div class="animate-pulse">
                        <Youtube :size="48" class="text-red-500/50" />
                    </div>
                </div>
            </div>

            <!-- YouTube Stats & Info -->
            <div class="p-4 space-y-4 overflow-y-auto flex-1">
                <!-- Stats Row -->
                <div class="flex flex-wrap gap-4">
                    <div
                        v-if="youtubeDuration"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700"
                    >
                        <Clock
                            :size="16"
                            class="text-gray-500 dark:text-gray-400"
                        />
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Czas trwania
                            </p>
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                {{ youtubeDuration }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="transcriptionWordCount > 0"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700"
                    >
                        <FileText
                            :size="16"
                            class="text-gray-500 dark:text-gray-400"
                        />
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Slow w transkrypcji
                            </p>
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                {{ transcriptionWordCount.toLocaleString() }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="upload.youtube_channel"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-700"
                    >
                        <User
                            :size="16"
                            class="text-gray-500 dark:text-gray-400"
                        />
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Kanal
                            </p>
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                {{ upload.youtube_channel }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- AI Info Box -->
                <div
                    class="rounded-xl bg-gradient-to-r from-indigo-50 to-purple-50 dark:from-indigo-900/20 dark:to-purple-900/20 border border-indigo-200 dark:border-indigo-800 p-4"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center flex-shrink-0"
                        >
                            <Sparkles
                                :size="20"
                                class="text-indigo-600 dark:text-indigo-400"
                            />
                        </div>
                        <div>
                            <h4
                                class="text-sm font-medium text-gray-900 dark:text-white"
                            >
                                Material z transkrypcji wideo
                            </h4>
                            <p
                                class="mt-1 text-sm text-gray-600 dark:text-gray-400 font-light"
                            >
                                Ten material zostal wygenerowany na podstawie
                                automatycznej transkrypcji z YouTube. Oryginalne
                                napisy zostaly przetworzone przez AI, aby
                                stworzyc czytelna notatke, fiszki i quizy.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Transcription Preview (collapsed by default) -->
                <details class="group" v-if="upload.content_text">
                    <summary
                        class="cursor-pointer text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors flex items-center gap-2"
                    >
                        <FileText :size="14" />
                        Podglad oryginalnej transkrypcji
                        <span
                            class="text-xs text-gray-400 dark:text-gray-500 font-light ml-auto"
                            >kliknij, aby rozwinac</span
                        >
                    </summary>
                    <div
                        class="mt-3 p-4 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 max-h-64 overflow-y-auto"
                    >
                        <p
                            class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap font-light leading-relaxed"
                        >
                            {{ upload.content_text }}
                        </p>
                    </div>
                </details>
            </div>
        </div>

        <!-- File View (Original) -->
        <div
            v-else
            class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
        >
            <!-- Compact Toolbar -->
            <div
                class="flex items-center justify-between px-2.5 sm:px-3 py-2 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <FileIcon
                        :size="12"
                        class="sm:w-3.5 sm:h-3.5 text-gray-500 dark:text-gray-400"
                    />
                    <span
                        class="text-[10px] sm:text-xs font-medium text-gray-600 dark:text-gray-300"
                        >{{ isPdf ? "PDF" : isImage ? "Obraz" : "Plik" }}</span
                    >
                </div>
                <div class="flex items-center gap-0.5 sm:gap-1">
                    <button
                        @click="zoomOut"
                        class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400"
                    >
                        <ZoomOut :size="14" />
                    </button>
                    <span
                        class="text-[10px] sm:text-xs w-8 sm:w-10 text-center text-gray-600 dark:text-gray-300"
                        >{{ zoom }}%</span
                    >
                    <button
                        @click="zoomIn"
                        class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400"
                    >
                        <ZoomIn :size="14" />
                    </button>
                    <div
                        class="w-px h-4 bg-gray-300 dark:bg-gray-600 mx-0.5 sm:mx-1 hidden sm:block"
                    ></div>
                    <button
                        @click="toggleFullscreen"
                        class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400 hidden sm:block"
                        title="Pelny ekran"
                    >
                        <Maximize2 :size="14" />
                    </button>
                    <a
                        :href="`/uploads/${upload.id}/download`"
                        class="p-1.5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400"
                        title="Pobierz"
                        ><Download :size="14"
                    /></a>
                </div>
            </div>

            <!-- Content -->
            <div
                class="flex-1 overflow-auto bg-gray-100 dark:bg-gray-900 flex items-center justify-center"
                @wheel="onWheel"
            >
                <div
                    v-if="isLoading && isImage"
                    class="absolute inset-0 flex items-center justify-center bg-gray-100 dark:bg-gray-900"
                >
                    <div
                        class="w-20 h-20 bg-gray-200 dark:bg-gray-700 rounded animate-pulse"
                    ></div>
                </div>

                <div v-if="isPdf" class="w-full h-full">
                    <iframe
                        :src="`/uploads/${upload.id}/preview`"
                        class="w-full h-full border-none"
                        @load="isLoading = false"
                    />
                </div>

                <img
                    v-else-if="isImage"
                    :src="`/uploads/${upload.id}/preview`"
                    :alt="upload.filename"
                    class="max-w-full max-h-full object-contain transition-transform duration-150 select-none"
                    :style="{ transform: `scale(${zoom / 100})` }"
                    draggable="false"
                    @load="isLoading = false"
                />

                <div v-else class="text-center py-8 px-4">
                    <FileIcon
                        :size="32"
                        class="mx-auto mb-3 text-gray-300 dark:text-gray-600"
                    />
                    <p class="text-gray-500 dark:text-gray-400 text-sm mb-3">
                        Brak podgladu
                    </p>
                    <a
                        :href="`/uploads/${upload.id}/download`"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700"
                    >
                        <Download :size="14" />
                        Pobierz
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
