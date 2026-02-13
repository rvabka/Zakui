<script setup>
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button.vue";
import TextInput from "@/Components/TextInput.vue";
import { Link, useForm, usePage, router } from "@inertiajs/vue3";
import { User, Mail, FileText, Camera, Trash2 } from "lucide-vue-next";
import { ref, computed } from "vue";

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const form = useForm({
    name: page.props.auth.user.name,
    email: page.props.auth.user.email,
    bio: page.props.auth.user.bio || "",
});

const avatarForm = useForm({
    avatar: null,
});

const fileInput = ref(null);
const previewUrl = ref(null);

const currentAvatarUrl = computed(() => {
    return previewUrl.value || user.value.avatar_url;
});

const selectFile = () => {
    fileInput.value?.click();
};

const handleFileChange = (event) => {
    const file = event.target.files[0];
    if (file) {
        avatarForm.avatar = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const uploadAvatar = () => {
    if (!avatarForm.avatar) return;

    avatarForm.post(route("profile.avatar.update"), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
            avatarForm.reset();
            // Refresh the page to get updated avatar URL
            router.reload({ only: ["auth"] });
        },
    });
};

const deleteAvatar = () => {
    if (!user.value.avatar_url) return;

    router.delete(route("profile.avatar.delete"), {
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
            // Refresh to get updated user data
            router.reload({ only: ["auth"] });
        },
    });
};

const cancelPreview = () => {
    previewUrl.value = null;
    avatarForm.reset();
    if (fileInput.value) {
        fileInput.value.value = "";
    }
};
</script>

<template>
    <section>
        <header class="mb-6">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
                Informacje o profilu
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Zaktualizuj informacje o swoim koncie, zdjęcie profilowe i bio.
            </p>
        </header>

        <!-- Avatar Section -->
        <div
            class="mb-8 flex flex-col items-center gap-4 sm:flex-row sm:items-start"
        >
            <div class="relative">
                <div
                    class="h-24 w-24 overflow-hidden rounded-full bg-indigo-600 ring-4 ring-white shadow-lg"
                >
                    <img
                        v-if="currentAvatarUrl"
                        :src="currentAvatarUrl"
                        alt="Avatar"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-3xl font-bold text-white"
                    >
                        {{ user.name?.charAt(0)?.toUpperCase() || "?" }}
                    </div>
                </div>
                <button
                    type="button"
                    @click="selectFile"
                    class="absolute -bottom-1 -right-1 rounded-full bg-white dark:bg-gray-700 p-2 shadow-md ring-2 ring-gray-100 dark:ring-gray-600 transition hover:bg-gray-50 dark:hover:bg-gray-600"
                >
                    <Camera
                        :size="16"
                        class="text-gray-600 dark:text-gray-300"
                    />
                </button>
            </div>

            <div class="flex flex-col gap-2 text-center sm:text-left">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    JPG, PNG lub WebP. Maks. 2MB.
                </p>
                <div class="flex flex-wrap gap-2">
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="handleFileChange"
                    />

                    <Button
                        v-if="previewUrl"
                        variant="primary"
                        size="sm"
                        @click="uploadAvatar"
                        :disabled="avatarForm.processing"
                    >
                        Zapisz zdjęcie
                    </Button>
                    <Button
                        v-if="previewUrl"
                        variant="ghost"
                        size="sm"
                        @click="cancelPreview"
                    >
                        Anuluj
                    </Button>
                    <Button
                        v-if="user.avatar_url && !previewUrl"
                        variant="ghost"
                        size="sm"
                        @click="deleteAvatar"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                    >
                        <Trash2 :size="14" class="mr-1" />
                        Usuń
                    </Button>
                </div>
                <InputError :message="avatarForm.errors.avatar" />
            </div>
        </div>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="space-y-6"
        >
            <div>
                <InputLabel for="name" value="Imię" />
                <div class="relative mt-1">
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                    >
                        <User
                            :size="20"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <TextInput
                        id="name"
                        type="text"
                        class="block w-full pl-10"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                    />
                </div>
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />
                <div class="relative mt-1">
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                    >
                        <Mail
                            :size="20"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full pl-10"
                        v-model="form.email"
                        required
                        autocomplete="username"
                    />
                </div>
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="bio" value="Bio" />
                <div class="relative mt-1">
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-start pl-3 pt-3"
                    >
                        <FileText
                            :size="20"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <textarea
                        id="bio"
                        v-model="form.bio"
                        rows="4"
                        maxlength="1000"
                        class="block w-full rounded-xl border-2 border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 pl-10 pr-4 py-3 text-gray-900 dark:text-gray-100 placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 resize-none"
                        placeholder="Napisz coś o sobie..."
                    />
                </div>
                <div
                    class="mt-1 flex justify-between text-sm text-gray-500 dark:text-gray-400"
                >
                    <InputError :message="form.errors.bio" />
                    <span>{{ form.bio?.length || 0 }}/1000</span>
                </div>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
                    Twój adres email nie został zweryfikowany.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-indigo-600 dark:text-indigo-400 underline hover:text-indigo-700 dark:hover:text-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                    >
                        Kliknij tutaj, aby wysłać ponownie email weryfikacyjny.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Nowy link weryfikacyjny został wysłany na Twój adres email.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button variant="primary" :disabled="form.processing">
                    Zapisz zmiany
                </Button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-green-600 font-medium"
                    >
                        Zapisano.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
