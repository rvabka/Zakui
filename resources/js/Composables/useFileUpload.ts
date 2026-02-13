import { ref } from "vue";
import { router } from "@inertiajs/vue3";

interface UseFileUploadOptions {
    redirectAfterSelect?: boolean;
    onFilesAdded?: (files: File[]) => void;
}

export function useFileUpload(options: UseFileUploadOptions = {}) {
    const { redirectAfterSelect = false, onFilesAdded } = options;

    const isDragging = ref(false);
    const isUploading = ref(false);
    const uploadProgress = ref(0);
    const selectedFiles = ref<File[]>([]);

    let progressInterval: NodeJS.Timeout | null = null;

    // Maksymalny rozmiar i dozwolone typy
    const maxSize = 100 * 1024 * 1024; // 100MB
    const allowedTypes = [
        "application/pdf",
        "image/jpeg",
        "image/jpg",
        "image/png",
        "image/webp",
    ];

    // ==========================================
    // 🔍 WALIDACJA
    // ==========================================
    const validateFile = (file: File): string | null => {
        if (file.size > maxSize) {
            return "Plik jest za duży. Maksymalny rozmiar to 100MB.";
        }

        if (!allowedTypes.includes(file.type)) {
            return "Nieobsługiwany format pliku. Użyj PDF, JPG lub PNG.";
        }

        return null;
    };

    // ==========================================
    // 📋 PASTE
    // ==========================================
    const handlePaste = async (e: ClipboardEvent) => {
        const items = e.clipboardData?.items;
        if (!items) return;

        for (let item of items) {
            if (item.type.startsWith("image/")) {
                e.preventDefault();
                const file = item.getAsFile();
                if (file) {
                    const error = validateFile(file);
                    if (error) {
                        alert(error);
                        return;
                    }

                    if (redirectAfterSelect) {
                        redirectToUploadsWithFile(file);
                    } else {
                        addFiles([file]);
                    }
                }
                break;
            }
        }
    };

    // ==========================================
    // 🖱️ DRAG & DROP
    // ==========================================
    const handleDragOver = (e: DragEvent) => {
        e.preventDefault();
        isDragging.value = true;
    };

    const handleDragLeave = (e: DragEvent) => {
        if (e.target === e.currentTarget) {
            isDragging.value = false;
        }
    };

    const handleDrop = async (e: DragEvent) => {
        e.preventDefault();
        isDragging.value = false;

        const files = Array.from(e.dataTransfer?.files || []);
        if (files.length > 0) {
            if (redirectAfterSelect) {
                redirectToUploadsWithFile(files[0]);
            } else {
                addFiles(files);
            }
        }
    };

    // ==========================================
    // 📁 FILE INPUT
    // ==========================================
    const handleFileInput = async (e: Event) => {
        const target = e.target as HTMLInputElement;
        const files = Array.from(target.files || []);
        if (files.length > 0) {
            if (redirectAfterSelect) {
                redirectToUploadsWithFile(files[0]);
            } else {
                addFiles(files);
            }
        }
    };

    // ==========================================
    // ➕ DODAJ PLIKI
    // ==========================================
    const addFiles = (files: File[]) => {
        const validFiles: File[] = [];
        const errors: string[] = [];

        files.forEach((file) => {
            const error = validateFile(file);
            if (error) {
                errors.push(`${file.name}: ${error}`);
            } else {
                // Sprawdź czy nie jest już dodany
                const exists = selectedFiles.value.some(
                    (f) => f.name === file.name && f.size === file.size
                );
                if (!exists) {
                    validFiles.push(file);
                }
            }
        });

        if (errors.length > 0) {
            alert(errors.join("\n"));
        }

        if (validFiles.length > 0) {
            selectedFiles.value.push(...validFiles);

            // Callback jeśli podano
            if (onFilesAdded) {
                onFilesAdded(validFiles);
            }
        }
    };

    // ==========================================
    // 🗑️ USUŃ PLIK
    // ==========================================
    const removeFile = (index: number) => {
        selectedFiles.value.splice(index, 1);
    };

    // ==========================================
    // 🧹 WYCZYŚĆ WSZYSTKIE
    // ==========================================
    const clearAllFiles = () => {
        selectedFiles.value = [];
    };

    // ==========================================
    // 🔀 REDIRECT + SAVE FILE
    // ==========================================
    const redirectToUploadsWithFile = async (file: File) => {
        const error = validateFile(file);
        if (error) {
            alert(error);
            return;
        }

        // ✅ Konwertuj file do base64 i zapisz w sessionStorage
        const reader = new FileReader();
        reader.onload = () => {
            const fileData = {
                name: file.name,
                type: file.type,
                size: file.size,
                data: reader.result, // base64
                lastModified: file.lastModified,
            };

            sessionStorage.setItem("pendingFile", JSON.stringify(fileData));

            // Redirect
            router.visit("/uploads/create", {
                preserveState: false,
            });
        };
        reader.readAsDataURL(file);
    };

    // ==========================================
    // 📤 UPLOAD (dla Index.vue - direct upload)
    // ==========================================
    const uploadFile = async (file: File) => {
        if (!file) return;

        const error = validateFile(file);
        if (error) {
            alert(error);
            return;
        }

        isUploading.value = true;
        uploadProgress.value = 0;

        progressInterval = setInterval(() => {
            if (uploadProgress.value < 90) {
                uploadProgress.value += 10;
            }
        }, 200);

        const formData = new FormData();
        formData.append("file", file);

        try {
            await router.post("/uploads", formData, {
                forceFormData: true,
                preserveState: false,
                onSuccess: () => {
                    uploadProgress.value = 100;
                    if (progressInterval) {
                        clearInterval(progressInterval);
                    }

                    setTimeout(() => {
                        isUploading.value = false;
                        uploadProgress.value = 0;
                    }, 1000);
                },
                onError: (errors) => {
                    console.error("Upload error:", errors);
                    isUploading.value = false;
                    uploadProgress.value = 0;

                    if (progressInterval) {
                        clearInterval(progressInterval);
                    }
                },
            });
        } catch (error) {
            console.error("Upload failed:", error);
            isUploading.value = false;
            uploadProgress.value = 0;

            if (progressInterval) {
                clearInterval(progressInterval);
            }
        }
    };

    const cleanup = () => {
        if (progressInterval) {
            clearInterval(progressInterval);
        }
    };

    return {
        // State
        isDragging,
        isUploading,
        uploadProgress,
        selectedFiles,

        // Methods
        handlePaste,
        handleDragOver,
        handleDragLeave,
        handleDrop,
        handleFileInput,
        addFiles,
        removeFile,
        clearAllFiles,
        uploadFile,
        validateFile,
        cleanup,
    };
}
