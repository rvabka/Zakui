<script setup>
import { ref, computed, provide, onMounted, onUnmounted } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import {
    LayoutDashboard,
    Plus,
    Library,
    LogOut,
    Menu,
    X,
    ChevronDown,
    FileText,
    Brain,
    Zap,
    PanelLeftOpen,
    Clock,
    Play,
    Pause,
    Music,
    Calendar,
    Volume2,
    VolumeX,
    Minus,
    Folder,
    FolderPlus,
    Trophy,
    Trash2,
    MoreVertical,
    Pencil,
    Mic,
} from "lucide-vue-next";
import Modal from "@/Components/Modal.vue";
import ThemeToggle from "@/Components/ThemeToggle.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import GlobalAudioPlayer from "@/Components/GlobalAudioPlayer.vue";
import { useTimerStore } from "@/stores/timerStore.js";
import { useAudioStore } from "@/stores/audioStore.js";
import { useDarkMode } from "@/Composables/useDarkMode";

const page = usePage();
const toast = useToast();
const timerStore = useTimerStore();
const audioStore = useAudioStore();
const { isDark } = useDarkMode();

const sidebarOpen = ref(false);
const libraryOpen = ref(true);
const foldersOpen = ref(true);
const desktopSidebarCollapsed = ref(false);
const showTimerPopup = ref(false);
const showFolderModal = ref(false);
const newFolderName = ref("");
const creatingFolder = ref(false);

// Folder management
const folderMenuOpen = ref(null);
const showDeleteFolderModal = ref(false);
const folderToDelete = ref(null);
const deletingFolder = ref(false);
const showEditFolderModal = ref(false);
const folderToEdit = ref(null);
const editFolderName = ref("");
const editingFolder = ref(false);

// Timer State
const timerActive = ref(false);
const timerTime = ref(25 * 60);
const timerMode = ref("focus");
const customMinutes = ref(25);
const focusStartMinutes = ref(25); // Track original focus duration for saving
let timerInterval = null;

// Music State (using unified audio store)
const isMusicPlaying = ref(false);
const musicVolume = ref(audioStore.getLofiVolume());

const timerModes = [
    { id: "focus", label: "Focus", minutes: 25 },
    { id: "short", label: "Przerwa", minutes: 5 },
    { id: "long", label: "Długa", minutes: 15 },
];

// Save completed focus session to database
const saveFocusSession = async (minutes) => {
    router.post(
        "/study-sessions/complete-focus",
        { upload_id: null, minutes },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () =>
                toast.success(`🎉 Sesja ukończona! +${minutes} min`),
            onError: () => console.error("Failed to save session"),
        },
    );
};

onMounted(() => {
    syncFromStore();
    timerStore.onStateChange(syncFromStore);
    // Subscribe to audio store for Lofi state
    audioStore.subscribe((state) => {
        isMusicPlaying.value =
            state.currentSource === "lofi" && state.isPlaying;
        musicVolume.value = state.lofiVolume;
    });
    document.addEventListener("click", handleClickOutside);
});

const handleClickOutside = (e) => {
    const popup = document.getElementById("timer-popup");
    if (showTimerPopup.value && popup && !popup.contains(e.target)) {
        showTimerPopup.value = false;
    }
    // Close folder menu when clicking outside
    if (folderMenuOpen.value !== null) {
        const target = e.target;
        if (!target.closest(".group.relative")) {
            folderMenuOpen.value = null;
        }
    }
};

const syncFromStore = () => {
    const stored = timerStore.loadState();
    timerMode.value = stored.mode;
    timerTime.value = stored.remainingSeconds;
    customMinutes.value = Math.ceil(stored.remainingSeconds / 60);
    const wasRunning = timerActive.value;
    timerActive.value = stored.isRunning && stored.remainingSeconds > 0;
    if (timerActive.value && !wasRunning) startTimerInterval();
    else if (!timerActive.value && wasRunning) clearInterval(timerInterval);
};

const startTimerInterval = () => {
    if (timerInterval) clearInterval(timerInterval);
    timerInterval = setInterval(() => {
        const stored = timerStore.loadState();
        if (stored.isRunning && stored.remainingSeconds > 0) {
            timerTime.value = stored.remainingSeconds;
        } else if (stored.remainingSeconds <= 0) {
            clearInterval(timerInterval);
            timerActive.value = false;

            // Save session to database when focus timer completes
            if (timerMode.value === "focus") {
                saveFocusSession(focusStartMinutes.value);
            }

            // Switch to next mode
            const nextMode = timerMode.value === "focus" ? "short" : "focus";
            setTimerMode(nextMode);

            // Play notification sound
            try {
                new Audio(
                    "https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3",
                ).play();
            } catch {}
        }
    }, 1000);
};

