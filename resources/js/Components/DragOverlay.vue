<script setup>
import { Upload } from "lucide-vue-next";
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-indigo-600/90 backdrop-blur"
    >
        <div class="text-center">
            <Upload
                :size="80"
                class="mx-auto mb-6 text-white/60"
                stroke-width="1"
            />
            <p class="text-2xl font-light text-white">Upuść plik tutaj</p>
        </div>
    </div>
</template>
