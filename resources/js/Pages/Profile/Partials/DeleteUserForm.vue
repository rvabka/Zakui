<script setup>
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Modal from "@/Components/Modal.vue";
import Button from "@/Components/Button.vue";
import TextInput from "@/Components/TextInput.vue";
import { useForm } from "@inertiajs/vue3";
import { nextTick, ref } from "vue";
import { AlertTriangle } from "lucide-vue-next";

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: "",
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route("profile.destroy"), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.reset();
};
</script>

<template>
    <section>
        <header class="mb-6">
            <h2 class="text-xl font-semibold text-red-600 dark:text-red-400">
                Usuń konto
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Po usunięciu konta wszystkie jego zasoby i dane zostaną trwale
                usunięte. Przed usunięciem konta pobierz wszystkie dane lub
                informacje, które chcesz zachować.
            </p>
        </header>

        <Button
            variant="ghost"
            class="border-2 border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 hover:border-red-400 dark:hover:border-red-600"
            @click="confirmUserDeletion"
        >
            Usuń konto
        </Button>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <div class="mb-6 flex items-center gap-4">
                    <div class="rounded-full bg-red-100 dark:bg-red-900/30 p-3">
                        <AlertTriangle
                            :size="24"
                            class="text-red-600 dark:text-red-400"
                        />
                    </div>
                    <div>
                        <h2
                            class="text-xl font-semibold text-gray-900 dark:text-gray-100"
                        >
                            Czy na pewno chcesz usunąć swoje konto?
                        </h2>
                        <p
                            class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                        >
                            Po usunięciu konta wszystkie jego zasoby i dane
                            zostaną trwale usunięte. Wprowadź swoje hasło, aby
                            potwierdzić, że chcesz trwale usunąć swoje konto.
                        </p>
                    </div>
                </div>

                <div class="mb-6">
                    <InputLabel for="password" value="Hasło" class="sr-only" />

                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-full"
                        placeholder="Hasło"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div class="flex justify-end gap-3">
                    <Button variant="ghost" @click="closeModal">
                        Anuluj
                    </Button>

                    <Button
                        variant="primary"
                        class="bg-red-600 hover:bg-red-700"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Usuń konto
                    </Button>
                </div>
            </div>
        </Modal>
    </section>
</template>