const toggleTimer = () => {
    if (timerActive.value) {
        clearInterval(timerInterval);
        timerActive.value = false;
        timerStore.pauseTimer(timerTime.value, timerMode.value);
    } else {
        // Track the starting minutes for focus sessions
        if (timerMode.value === "focus") {
            focusStartMinutes.value = Math.ceil(timerTime.value / 60);
        }
        timerActive.value = true;
        timerStore.startTimer(timerMode.value, timerTime.value);
        startTimerInterval();
    }
};

const setTimerMode = (mode) => {
    const m = timerModes.find((t) => t.id === mode);
    timerMode.value = mode;
    timerTime.value = m.minutes * 60;
    customMinutes.value = m.minutes;
    focusStartMinutes.value = m.minutes;
    clearInterval(timerInterval);
    timerActive.value = false;
    timerStore.resetTimer(mode, m.minutes * 60);
};

const setCustomTime = (mins) => {
    customMinutes.value = Math.max(1, Math.min(120, parseInt(mins) || 25));
    timerTime.value = customMinutes.value * 60;
    focusStartMinutes.value = customMinutes.value;
    clearInterval(timerInterval);
    timerActive.value = false;
    timerStore.resetTimer("focus", customMinutes.value * 60);
};

// ✅ Updated to use unified audioStore for Lofi music
const toggleMusic = () => {
    audioStore.toggleLofi();
};

const setVolume = (v) => {
    musicVolume.value = parseFloat(v);
    audioStore.setLofiVolume(musicVolume.value);
};

const formatTime = (s) =>
    `${Math.floor(s / 60)
        .toString()
        .padStart(2, "0")}:${(s % 60).toString().padStart(2, "0")}`;
const toggleDesktopSidebar = () =>
    (desktopSidebarCollapsed.value = !desktopSidebarCollapsed.value);

provide("desktopSidebarState", {
    isCollapsed: desktopSidebarCollapsed,
    toggle: toggleDesktopSidebar,
    setCollapsed: (v) => (desktopSidebarCollapsed.value = v),
});

const isActive = (href) => {
    if (href === "/dashboard") return page.url === "/dashboard";
    if (href === "/calendar") return page.url === "/calendar";
    return page.url.startsWith(href);
};

const navigation = [
    { name: "Pulpit", href: "/dashboard", icon: LayoutDashboard },
];

const libraryItems = computed(() => {
    const stats = page.props.sidebarStats || {};
    return [
        {
            name: "Materiały",
            href: "/uploads",
            icon: FileText,
            count: stats.uploads || 0,
        },
        {
            name: "Streszczenia",
            href: "/summaries",
            icon: FileText,
            count: stats.summaries || 0,
        },
        {
            name: "Fiszki",
            href: "/flashcards",
            icon: Brain,
            count: stats.flashcards || 0,
        },
        {
            name: "Quizy",
            href: "/quizzes",
            icon: Zap,
            count: stats.quizzes || 0,
        },
        {
            name: "Podcasty",
            href: "/podcasts",
            icon: Mic,
            count: stats.podcasts || 0,
        },
    ];
});

const folders = computed(() => page.props.sidebarStats?.folders || []);
const user = computed(() => page.props.auth.user);

const createFolder = async () => {
    if (!newFolderName.value.trim() || creatingFolder.value) return;
    creatingFolder.value = true;

    router.post(
        "/folders",
        { name: newFolderName.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Folder utworzony!");
                showFolderModal.value = false;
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

const toggleFolderMenu = (folderId, event) => {
    event.preventDefault();
    event.stopPropagation();
    folderMenuOpen.value = folderMenuOpen.value === folderId ? null : folderId;
};

const closeFolderMenu = () => {
    folderMenuOpen.value = null;
};

const openDeleteFolderModal = (folder) => {
    folderToDelete.value = folder;
    showDeleteFolderModal.value = true;
    folderMenuOpen.value = null;
};

const deleteFolder = async () => {
    if (!folderToDelete.value || deletingFolder.value) return;
    deletingFolder.value = true;

    router.delete(`/folders/${folderToDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Folder usunięty!");
            showDeleteFolderModal.value = false;
            folderToDelete.value = null;
            deletingFolder.value = false;
        },
        onError: () => {
            toast.error("Błąd usuwania folderu");
            deletingFolder.value = false;
        },
    });
};

const openEditFolderModal = (folder) => {
    folderToEdit.value = folder;
    editFolderName.value = folder.name;
    showEditFolderModal.value = true;
    folderMenuOpen.value = null;
};

const updateFolder = async () => {
    if (
        !editFolderName.value.trim() ||
        editingFolder.value ||
        !folderToEdit.value
    )
        return;
    editingFolder.value = true;

    router.put(
        `/folders/${folderToEdit.value.id}`,
        { name: editFolderName.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Folder zaktualizowany!");
                showEditFolderModal.value = false;
                folderToEdit.value = null;
                editFolderName.value = "";
                editingFolder.value = false;
            },
            onError: () => {
                toast.error("Błąd aktualizacji folderu");
                editingFolder.value = false;
            },
        },
    );
};

onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
    document.removeEventListener("click", handleClickOutside);
});

defineExpose({ toggleDesktopSidebar, desktopSidebarCollapsed });
</script>

<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 flex">
        <div
            v-show="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-sm lg:hidden"
        ></div>

        <!-- Mobile sidebar -->
        <div
            :class="[
                'fixed inset-y-0 left-0 z-50 w-72 transform bg-white dark:bg-gray-800 shadow-2xl transition-transform duration-300 lg:hidden',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-full flex-col">
                <div
                    class="flex items-center justify-between border-b dark:border-gray-700 px-6 py-5"
                >
                    <img
                        src="../../assets/images/ZakuiLogo.png"
                        alt="Zakui"
                        class="h-8 w-auto dark:brightness-110"
                    />
                    <button
                        @click="sidebarOpen = false"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700"
                    >
                        <X :size="20" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-2">
                    <AddMaterialButton variant="sidebar" />

                    <nav class="space-y-1">
                        <template v-for="item in navigation" :key="item.name">
                            <Link
                                :href="item.href"
                                :class="[
                                    isActive(item.href)
                                        ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-indigo-400'
                                        : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                                    'group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium',
                                ]"
                            >
                                <component
                                    :is="item.icon"
                                    :size="20"
                                    :class="[
                                        isActive(item.href)
                                            ? 'text-gray-900 dark:text-indigo-400'
                                            : 'text-gray-400 dark:text-gray-500',
                                    ]"
                                />{{ item.name }}
                            </Link>
                        </template>

                        <div>
                            <button
                                @click="libraryOpen = !libraryOpen"
                                class="group flex items-center justify-between w-full rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                            >
                                <div class="flex items-center gap-3">
                                    <Library
                                        :size="20"
                                        class="text-gray-400 dark:text-gray-500"
                                    /><span>Biblioteka</span>
                                </div>
                                <ChevronDown
                                    :size="16"
                                    :class="[
                                        'text-gray-400 dark:text-gray-500 transition-transform',
                                        libraryOpen ? 'rotate-180' : '',
                                    ]"
                                />
                            </button>
                            <div
                                v-show="libraryOpen"
                                class="mt-1 ml-9 space-y-1"
                            >
                                <Link
                                    v-for="item in libraryItems"
                                    :key="item.name"
                                    :href="item.href"
                                    :class="[
                                        isActive(item.href)
                                            ? 'text-gray-900 dark:text-indigo-400 font-medium'
                                            : 'text-gray-600 dark:text-gray-300',
                                        'flex items-center justify-between rounded-lg px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700',
                                    ]"
                                >
                                    <span class="flex items-center gap-2">
                                        {{ item.name }}
                                        <span
                                            v-if="item.badge"
                                            class="inline-flex items-center rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 px-1.5 py-0.5 text-[9px] font-bold text-white"
                                        >
                                            {{ item.badge }}
                                        </span>
                                    </span>
                                    <span
                                        class="text-xs text-gray-400 dark:text-gray-500"
                                        >{{ item.count }}</span
                                    >
                                </Link>
                            </div>
                        </div>

                        <!-- Folders -->
                        <div v-if="folders.length > 0 || true">
                            <button
                                @click="foldersOpen = !foldersOpen"
                                class="group flex items-center justify-between w-full rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                            >
                                <div class="flex items-center gap-3">
                                    <Folder
                                        :size="20"
                                        class="text-gray-400 dark:text-gray-500"
                                    /><span>Foldery</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button
                                        @click.stop="showFolderModal = true"
                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-600 rounded"
                                    >
                                        <FolderPlus
                                            :size="14"
                                            class="text-gray-400 dark:text-gray-500"
                                        />
                                    </button>
                                    <ChevronDown
                                        :size="16"
                                        :class="[
                                            'text-gray-400 dark:text-gray-500 transition-transform',
                                            foldersOpen ? 'rotate-180' : '',
                                        ]"
                                    />
                                </div>
                            </button>
                            <div
                                v-show="foldersOpen"
                                class="mt-1 ml-9 space-y-1"
                            >
                                <div
                                    v-for="folder in folders"
                                    :key="folder.id"
                                    class="group relative flex items-center justify-between rounded-lg px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-gray-700"
                                >
                                    <Link
                                        :href="`/uploads?folder=${folder.id}`"
                                        class="flex items-center gap-2 flex-1 min-w-0"
                                    >
                                        <div
                                            class="w-2 h-2 rounded-full flex-shrink-0"
                                            :style="{
                                                backgroundColor: folder.color,
                                            }"
                                        ></div>
                                        <span class="truncate">{{
                                            folder.name
                                        }}</span>
                                    </Link>
                                    <div class="flex items-center gap-1">
                                        <button
                                            @click="
                                                toggleFolderMenu(
                                                    folder.id,
                                                    $event,
                                                )
                                            "
                                            class="p-1 rounded opacity-0 group-hover:opacity-100 hover:bg-gray-200 dark:hover:bg-gray-600 transition-opacity"
                                        >
                                            <MoreVertical
                                                :size="14"
                                                class="text-gray-400"
                                            />
                                        </button>
                                        <span
                                            class="text-xs text-gray-400 dark:text-gray-500"
                                            >{{ folder.uploads_count }}</span
                                        >
                                    </div>
                                    <!-- Folder context menu -->
                                    <div
                                        v-if="folderMenuOpen === folder.id"
                                        class="absolute right-0 top-full z-50 mt-1 w-36 bg-white dark:bg-gray-800 rounded-lg shadow-lg border dark:border-gray-700 py-1"
                                    >
                                        <button
                                            @click="openEditFolderModal(folder)"
                                            class="w-full flex items-center gap-2 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700"
                                        >
                                            <Pencil :size="14" />
                                            Edytuj
                                        </button>
                                        <button
                                            @click="
                                                openDeleteFolderModal(folder)
                                            "
                                            class="w-full flex items-center gap-2 px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20"
                                        >
                                            <Trash2 :size="14" />
                                            Usuń
                                        </button>
                                    </div>
                                </div>
                                <button
                                    v-if="folders.length === 0"
                                    @click="showFolderModal = true"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-400 dark:text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400"
                                >
                                    + Utwórz pierwszy folder
                                </button>
                            </div>
                        </div>

                        <Link
                            href="/calendar"
                            :class="[
                                isActive('/calendar')
                                    ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                                    : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                                'group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium',
                            ]"
                        >
                            <Calendar
                                :size="20"
                                :class="[
                                    isActive('/calendar')
                                        ? 'text-gray-900 dark:text-white'
                                        : 'text-gray-400 dark:text-gray-500',
                                ]"
                            />Kalendarz
                        </Link>
                    </nav>
                </div>

                <!-- Timer + Music (Mobile) -->
                <div class="border-t dark:border-gray-700 p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <div
                            class="flex-1 flex items-center justify-between p-3 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl"
                        >
                            <div class="flex items-center gap-2">
                                <Clock
                                    :size="18"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                                <span
                                    class="text-lg font-mono font-bold text-gray-900 dark:text-white"
                                    >{{ formatTime(timerTime) }}</span
                                >
                            </div>
                            <button
                                @click="toggleTimer"
                                class="p-2 rounded-lg"
                                :class="
                                    timerActive
                                        ? 'bg-indigo-200 dark:bg-indigo-700 text-indigo-700 dark:text-indigo-200'
                                        : 'bg-indigo-600 text-white'
                                "
                            >
                                <component
                                    :is="timerActive ? Pause : Play"
                                    :size="16"
                                />
                            </button>
                        </div>
                        <button
                            @click="toggleMusic"
                            class="p-3 rounded-xl"
                            :class="
                                isMusicPlaying
                                    ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400'
                            "
                        >
                            <Music :size="18" />
                        </button>
                    </div>
                </div>

                <div class="border-t dark:border-gray-700 p-4">
                    <Link
                        :href="route('profile.edit')"
                        class="flex items-center gap-3 mb-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 font-semibold text-sm"
                        >
                            {{ user.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white truncate"
                            >
                                {{ user.name }}
                            </p>
                        </div>
                    </Link>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400"
                    >
                        <LogOut
                            :size="20"
                            class="text-gray-400 dark:text-gray-500 group-hover:text-red-600 dark:group-hover:text-red-400"
                        />Wyloguj
                    </Link>
                </div>
            </div>
        </div>

        <!-- Desktop sidebar -->
        <div
            :class="[
                'hidden lg:fixed lg:inset-y-0 lg:left-0 lg:flex lg:flex-col lg:border-r lg:border-gray-200 dark:lg:border-gray-700 lg:bg-white dark:lg:bg-gray-800 transition-all duration-300',
                desktopSidebarCollapsed
                    ? 'lg:w-0 lg:overflow-hidden lg:border-none'
                    : 'lg:w-80',
            ]"
        >
            <Link
                href="/dashboard"
                class="flex items-center justify-center px-2 py-4 border-b dark:border-gray-700 whitespace-nowrap flex-shrink-0"
            >
                <img
                    src="../../assets/images/ZakuiLogo.png"
                    alt="Zakui"
                    class="h-16 w-auto dark:brightness-110"
                />
            </Link>

            <div class="flex-1 overflow-y-auto min-h-0">
                <div class="p-4 space-y-2 whitespace-nowrap">
                    <AddMaterialButton variant="sidebar" />

                    <nav class="space-y-1">
                        <template v-for="item in navigation" :key="item.name">
                            <Link
                                :href="item.href"
                                :class="[
                                    isActive(item.href)
                                        ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-indigo-400'
                                        : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                                    'group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium',
                                ]"
                            >
                                <component
                                    :is="item.icon"
                                    :size="20"
                                    :class="[
                                        isActive(item.href)
                                            ? 'text-gray-900 dark:text-indigo-400'
                                            : 'text-gray-400 dark:text-gray-500',
                                    ]"
                                />{{ item.name }}
                            </Link>
                        </template>

                        <div>
                            <button
                                @click="libraryOpen = !libraryOpen"
                                class="group flex items-center justify-between w-full rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                            >
                                <div class="flex items-center gap-3">
                                    <Library
                                        :size="20"
                                        class="text-gray-400 dark:text-gray-500"
                                    /><span>Biblioteka</span>
                                </div>
                                <ChevronDown
                                    :size="16"
                                    :class="[
                                        'text-gray-400 dark:text-gray-500 transition-transform',
                                        libraryOpen ? 'rotate-180' : '',
                                    ]"
                                />
                            </button>
                            <div
                                v-show="libraryOpen"
                                class="mt-1 ml-9 space-y-1"
                            >
                                <Link
                                    v-for="item in libraryItems"
                                    :key="item.name"
                                    :href="item.href"
                                    :class="[
                                        isActive(item.href)
                                            ? 'text-gray-900 dark:text-indigo-400 font-medium'
                                            : 'text-gray-600 dark:text-gray-300',
                                        'flex items-center justify-between rounded-lg px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700',
                                    ]"
                                >
                                    <span class="flex items-center gap-2">
                                        {{ item.name }}
                                        <span
                                            v-if="item.badge"
                                            class="inline-flex items-center rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 px-1.5 py-0.5 text-[9px] font-bold text-white"
                                        >
                                            {{ item.badge }}
                                        </span>
                                    </span>
                                    <span
                                        class="text-xs text-gray-400 dark:text-gray-500"
                                        >{{ item.count }}</span
                                    >
                                </Link>
                            </div>
                        </div>

                        <!-- Folders -->
                        <div>
                            <button
                                @click="foldersOpen = !foldersOpen"
                                class="group flex items-center justify-between w-full rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                            >
                                <div class="flex items-center gap-3">
                                    <Folder
                                        :size="20"
                                        class="text-gray-400 dark:text-gray-500"
                                    /><span>Foldery</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button
                                        @click.stop="showFolderModal = true"
                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-600 rounded"
                                    >
                                        <FolderPlus
                                            :size="14"
                                            class="text-gray-400 dark:text-gray-500"
                                        />
                                    </button>
                                    <ChevronDown
                                        :size="16"
                                        :class="[
                                            'text-gray-400 dark:text-gray-500 transition-transform',
                                            foldersOpen ? 'rotate-180' : '',
                                        ]"
                                    />
                                </div>
                            </button>
                            <div
                                v-show="foldersOpen"
                                class="mt-1 ml-9 space-y-1"
                            >
                                <div
                                    v-for="folder in folders"
                                    :key="folder.id"
                                    class="group relative flex items-center justify-between rounded-lg px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:bg-gray-50 dark:hover:bg-gray-700"
                                >
                                    <Link
                                        :href="`/uploads?folder=${folder.id}`"
                                        class="flex items-center gap-2 flex-1 min-w-0"
                                    >
                                        <div
                                            class="w-2 h-2 rounded-full flex-shrink-0"
                                            :style="{
                                                backgroundColor: folder.color,
                                            }"
                                        ></div>
                                        <span class="truncate">{{
                                            folder.name
                                        }}</span>
                                    </Link>
                                    <div class="flex items-center gap-1">
                                        <button
                                            @click="
                                                toggleFolderMenu(
                                                    folder.id,
                                                    $event,
                                                )
                                            "
                                            class="p-1 rounded opacity-0 group-hover:opacity-100 hover:bg-gray-200 dark:hover:bg-gray-600 transition-opacity"
                                        >
                                            <MoreVertical
                                                :size="14"
                                                class="text-gray-400"
                                            />
                                        </button>
                                        <span
                                            class="text-xs text-gray-400 dark:text-gray-500"
                                            >{{ folder.uploads_count }}</span
                                        >
                                    </div>
                                    <!-- Folder context menu -->
                                    <div
                                        v-if="folderMenuOpen === folder.id"
                                        class="absolute right-0 top-full z-50 mt-1 w-36 bg-white dark:bg-gray-800 rounded-lg shadow-lg border dark:border-gray-700 py-1"
                                    >
                                        <button
                                            @click="openEditFolderModal(folder)"
                                            class="w-full flex items-center gap-2 px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-all"
                                        >
                                            <Pencil :size="14" />
                                            Edytuj
                                        </button>
                                        <button
                                            @click="
                                                openDeleteFolderModal(folder)
                                            "
                                            class="w-full flex items-center gap-2 px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-all"
                                        >
                                            <Trash2 :size="14" />
                                            Usuń
                                        </button>
                                    </div>
                                </div>
                                <button
                                    v-if="folders.length === 0"
                                    @click="showFolderModal = true"
                                    class="w-full text-left px-4 py-2 text-sm text-gray-400 dark:text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400"
                                >
                                    + Utwórz pierwszy folder
                                </button>
                            </div>
                        </div>

                        <Link
                            href="/calendar"
                            :class="[
                                isActive('/calendar')
                                    ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                                    : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                                'group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium',
                            ]"
                        >
                            <Calendar
                                :size="20"
                                :class="[
                                    isActive('/calendar')
                                        ? 'text-gray-900 dark:text-white'
                                        : 'text-gray-400 dark:text-gray-500',
                                ]"
                            />Kalendarz
                        </Link>

                        <Link
                            href="/achievements"
                            :class="[
                                isActive('/achievements')
                                    ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                                    : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                                'group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium',
                            ]"
                        >
                            <Trophy
                                :size="20"
                                :class="[
                                    isActive('/achievements')
                                        ? 'text-gray-900 dark:text-white'
                                        : 'text-gray-400 dark:text-gray-500',
                                ]"
                            />Odznaki
                        </Link>
                    </nav>
                </div>

                <!-- Timer Widget with Popup (Desktop) -->
                <div
                    id="timer-popup"
                    class="border-t dark:border-gray-700 p-4 whitespace-nowrap relative"
                >
                    <div class="flex items-center gap-2">
                        <div
                            @click.stop="showTimerPopup = !showTimerPopup"
                            class="flex-1 flex items-center justify-between p-3 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl cursor-pointer hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-9 h-9 rounded-lg bg-indigo-100 dark:bg-indigo-800/50 flex items-center justify-center"
                                >
                                    <Clock
                                        :size="18"
                                        class="text-indigo-600 dark:text-indigo-400"
                                    />
                                </div>
                                <div>
                                    <p
                                        class="text-lg font-mono font-bold text-gray-900 dark:text-white"
                                    >
                                        {{ formatTime(timerTime) }}
                                    </p>
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            timerMode === "focus"
                                                ? "Focus"
                                                : "Przerwa"
                                        }}
                                    </p>
                                </div>
                            </div>
                            <button
                                @click.stop="toggleTimer"
                                class="p-2 rounded-lg"
                                :class="
                                    timerActive
                                        ? 'bg-indigo-200 dark:bg-indigo-700 text-indigo-700 dark:text-indigo-200'
                                        : 'bg-indigo-600 text-white'
                                "
                            >
                                <component
                                    :is="timerActive ? Pause : Play"
                                    :size="16"
                                />
                            </button>
                        </div>
                        <button
                            @click="toggleMusic"
                            class="p-3 rounded-xl transition-colors"
                            :class="
                                isMusicPlaying
                                    ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-600'
                            "
                        >
                            <Music :size="18" />
                        </button>
                    </div>

                    <!-- Popup -->
                    <div
                        v-if="showTimerPopup"
                        class="absolute bottom-full left-4 right-4 mb-2 bg-white dark:bg-gray-800 rounded-xl shadow-lg border dark:border-gray-700 p-4 z-50"
                        @click.stop
                    >
                        <div
                            class="flex gap-1 mb-3 bg-gray-100 dark:bg-gray-700 p-1 rounded-lg"
                        >
                            <button
                                v-for="m in timerModes"
                                :key="m.id"
                                @click="setTimerMode(m.id)"
                                :class="[
                                    'flex-1 text-xs py-1.5 rounded-md transition-all',
                                    timerMode === m.id
                                        ? 'bg-white dark:bg-gray-600 shadow text-indigo-600 dark:text-indigo-400 font-medium'
                                        : 'text-gray-500 dark:text-white',
                                ]"
                            >
                                {{ m.minutes }}'
                            </button>
                        </div>

                        <div class="flex items-center gap-2 mb-3">
                            <span class="text-sm text-gray-500 dark:text-white"
                                >Własny:</span
                            >
                            <button
                                @click="setCustomTime(customMinutes - 5)"
                                class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400"
                            >
                                <Minus :size="14" />
                            </button>
                            <input
                                type="number"
                                :value="customMinutes"
                                @change="setCustomTime($event.target.value)"
                                min="1"
                                max="120"
                                class="w-12 text-center text-sm border dark:border-gray-600 rounded px-1 py-0.5 bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                            />
                            <button
                                @click="setCustomTime(customMinutes + 5)"
                                class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400"
                            >
                                <Plus :size="14" />
                            </button>
                            <span class="text-sm text-gray-500 dark:text-white"
                                >min</span
                            >
                        </div>

                        <div class="border-t dark:border-gray-700 pt-3">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-2">
                                    <Music
                                        :size="16"
                                        class="text-gray-500 dark:text-white"
                                    />
                                    <span
                                        class="text-sm text-gray-700 dark:text-gray-300"
                                        >Lofi Radio</span
                                    >
                                </div>
                                <button
                                    @click="toggleMusic"
                                    class="p-1.5 rounded-lg"
                                    :class="
                                        isMusicPlaying
                                            ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400'
                                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-white'
                                    "
                                >
                                    <component
                                        :is="isMusicPlaying ? Pause : Play"
                                        :size="14"
                                    />
                                </button>
                            </div>
                            <div class="flex items-center gap-2">
                                <VolumeX :size="14" class="text-gray-400" />
                                <input
                                    type="range"
                                    min="0"
                                    max="1"
                                    step="0.1"
                                    :value="musicVolume"
                                    @input="setVolume($event.target.value)"
                                    class="flex-1 h-1 bg-gray-200 dark:bg-gray-600 rounded-lg appearance-none cursor-pointer accent-indigo-600"
                                />
                                <Volume2 :size="14" class="text-gray-400" />
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="border-t dark:border-gray-700 p-4 whitespace-nowrap"
                >
                    <div class="flex items-center justify-between mb-2">
                        <Link
                            :href="route('profile.edit')"
                            class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 flex-1"
                        >
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 font-semibold text-sm"
                            >
                                {{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-sm font-medium text-gray-900 dark:text-white truncate"
                                >
                                    {{ user.name }}
                                </p>
                            </div>
                        </Link>
                        <ThemeToggle variant="icon" />
                    </div>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400"
                    >
                        <LogOut
                            :size="20"
                            class="text-gray-400 dark:text-gray-500 group-hover:text-red-600 dark:group-hover:text-red-400"
                        />Wyloguj
                    </Link>
                </div>
            </div>
        </div>

        <div
            v-if="desktopSidebarCollapsed"
            class="hidden lg:fixed lg:top-4 lg:left-4 lg:z-50 lg:flex"
        >
            <button
                @click="toggleDesktopSidebar"
                class="p-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700"
            >
                <PanelLeftOpen
                    :size="20"
                    class="text-gray-600 dark:text-gray-300"
                />
            </button>
        </div>

        <div
            :class="[
                'flex-1 transition-all duration-300 overflow-x-hidden',
                desktopSidebarCollapsed ? 'lg:ml-0' : 'lg:ml-80',
            ]"
        >
            <div
                class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b dark:border-gray-700 bg-white dark:bg-gray-800 px-4 lg:hidden"
            >
                <button
                    @click="sidebarOpen = true"
                    class="rounded-lg p-2 text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700"
                >
                    <Menu :size="24" />
                </button>
                <img
                    src="../../assets/images/ZakuiLogo.png"
                    alt="Zakui"
                    class="h-8 w-auto dark:brightness-110"
                />
            </div>
            <main class="px-3 py-4 sm:px-4 sm:py-6 md:px-8 overflow-x-hidden">
                <slot />
            </main>
        </div>

        <!-- Create Folder Modal -->
        <Modal
            :show="showFolderModal"
            @close="showFolderModal = false"
            max-width="sm"
        >
            <div class="p-5 bg-white dark:bg-gray-800">
                <h3
                    class="text-base font-semibold text-gray-900 dark:text-white mb-4"
                >
                    Nowy folder
                </h3>
                <div class="mb-4">
                    <label
                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                        >Nazwa folderu</label
                    >
                    <input
                        v-model="newFolderName"
                        type="text"
                        placeholder="np. Matematyka"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        @keyup.enter="createFolder"
                    />
                </div>
                <div class="flex gap-2">
                    <button
                        @click="showFolderModal = false"
                        class="flex-1 px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        Anuluj
                    </button>
                    <button
                        @click="createFolder"
                        :disabled="creatingFolder || !newFolderName.trim()"
                        class="flex-1 px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {{ creatingFolder ? "Tworzę..." : "Utwórz" }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Delete Folder Modal -->
        <Modal
            :show="showDeleteFolderModal"
            @close="showDeleteFolderModal = false"
            max-width="sm"
        >
            <div class="p-5 bg-white dark:bg-gray-800">
                <h3
                    class="text-base font-semibold text-gray-900 dark:text-white mb-2"
                >
                    Usuń folder
                </h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Czy na pewno chcesz usunąć folder
                    <strong class="text-gray-900 dark:text-white">{{
                        folderToDelete?.name
                    }}</strong
                    >? Materiały z tego folderu nie zostaną usunięte – trafią do
                    "Wszystkie materiały".
                </p>
                <div class="flex gap-2">
                    <button
                        @click="showDeleteFolderModal = false"
                        class="flex-1 px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        Anuluj
                    </button>
                    <button
                        @click="deleteFolder"
                        :disabled="deletingFolder"
                        class="flex-1 px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700 disabled:opacity-50"
                    >
                        {{ deletingFolder ? "Usuwam..." : "Usuń" }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Edit Folder Modal -->
        <Modal
            :show="showEditFolderModal"
            @close="showEditFolderModal = false"
            max-width="sm"
        >
            <div class="p-5 bg-white dark:bg-gray-800">
                <h3
                    class="text-base font-semibold text-gray-900 dark:text-white mb-4"
                >
                    Edytuj folder
                </h3>
                <div class="mb-4">
                    <label
                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                        >Nazwa folderu</label
                    >
                    <input
                        v-model="editFolderName"
                        type="text"
                        placeholder="np. Matematyka"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        @keyup.enter="updateFolder"
                    />
                </div>
                <div class="flex gap-2">
                    <button
                        @click="showEditFolderModal = false"
                        class="flex-1 px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        Anuluj
                    </button>
                    <button
                        @click="updateFolder"
                        :disabled="editingFolder || !editFolderName.trim()"
                        class="flex-1 px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {{ editingFolder ? "Zapisuję..." : "Zapisz" }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Global Audio Player (Podcast) -->
        <GlobalAudioPlayer />
    </div>
</template>
